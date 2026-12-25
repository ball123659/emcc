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
            $url = (string) env('emcc.mapApiUrl', '');
            $key = (string) env('emcc.mapApiKey', '');
            $parts = parse_url($url);
            if ($key === '' || ! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
                return $this->read($cache, true);
            }
            $curl = curl_init($url);
            curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 12, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => ['X-API-Key: ' . $key, 'Accept: application/json'], CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS]);
            $body = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $decoded = is_string($body) ? json_decode($body, true) : null;
            if ($status !== 200 || ! is_array($decoded) || ($decoded['success'] ?? false) !== true || ! isset($decoded['data']) || ! is_array($decoded['data']) || ! array_is_list($decoded['data'])) {
                return $this->read($cache, true);
            }
            $result = ['received_at' => time(), 'generated_at' => is_string($decoded['generated_at'] ?? null) ? $decoded['generated_at'] : null, 'stale' => false, 'stations' => $this->normalize($decoded['data'])];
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

    public function normalize(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) { continue; }
            $id = $row['STA_SerialCode'] ?? null;
            if (! is_scalar($id) || (string) $id === '' || isset($out[(string) $id])) { continue; }
            $lat = $row['STA_Latitude'] ?? null; $lng = $row['STA_Longitude'] ?? null;
            if (! is_numeric($lat) || ! is_numeric($lng) || (float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180 || ((float) $lat === 0.0 && (float) $lng === 0.0)) { $lat = $lng = null; }
            $text = static fn ($value) => is_scalar($value) ? (string) $value : '';
            $status = $text($row['status'] ?? '');
            $parameters = [];
            foreach (is_array($row['parameters'] ?? null) ? $row['parameters'] : [] as $p) {
                if (! is_array($p)) { continue; }
                $parameters[] = ['name' => $text($p['parameter'] ?? ''), 'value' => $text($p['value'] ?? ''), 'unit' => $text($p['unit'] ?? ''), 'limit' => $text($p['eia_limit'] ?? ''), 'status' => $text($p['status'] ?? '')];
            }
            $out[(string) $id] = ['id' => (string) $id, 'name' => $text($row['STA_StationName'] ?? ''), 'owner' => $text($row['STA_Owner'] ?? ''), 'location' => $text($row['STA_Location'] ?? ''), 'city' => $text($row['STA_City'] ?? ''), 'type' => $text($row['STA_Target'] ?? ''), 'lat' => $lat === null ? null : (float) $lat, 'lng' => $lng === null ? null : (float) $lng, 'status' => in_array($status, ['normal', 'warning', 'alert', 'offline'], true) ? $status : 'unknown', 'datetime' => $text($row['datetime'] ?? ''), 'parameters' => $parameters];
        }
        return array_values($out);
    }
}
