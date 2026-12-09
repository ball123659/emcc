<?php

namespace Tests\Feature;

use App\Filters\CleanInput;
use App\Filters\Csrf;
use App\HTTP\RedirectResponse;
use App\Models\NewsCategoryModel;
use App\Models\UserModel;
use Config\App;
use Tests\Support\TestCase;

final class AuditFixesTest extends TestCase
{

    public function testPasswordsAreNeverKeptInSessionOldInput(): void
    {
        $this->makeUser(['username' => 'staff']);
        $this->post('backend/login', ['username' => 'staff', 'password' => 'MySecretPw99']);

        $old = session('_ci_old_input');
        $this->assertSame('staff', $old['post']['username']);
        $this->assertArrayNotHasKey('password', $old['post']);
        $this->assertStringNotContainsString('MySecretPw99', serialize($_SESSION));

        $this->assertSame(['a' => ['b' => 1]], RedirectResponse::strip(['password' => 'x', '_token' => 't', 'a' => ['b' => 1, 'current_password' => 'y']]));
    }

    public function testBackRedirectStaysInBackendEvenAfterViewingSiteInAnotherTab(): void
    {
        $admin = $this->admin();
        $front = site_url('news/some-news');
        $login = ['auth_user_id' => (int) $admin['id'], 'auth_hash' => \App\Libraries\Auth::passwordFingerprint($admin)];

        // ฟอร์มกรอกไม่ครบ + เพิ่งเปิดหน้าบ้านในอีกแท็บ (หน้าล่าสุดใน session เป็นหน้าบ้าน) → ต้องกลับมาที่ฟอร์มเดิม
        $result = $this->withSession(['_ci_previous_url' => $front] + $login)
            ->withHeaders(['Referer' => site_url('backend/news/create')])
            ->post('backend/news', ['title_th' => '', 'status' => 'draft']);
        $result->assertRedirectTo(site_url('backend/news/create'));

        // ไม่มี Referer: ใช้หน้าล่าสุดเฉพาะถ้าเป็นหน้าหลังบ้าน ไม่งั้นกลับแดชบอร์ด
        $result = $this->withHeaders([])->withSession(['_ci_previous_url' => $front] + $login)->post('backend/news', ['title_th' => '']);
        $result->assertRedirectTo(site_url('backend'));

        $result = $this->withSession(['_ci_previous_url' => site_url('backend/news/create')] + $login)->post('backend/news', ['title_th' => '']);
        $result->assertRedirectTo(site_url('backend/news/create'));
    }

    public function testRichTextDropsLinksWhoseHrefWasRemoved(): void
    {
        $this->assertSame(
            '<p>a bad <a href="https://example.com" rel="noopener noreferrer">ok</a></p>',
            \App\Libraries\HtmlSanitizer::clean('<p>a <a href="javascript:alert(1)">bad</a> <a href="https://example.com">ok</a></p>'),
        );
    }

    public function testMigrationsCanRunAgainOnExistingTables(): void
    {
        foreach (glob(APPPATH . 'Database/Migrations/*.php') as $file) {
            require_once $file;
            $class = 'App\\Database\\Migrations\\' . preg_replace('/^[\d-]+_/', '', basename($file, '.php'));
            (new $class(\Config\Database::forge('tests')))->up();
        }

        $this->assertSame(1, db_connect()->query("SELECT COUNT(*) AS n FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_slides_news'")->getRowArray()['n'] + 0);
    }

    public function testTrustedProxiesFromEnvironment(): void
    {
        putenv('TRUSTED_PROXIES=10.0.0.5,10.0.1.0/24');
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = '10.0.0.5,10.0.1.0/24';

        try {
            $this->assertSame(['10.0.0.5' => 'X-Forwarded-For', '10.0.1.0/24' => 'X-Forwarded-For'], (new App())->proxyIPs);
        } finally {
            putenv('TRUSTED_PROXIES');
            unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
        }
    }

    public function testExpiredFormShowsMessageAndRestoresInput(): void
    {
        $admin = $this->admin();
        $_SERVER['HTTP_REFERER'] = base_url('backend/news-categories?create=1');

        $res = $this->actingAs($admin)->withoutCsrf()->post('backend/news-categories', ['name_th' => 'หมวดที่พิมพ์ไว้', 'password' => 'x']);
        unset($_SERVER['HTTP_REFERER']);

        $res->assertRedirectTo(site_url('backend/news-categories?create=1'));
        $this->assertSame('หน้านี้หมดอายุแล้ว (เปิดค้างไว้นานเกินไป)', session('toast')['title']);
        $restore = session(Csrf::RESTORE_KEY);
        $this->assertSame('backend/news-categories', $restore['path']);
        $this->assertArrayNotHasKey('password', $restore['input']);
        $this->assertNull((new NewsCategoryModel())->where('name_th', 'หมวดที่พิมพ์ไว้')->first());

        $session = $_SESSION;
        $page = $this->withSession($session)->get('backend/news-categories?create=1');
        $page->assertSee('value="หมวดที่พิมพ์ไว้"');
        $this->assertNull(session(Csrf::RESTORE_KEY));

        $ajax = $this->actingAs($admin)->withoutCsrf()->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('backend/slides/reorder', ['ids' => ['1']]);
        $ajax->assertStatus(403);
        $this->assertStringContainsString('หน้านี้หมดอายุ', json_decode($ajax->response()->getBody(), true)['message']);
    }

    public function testSessionExpiredRedirectExplainsWhy(): void
    {
        $_COOKIE['emcc_session'] = 'expired-session-id';
        $this->withSession(['x' => 1])->get('backend/news')->assertRedirectTo(site_url('backend/login'));
        $this->assertSame('กรุณาเข้าสู่ระบบอีกครั้ง', session('toast')['title']);
        unset($_COOKIE['emcc_session']);
    }

    public function testPostLargerThanPhpLimitIsExplained(): void
    {
        $admin = $this->admin();
        $_SERVER['CONTENT_LENGTH'] = (string) (ini_bytes((string) ini_get('post_max_size')) + 1);

        try {
            $res = $this->actingAs($admin)->withoutCsrf()->post('backend/downloads', []);
        } finally {
            unset($_SERVER['CONTENT_LENGTH']);
        }

        $res->assertRedirect();
        $this->assertStringContainsString('ไฟล์ที่แนบรวมกันใหญ่เกิน', session('toast')['title']);
    }

    public function testUploadLimitUsesPhpIniWhenSmaller(): void
    {
        $ini = ini_bytes((string) ini_get('upload_max_filesize'));
        $this->assertSame($ini > 0 ? min(20480, intdiv($ini, 1024)) : 20480, upload_limit_kb(20480));
        $this->assertSame('2 MB', mb_label(2048));
    }

    public function testControlCharactersAreStrippedInsteadOfRejected(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('backend/news-categories', ['name_th' => "ข่าว\x0Cหน้า\x0B2", 'is_active' => '1']);
        $this->assertNotNull((new NewsCategoryModel())->where('name_th', 'ข่าวหน้า2')->first());

        $this->assertSame(['a' => "บรรทัด1\nบรรทัด2\tแท็บ"], CleanInput::clean(['a' => "บรรทัด1\nบรรทัด2\tแท็บ\x00\x7F"]));
        $this->assertSame('ab', CleanInput::clean("a\xC3b"), 'UTF-8 เสียถูกตัด');
    }

    public function testUnknownUsernameStillRunsPasswordHash(): void
    {
        $this->makeUser(['username' => 'staff']);
        $time = static function (callable $fn): float {
            $start = microtime(true);
            $fn();

            return microtime(true) - $start;
        };

        $known   = $time(fn () => service('auth', false)->attempt('staff', 'wrong'));
        $unknown = $time(fn () => service('auth', false)->attempt('nobody', 'wrong'));
        $this->assertGreaterThan($known * 0.5, $unknown);
    }

    public function testCurrentPasswordGuessingIsLimited(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post('backend/profile/password', ['current_password_pw' => 'wrong' . $i, 'password' => 'newpass1', 'password_confirmation' => 'newpass1']);
        }

        $this->actingAs($user)->post('backend/profile/password', ['current_password_pw' => 'secret123', 'password' => 'newpass1', 'password_confirmation' => 'newpass1']);
        $this->assertStringContainsString('ผิดหลายครั้ง', session('errors')['current_password_pw']);
        $this->assertTrue(password_verify('secret123', (new UserModel())->find($user['id'])['password']));
    }

    public function testPublicPagesDoNotStartSessions(): void
    {
        $filters = config('Filters')->globals['before'];
        $this->assertSame(['/', 'news', 'news/*', 'about', 'contact', 'downloads', 'downloads/*', 'search', 'privacy-policy', 'cookie-policy', 'sitemap.xml', 'lang/*', 'media/*'], $filters['csrf']['except']);
    }

    public function testUserRowLinksToActivityLogAndFileReselectNotice(): void
    {
        $admin = $this->admin();
        $user  = $this->makeUser();
        $this->actingAs($admin)->get('backend/users')->assertSee('activity-logs?user=' . $user['id']);

        $this->upload('image_th', $this->image());
        $this->actingAs($admin)->post('backend/slides', ['title' => '', 'alt_th' => 'x', 'link_type' => 'none']);
        $this->assertStringContainsString('ต้องเลือกใหม่', (string) session('toast')['text']);
    }
}
