<?php

namespace App\HTTP;

use App\Filters\Csrf;
use CodeIgniter\HTTP\RedirectResponse as BaseRedirectResponse;

class RedirectResponse extends BaseRedirectResponse
{

    public const SENSITIVE = ['password', 'password_confirmation', 'current_password', 'current_password_pw', 'new_password', '_token'];

    /**
     * ย้อนกลับได้เฉพาะหน้าหลังบ้าน — redirect()->back() ของ CodeIgniter ใช้ "หน้าล่าสุดที่เปิด" ใน session
     * ซึ่งอาจเป็นหน้าบ้านในอีกแท็บ (ดูตัวอย่างข่าว) ทำให้ข้อความ error และข้อมูลที่กรอกไปโผล่ผิดหน้า
     */
    public function back(?int $code = null, string $method = 'auto')
    {
        return $this->redirect(site_url(Csrf::safeBackPath(service('request'))), $method, $code);
    }

    public function withInput()
    {
        parent::withInput();

        $old = session()->getFlashdata('_ci_old_input');

        if (is_array($old)) {
            session()->setFlashdata('_ci_old_input', [
                'get'  => self::strip((array) ($old['get'] ?? [])),
                'post' => self::strip((array) ($old['post'] ?? [])),
            ]);
        }

        return $this;
    }

    public static function strip(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array((string) $key, self::SENSITIVE, true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = self::strip($value);
            }
        }

        return $data;
    }
}
