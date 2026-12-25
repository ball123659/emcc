<?php

namespace Tests\Unit;

use App\Libraries\MonitoringMapFeed;
use CodeIgniter\Test\CIUnitTestCase;

class MonitoringMapFeedTest extends CIUnitTestCase
{
    public function testNormalizesActualStationFieldsAndKeepsZeroMeasurements(): void
    {
        $rows = [['STA_SerialCode' => 7, 'STA_StationName' => '<img onerror=x>', 'STA_Latitude' => '12.7', 'STA_Longitude' => '101.2', 'status' => 'warning', 'parameters' => [['parameter' => 'COD', 'value' => 0, 'unit' => null, 'eia_limit' => 120]]]];
        $stations = (new MonitoringMapFeed())->normalize($rows);
        self::assertCount(1, $stations);
        self::assertSame('warning', $stations[0]['status']);
        self::assertSame(12.7, $stations[0]['lat']);
        self::assertSame('0', $stations[0]['parameters'][0]['value']);
        self::assertSame('', $stations[0]['parameters'][0]['unit']);
    }

    public function testMissingOrInvalidCoordinatesAndUnknownStatusAreNotNormal(): void
    {
        $stations = (new MonitoringMapFeed())->normalize([
            ['STA_SerialCode' => 1, 'STA_Latitude' => 91, 'STA_Longitude' => 100, 'status' => 'unexpected'],
            ['STA_SerialCode' => 2, 'STA_Latitude' => null, 'STA_Longitude' => null],
            ['STA_SerialCode' => 3, 'STA_Latitude' => 0, 'STA_Longitude' => 0],
        ]);
        self::assertCount(3, $stations);
        foreach ($stations as $station) { self::assertNull($station['lat']); self::assertNull($station['lng']); self::assertSame('unknown', $station['status']); }
    }

    public function testDeduplicatesStationIdsButKeepsSeparateStationsAtSameCoordinates(): void
    {
        $stations = (new MonitoringMapFeed())->normalize([
            ['STA_SerialCode' => 1, 'STA_Latitude' => 13, 'STA_Longitude' => 100],
            ['STA_SerialCode' => 1, 'STA_Latitude' => 13, 'STA_Longitude' => 100],
            ['STA_SerialCode' => 2, 'STA_Latitude' => 13, 'STA_Longitude' => 100],
            ['STA_StationName' => 'missing id'],
        ]);
        self::assertCount(2, $stations);
        self::assertSame(['1', '2'], array_column($stations, 'id'));
    }

    public function testNormalizesPomsFactoriesIntoStationsAndHandlesOfflineOrNullSeverity(): void
    {
        $factories = [
            [
                'factory_no' => 'IEAT-0003',
                'factory_name' => 'โรงงานตัวอย่าง',
                'factory_address' => 'เลขที่ 88 ต.มาบตาพุด อ.เมืองระยอง จ.ระยอง 21150',
                'factory_latitude' => '12.7591498',
                'factory_longtitude' => '101.1596087',
                'measurements' => [
                    [
                        'meas_code' => 'w0009',
                        'meas_name' => 'จุดที่ 1',
                        'meas_type_name' => 'WPMS',
                        'datetime' => '2026-12-25T14:00:00+07:00',
                        'online' => true,
                        'severity_name' => 'warning',
                        'parameters' => [
                            ['parameter' => 'COD', 'value' => 0, 'unit' => 'mg/l', 'std_value' => 120.0, 'severity_name' => 'normal'],
                        ],
                    ],
                    [
                        'meas_code' => 'w0009',
                        'meas_name' => 'ซ้ำ',
                        'online' => true,
                    ],
                    [
                        'meas_code' => 'c0001',
                        'meas_name' => 'Stack 1',
                        'meas_type_name' => 'CEMS',
                        'online' => false,
                        'severity_name' => 'normal',
                        'parameters' => [],
                    ],
                    [
                        'meas_code' => 'c0002',
                        'meas_name' => 'Stack 2',
                        'meas_type_name' => 'CEMS',
                        'online' => true,
                        'severity_name' => null,
                        'parameters' => [],
                    ],
                ],
            ],
        ];

        $stations = (new MonitoringMapFeed())->normalizePoms($factories);
        self::assertCount(3, $stations);
        self::assertSame('poms:w0009', $stations[0]['id']);
        self::assertSame('โรงงานตัวอย่าง (จุดที่ 1)', $stations[0]['name']);
        self::assertSame('ระยอง', $stations[0]['city']);
        self::assertSame('WPMS', $stations[0]['type']);
        self::assertSame(12.7591498, $stations[0]['lat']);
        self::assertSame(101.1596087, $stations[0]['lng']);
        self::assertSame('warning', $stations[0]['status']);
        self::assertSame('0', $stations[0]['parameters'][0]['value']);
        self::assertSame('120', $stations[0]['parameters'][0]['limit']);

        self::assertSame('offline', $stations[1]['status']);
        self::assertSame('unknown', $stations[2]['status']);
    }
}
