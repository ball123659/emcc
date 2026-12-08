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
}
