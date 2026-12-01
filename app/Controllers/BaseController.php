<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {

        parent::initController($request, $response, $logger);

    }

    /**
     * อ่านค่า query string เป็นข้อความเสมอ — ถ้าผู้ใช้ส่ง array (เช่น ?q[]=x) จะได้ '' แทนการ error
     */
    protected function getStr(string $key): string
    {
        $value = $this->request->getGet($key);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * อ่านค่าจากฟอร์ม (POST) เป็นข้อความเสมอ — ส่ง array มาจะได้ ''
     */
    protected function postStr(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_scalar($value) ? (string) $value : '';
    }

    protected function hasSessionCookie(): bool
    {
        return $this->request->getCookie(config('Session')->cookieName) !== null;
    }

    protected function canPreview(string $page): bool
    {
        if (! $this->hasSessionCookie()) {
            return false;
        }

        $auth = service('auth');
        $user = $auth->user();

        return $user !== null && $auth->invalidReason() === null && ! (bool) $user['must_change_password'] && $auth->canViewPage($page);
    }
}
