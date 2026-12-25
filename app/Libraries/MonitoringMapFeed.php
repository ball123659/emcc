<?php

namespace App\Libraries;

/** Fetches the upstream feed once per TTL; keeps the last valid response on failure. */
class MonitoringMapFeed
{
    public function get(): ?array
    {
        $dir = WRITEPATH . 'cache';
        $cache = $dir . '/monitoring-map.json';
        $lock = @fopen($dir . '/monitoring-map.lock', 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            return $this->read($cache, true);
        }
        try {
            $ttl = max(30, min(86400, (int) env('emcc.mapCacheTtl', 300)));
            $cached = $this->read($cache, false);
            if ($cached !== null && time() - (int) $cached['received_at'] < $ttl) {
                return $cached;
            }
            $primary = $this->fetchFeed((string) env('emcc.mapApiUrl', ''), (string) env('emcc.mapApiKey', ''));
            $poms = $this->fetchFeed((string) env('emcc.pomsApiUrl', ''), (string) env('emcc.pomsApiKey', ''));
            if ($primary === null && $poms === null) {
                return $this->read($cache, true);
            }
            $stations = array_merge(
                $primary !== null ? $this->normalize($primary['data']) : [],
                $poms !== null ? $this->normalizePoms($poms['data']) : []
            );
            $generatedAt = $this->latestTimestamp(
                is_string($primary['generated_at'] ?? null) ? $primary['generated_at'] : null,
                is_string($poms['generated_at'] ?? null) ? $poms['generated_at'] : null
            );
            $result = ['received_at' => time(), 'generated_at' => $generatedAt, 'stale' => false, 'stations' => $stations];
            $tmp = tempnam($dir, 'map-');
            if ($tmp !== false) {
                $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false || ! @rename($tmp, $cache)) {
                    @unlink($tmp);
                }
            }
            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function read(string $file, bool $stale): ?array
    {
        $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
        if (! is_array($data) || ! isset($data['stations'], $data['received_at']) || ! is_array($data['stations'])) {
            return null;
        }
        $data['stale'] = $stale;
        return $data;
    }

    private function fetchFeed(string $url, string $key): ?array
    {
        $parts = parse_url($url);
        if ($key === '' || ! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['X-API-Key: ' . $key, 'Accept: application/json'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($curl);
        $err = curl_error($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $decoded = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || ! is_array($decoded) || ($decoded['success'] ?? false) !== true || ! isset($decoded['data']) || ! is_array($decoded['data']) || ! array_is_list($decoded['data'])) {
            if (function_exists('log_message')) {
                log_message('warning', 'MonitoringMapFeed failed for {host}: status={status} err={err}', [
                    'host'   => $parts['host'],
                    'status' => $status,
                    'err'    => $err !== '' ? $err : 'invalid_payload',
                ]);
            }
            return null;
        }

        return $decoded;
    }

    private function latestTimestamp(?string $a, ?string $b): ?string
    {
        if ($a === null) {
            return $b;
        }
        if ($b === null) {
            return $a;
        }

        return strtotime($b) > strtotime($a) ? $b : $a;
    }

    /** @return array{0: ?float, 1: ?float} */
    private function parseCoords(mixed $lat, mixed $lng): array
    {
        if (! is_numeric($lat) || ! is_numeric($lng) || (float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180 || ((float) $lat === 0.0 && (float) $lng === 0.0)) {
            return [null, null];
        }

        return [(float) $lat, (float) $lng];
    }

    private function extractProvince(string $address): string
    {
        if (preg_match('/(?:จ\.|จังหวัด)\s*([^\s\d,]+)/u', $address, $m)) {
            return $m[1];
        }

        return '';
    }

    public function normalize(array $rows): array
    {
        $out = [];
        $text = static fn ($value) => is_scalar($value) ? (string) $value : '';
        foreach ($rows as $row) {
            if (! is_array($row)) { continue; }
            $id = $row['STA_SerialCode'] ?? null;
            if (! is_scalar($id) || (string) $id === '' || isset($out[(string) $id])) { continue; }
            [$lat, $lng] = $this->parseCoords($row['STA_Latitude'] ?? null, $row['STA_Longitude'] ?? null);
            $status = $text($row['status'] ?? '');
            $parameters = [];
            foreach (is_array($row['parameters'] ?? null) ? $row['parameters'] : [] as $p) {
                if (! is_array($p)) { continue; }
                $parameters[] = ['name' => $text($p['parameter'] ?? ''), 'value' => $text($p['value'] ?? ''), 'unit' => $text($p['unit'] ?? ''), 'limit' => $text($p['eia_limit'] ?? ''), 'status' => $text($p['status'] ?? '')];
            }
            $out[(string) $id] = ['id' => (string) $id, 'name' => $text($row['STA_StationName'] ?? ''), 'owner' => $text($row['STA_Owner'] ?? ''), 'location' => $text($row['STA_Location'] ?? ''), 'city' => $text($row['STA_City'] ?? ''), 'type' => $text($row['STA_Target'] ?? ''), 'lat' => $lat, 'lng' => $lng, 'status' => in_array($status, ['normal', 'warning', 'alert', 'offline'], true) ? $status : 'unknown', 'datetime' => $text($row['datetime'] ?? ''), 'parameters' => $parameters];
        }
        return array_values($out);
    }

    /** Normalizes POMS IEAT factory-nested measurements into the shared station shape. */
    public function normalizePoms(array $factories): array
    {
        $out = [];
        $text = static fn ($value) => is_scalar($value) ? (string) $value : '';
        foreach ($factories as $factory) {
            if (! is_array($factory)) { continue; }
            $factoryName = $text($factory['factory_name'] ?? '');
            $address = $text($factory['factory_address'] ?? '');
            $city = $this->extractProvince($address);
            [$lat, $lng] = $this->parseCoords(
                $factory['factory_latitude'] ?? null,
                $factory['factory_longtitude'] ?? ($factory['factory_longitude'] ?? null)
            );
            foreach (is_array($factory['measurements'] ?? null) ? $factory['measurements'] : [] as $m) {
                if (! is_array($m)) { continue; }
                $code = $m['meas_code'] ?? null;
                if (! is_scalar($code) || (string) $code === '') { continue; }
                $id = 'poms:' . (string) $code;
                if (isset($out[$id])) { continue; }

                $measName = $text($m['meas_name'] ?? '');
                $name = ($factoryName !== '' && $measName !== '')
                    ? $factoryName . ' (' . $measName . ')'
                    : ($measName !== '' ? $measName : $factoryName);

                if (($m['online'] ?? null) === false) {
                    $status = 'offline';
                } else {
                    $sev = $text($m['severity_name'] ?? '');
                    $status = in_array($sev, ['normal', 'warning', 'alert'], true) ? $sev : 'unknown';
                }

                $parameters = [];
                foreach (is_array($m['parameters'] ?? null) ? $m['parameters'] : [] as $p) {
                    if (! is_array($p)) { continue; }
                    $pStatus = $text($p['severity_name'] ?? '');
                    $parameters[] = [
                        'name'   => $text($p['parameter'] ?? ''),
                        'value'  => $text($p['value'] ?? ''),
                        'unit'   => $text($p['unit'] ?? ''),
                        'limit'  => $text($p['std_value'] ?? ($p['alert_value'] ?? '')),
                        'status' => in_array($pStatus, ['normal', 'warning', 'alert'], true) ? $pStatus : '',
                    ];
                }

                $out[$id] = [
                    'id'         => $id,
                    'name'       => $name,
                    'owner'      => $factoryName !== '' ? $factoryName : 'IEAT',
                    'location'   => $address,
                    'city'       => $city,
                    'type'       => $text($m['meas_type_name'] ?? ''),
                    'lat'        => $lat,
                    'lng'        => $lng,
                    'status'     => $status,
                    'datetime'   => $text($m['datetime'] ?? ''),
                    'parameters' => $parameters,
                ];
            }
        }
        return array_values($out);
    }
}
