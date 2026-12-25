<?php

namespace App\Controllers;

use App\Libraries\MonitoringMapFeed;
use CodeIgniter\HTTP\ResponseInterface;

class MonitoringMap extends BaseController
{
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
}
