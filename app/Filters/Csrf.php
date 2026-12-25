<?php

namespace App\Filters;

use App\HTTP\RedirectResponse;
use CodeIgniter\Filters\CSRF as BaseCsrf;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

class Csrf extends BaseCsrf
{
    public const RESTORE_KEY = '_emcc_restore';

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        try {
            service('security')->verify($request);
        } catch (SecurityException $e) {
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')->setStatusCode(403)->setJSON(['message' => 'หน้านี้หมดอายุแล้ว กรุณาโหลดหน้าใหม่ (กด F5) แล้วลองอีกครั้ง']);
            }

            $target = self::safeBackPath($request);
            $input  = RedirectResponse::strip((array) $request->getPost());

            if ($input !== [] && $target !== 'backend/login') {
                session()->set(self::RESTORE_KEY, ['path' => strtok($target, '?'), 'input' => $input, 'time' => time()]);
            }

            session()->setFlashdata('toast', [
                'type'  => 'warning',
                'title' => 'หน้านี้หมดอายุแล้ว (เปิดค้างไว้นานเกินไป)',
                'text'  => $input !== [] && $target !== 'backend/login'
                    ? 'ระบบเก็บข้อมูลที่กรอกไว้ให้แล้ว กรุณาตรวจสอบแล้วกดบันทึกอีกครั้ง (ไฟล์ที่เลือกไว้ต้องเลือกใหม่)'
                    : 'กรุณาลองทำรายการอีกครั้ง',
            ]);

            return redirect()->to(site_url($target));
        }

        return null;
    }

    /**
     * path หลังบ้านที่ปลอดภัยสำหรับย้อนกลับ: ดูจาก Referer ก่อน แล้วค่อยใช้หน้าล่าสุดใน session
     * (กันเด้งไปหน้าบ้าน/เว็บอื่น เช่นเปิดดูตัวอย่างข่าวในอีกแท็บแล้วกลับมากดบันทึก)
     */
    public static function safeBackPath(RequestInterface $request): string
    {
        $candidates = [$request->getHeaderLine('Referer') ?: (string) $request->getServer('HTTP_REFERER')];

        if (isset($_SESSION['_ci_previous_url']) && is_string($_SESSION['_ci_previous_url'])) {
            $candidates[] = $_SESSION['_ci_previous_url'];
        }

        foreach ($candidates as $url) {
            if (($path = self::backendPath($url)) !== null) {
                return $path;
            }
        }

        return 'backend';
    }

    private static function backendPath(string $url): ?string
    {
        $base = rtrim(base_url(), '/');

        if ($url === '' || ! str_starts_with($url, $base . '/')) {
            return null;
        }

        $path     = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $basePath = trim((string) parse_url($base, PHP_URL_PATH), '/');
        $path     = $basePath !== '' && str_starts_with($path, $basePath) ? trim(substr($path, strlen($basePath)), '/') : $path;
        $query    = (string) parse_url($url, PHP_URL_QUERY);

        if (! preg_match('~^backend(/[A-Za-z0-9/_\-]*)?$~', $path)) {
            return null;
        }

        return $path . ($query !== '' && preg_match('/^[A-Za-z0-9=&_\-%.]+$/', $query) ? '?' . $query : '');
    }
}
