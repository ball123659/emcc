<?php

use CodeIgniter\Router\RouteCollection;

// หน้าบ้าน: รับทั้ง GET และ HEAD (ระบบตรวจเว็บล่ม / ตัวตรวจลิงก์ใช้ HEAD)
$routes->match(['GET', 'HEAD'], '/', 'Site::home');
$routes->get('api/monitoring-map', 'MonitoringMap::index');
$routes->get('map', 'MonitoringMap::map');
$routes->get('dev/map', 'MonitoringMap::preview'); // หน้าทดสอบแผนที่ ไม่ใช้ DB เปิดได้เฉพาะ development
$routes->get('dev/map-concept/([abcd])', 'MonitoringMap::concept/$1'); // ต้นแบบดีไซน์แผนที่ V2 (รออนุมัติ) เปิดได้เฉพาะ development
$routes->match(['GET', 'HEAD'], 'news', 'Site::news');
$routes->match(['GET', 'HEAD'], 'about', 'Site::about');
$routes->match(['GET', 'HEAD'], 'contact', 'Site::contact');
$routes->match(['GET', 'HEAD'], 'downloads', 'Site::downloads');
$routes->match(['GET', 'HEAD'], 'search', 'Site::search');
$routes->match(['GET', 'HEAD'], 'privacy-policy', 'Site::privacy');
$routes->match(['GET', 'HEAD'], 'cookie-policy', 'Site::cookies');
$routes->match(['GET', 'HEAD'], 'sitemap.xml', 'Site::sitemap');
$routes->get('lang/(th|en)', 'Site::lang/$1');

$routes->get('media/(slides|popups|news|settings)/([0-9a-f\-]{36}(?:_thumb)?\.webp)', 'Media::show/$1/$2');

$routes->get('downloads/(:segment)', 'Downloads::show/$1');
$routes->match(['HEAD'], 'downloads/(:segment)', 'Downloads::show/$1');

$routes->get('news/attachments/(:segment)', 'NewsAttachments::show/$1');
$routes->match(['GET', 'HEAD'], 'news/(:segment)', 'Site::newsShow/$1');

$routes->group('backend', ['namespace' => 'App\Controllers\Backend'], static function (RouteCollection $routes): void {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attempt');

    $routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
        $routes->post('logout', 'Auth::logout');
        $routes->get('change-password', 'Auth::changePassword');
        $routes->post('change-password', 'Auth::updatePassword');

        $routes->get('/', 'Dashboard::index');
        $routes->get('search', 'Search::index');
        $routes->get('profile', 'Profile::edit');
        $routes->post('profile', 'Profile::update');
        $routes->post('profile/password', 'Profile::password');
    });

    $routes->get('monitoring', 'Monitoring::index', ['filter' => ['auth', 'page:monitoring']]);

    $crud = static function (RouteCollection $routes, string $path, string $controller, string $page, bool $trash = true, bool $toggle = true, bool $reorder = true): void {
        $routes->group($path, ['filter' => ['auth', $page]], static function (RouteCollection $routes) use ($controller, $trash, $toggle, $reorder): void {
            $routes->get('/', "{$controller}::index");
            $routes->get('create', "{$controller}::create");
            $routes->post('/', "{$controller}::store");
            $routes->get('(:num)/edit', "{$controller}::edit/$1");
            $routes->post('(:num)', "{$controller}::update/$1");
            $routes->post('(:num)/delete', "{$controller}::delete/$1");

            if ($trash) {
                $routes->post('(:num)/restore', "{$controller}::restore/$1");
            }

            if ($toggle) {
                $routes->post('(:num)/toggle', "{$controller}::toggle/$1");
            }

            if ($reorder) {
                $routes->post('reorder', "{$controller}::reorder");
            }
        });
    };

    $crud($routes, 'slides', 'Slides', 'page:slides');
    $crud($routes, 'popups', 'Popups', 'page:popups');
    $crud($routes, 'news', 'News', 'page:news', true, false, false);
    $crud($routes, 'news-categories', 'NewsCategories', 'page:news', false);
    $crud($routes, 'downloads', 'Downloads', 'page:downloads');
    $crud($routes, 'download-categories', 'DownloadCategories', 'page:downloads', false);
    $crud($routes, 'users', 'Users', 'admin', true, true, false);

    $routes->group('news', ['filter' => ['auth', 'page:news']], static function (RouteCollection $routes): void {
        $routes->post('(:num)/publish', 'News::publish/$1');
        $routes->post('(:num)/hide', 'News::hide/$1');
    });

    $routes->post('popups/(:num)/extend', 'Popups::extend/$1', ['filter' => ['auth', 'page:popups']]);

    $routes->group('users', ['filter' => ['auth', 'admin']], static function (RouteCollection $routes): void {
        $routes->post('(:num)/reset-password', 'Users::resetPassword/$1');
        $routes->post('(:num)/unlock', 'Users::unlock/$1');
    });

    $routes->group('site-settings', ['filter' => ['auth', 'page:site_settings']], static function (RouteCollection $routes): void {
        $routes->get('/', 'SiteSettings::edit');
        $routes->post('/', 'SiteSettings::update');
    });

    $routes->group('activity-logs', ['filter' => ['auth', 'admin', 'page:activity_logs']], static function (RouteCollection $routes): void {
        $routes->get('/', 'ActivityLogs::index');
        $routes->get('(:num)', 'ActivityLogs::show/$1');
    });
});
