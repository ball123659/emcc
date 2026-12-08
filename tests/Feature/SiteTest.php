<?php

namespace Tests\Feature;

use App\Models\NewsModel;
use Tests\Support\TestCase;

/**
 * @internal
 */
final class SiteTest extends TestCase
{
    private function news(array $data = []): array
    {
        $id = (new NewsModel())->insert($data + [
            'category_id' => 1, 'title_th' => 'ข่าวทดสอบหน้าบ้าน', 'title_en' => 'Public news', 'content_th' => '<p>เนื้อหา</p><script>alert(1)</script>',
            'cover_image' => 'news/x.webp', 'status' => NewsModel::STATUS_PUBLISHED, 'published_at' => date('Y-m-d'),
        ]);

        return (new NewsModel())->find($id);
    }

    public function testPublicPagesRenderWithoutSessionCookie(): void
    {
        foreach (['/', 'news', 'about', 'contact', 'downloads'] as $path) {
            $response = $this->get($path);
            $this->assertSame(200, self::code($response), $path);
            $this->assertStringNotContainsString('ci_session', (string) $response->response()->getHeaderLine('Set-Cookie'), $path);
        }
    }

    public function testPublishedNewsIsShownAndDraftIsHidden(): void
    {
        $news  = $this->news();
        $draft = $this->news(['title_th' => 'ข่าวร่างลับ', 'status' => NewsModel::STATUS_DRAFT]);

        $list = $this->get('news');
        $list->assertSee('ข่าวทดสอบหน้าบ้าน');
        $list->assertDontSee('ข่าวร่างลับ');

        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Firefox/130';
        $show = $this->get('news/' . $news['slug']);
        unset($_SERVER['HTTP_USER_AGENT']);
        $this->assertSame(200, self::code($show));
        $show->assertDontSee('<script>alert(1)</script>', null);
        $this->assertSame(1, (int) db_connect()->table('news')->where('id', $news['id'])->get()->getRow()->view_count);

        $this->assertNotFound(fn () => $this->get('news/' . $draft['slug']));
        $this->assertNotFound(fn () => $this->get('news?category=no-such-category'));
    }

    public function testDraftPreviewForStaffWithPermission(): void
    {
        $draft = $this->news(['title_th' => 'ข่าวร่างดูตัวอย่าง', 'status' => NewsModel::STATUS_DRAFT]);
        $staff = $this->makeUser([], ['news']);

        $response = $this->actingAs($staff)->get('news/' . $draft['slug']);
        $this->assertSame(200, self::code($response));
        $response->assertSee('ตัวอย่างสำหรับเจ้าหน้าที่');
    }

    public function testLanguageSwitchUsesCookieAndEnglishFallsBackToThai(): void
    {
        $this->news();
        $this->news(['title_th' => 'ข่าวไม่มีอังกฤษ', 'title_en' => null]);

        $response = $this->get('lang/en');
        $this->assertSame(302, self::code($response));
        $this->assertSame('en', $response->response()->getCookie('emcc_lang')->getValue());

        $_COOKIE['emcc_lang'] = 'en';
        $en = $this->get('news');
        $en->assertSee('News &amp; Activities', null);
        $en->assertSee('Public news');
        $en->assertSee('ข่าวไม่มีอังกฤษ');
    }

    public function testLanguageSwitchDoesNotRedirectOffSite(): void
    {
        $response = $this->withHeaders(['Referer' => 'https://evil.example/x'])->get('lang/th');
        $this->assertSame(site_url('/'), $response->response()->getHeaderLine('Location'));
    }

    public function testSearchFindsPublishedNewsOnly(): void
    {
        $this->news(['title_th' => 'ประกาศค้นหาเจอ']);
        $this->news(['title_th' => 'ประกาศค้นหาร่าง', 'status' => NewsModel::STATUS_DRAFT]);

        $response = $this->get('search?q=' . rawurlencode('ประกาศค้นหา'));
        $this->assertSame(200, self::code($response));
        $response->assertSee('ประกาศค้นหาเจอ');
        $response->assertDontSee('ประกาศค้นหาร่าง');
    }

    public function testArrayQueryParametersDoNotCrash(): void
    {
        $this->news();

        foreach (['news?category[]=x', 'news?page[]=2', 'search?q[]=abc', 'downloads?x[]=1'] as $path) {
            $response = $this->get($path);
            $this->assertSame(200, self::code($response), $path);
        }

        $admin = $this->admin();

        foreach (['backend/news?tab[]=x&q[]=y&sort[]=a', 'backend/users?role[]=1&active[]=1', 'backend/activity-logs?action[]=x&from[]=1'] as $path) {
            $this->assertSame(200, self::code($this->actingAs($admin)->get($path)), $path);
        }
    }

    public function testPublicPagesAnswerHeadRequests(): void
    {
        $news = $this->news();

        foreach (['/', 'news', 'about', 'contact', 'downloads', 'news/' . $news['slug']] as $path) {
            $this->assertSame(200, self::code($this->call('HEAD', $path)), $path);
        }

        $this->assertSame(0, (int) db_connect()->table('news')->where('id', $news['id'])->get()->getRow()->view_count, 'HEAD ไม่นับยอดเข้าชม');
    }

    public function testPartialSettingsPostDoesNotWipeOtherSettings(): void
    {
        $admin = $this->admin();
        db_connect()->table('site_settings')->where('key', 'email')->update(['value_th' => 'keep@example.com']);

        $this->actingAs($admin)->post('backend/site-settings', ['settings' => ['phone' => ['th' => '02-111-2222']]]);
        $this->actingAs($admin)->post('backend/site-settings', ['settings' => ['x', ['a' => 'b']]]);

        $rows = array_column(db_connect()->table('site_settings')->get()->getResultArray(), 'value_th', 'key');
        $this->assertSame('02-111-2222', $rows['phone']);
        $this->assertSame('keep@example.com', $rows['email']);
    }

    public function testPolicyPagesAndCookieBannerRender(): void
    {
        $privacy = $this->get('privacy-policy');
        $this->assertSame(200, self::code($privacy));
        $privacy->assertSee('นโยบายความเป็นส่วนตัว');

        $cookies = $this->get('cookie-policy');
        $this->assertSame(200, self::code($cookies));
        $cookies->assertSee('emcc_lang');
        $this->assertStringNotContainsString('ci_session', $cookies->response()->getHeaderLine('Set-Cookie'));

        // แถบแจ้งคุกกี้ + ลิงก์นโยบายอยู่ทุกหน้า
        $home = $this->get('/');
        $home->assertSee('data-cookie-banner', null);
        $home->assertSee(site_url('privacy-policy'), null);
    }

    public function testSitemapListsPublishedNewsOnly(): void
    {
        $news  = $this->news();
        $draft = $this->news(['title_th' => 'ข่าวร่างไม่อยู่ใน sitemap', 'status' => NewsModel::STATUS_DRAFT]);

        $response = $this->get('sitemap.xml');
        $this->assertSame(200, self::code($response));
        $this->assertStringContainsString('application/xml', $response->response()->getHeaderLine('Content-Type'));
        $response->assertSee('news/' . $news['slug'], null);
        $response->assertDontSee('news/' . $draft['slug'], null);
    }
}
