<?php

namespace App\Controllers;

use App\Libraries\MonitoringMapFeed;
use CodeIgniter\HTTP\ResponseInterface;

class MonitoringMap extends BaseController
{
    public function map(): string
    {
        return view('dev/map_concept_d', ['embedded' => true]);
    }

    public function index(): ResponseInterface
    {
        $feed = (new MonitoringMapFeed())->get();
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setStatusCode($feed === null ? 503 : 200)
            ->setJSON($feed ?? ['error' => 'ไม่สามารถโหลดข้อมูลจุดตรวจวัดได้']);
    }

    /**
     * หน้าทดสอบแผนที่แบบไม่ต้องต่อฐานข้อมูล (GET /dev/map) — เปิดได้เฉพาะ development
     */
    public function preview(): string
    {
        if (ENVIRONMENT !== 'development') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->response->setHeader('Cache-Control', 'no-store');

        return view('dev/map_preview');
    }

    /**
     * ต้นแบบดีไซน์แผนที่ V2 (GET /dev/map-concept/a|b|c|d) — เปิดได้เฉพาะ development, ใช้ข้อมูลจริงจาก api/monitoring-map
     */
    public function concept(string $id): string
    {
        if (ENVIRONMENT !== 'development' || ! in_array($id, ['a', 'b', 'c', 'd'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->response->setHeader('Cache-Control', 'no-store');

        return view('dev/map_concept_' . $id);
    }
}
