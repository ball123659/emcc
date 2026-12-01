<?php
/**
 * Layout หน้าบ้าน
 *
 * ตัวแปร: $title (ไม่บังคับ), $description, $active (เมนูที่เลือก), $ogImage
 */
$lang     = site_locale();
$siteName = setting('site_name', t('ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม', 'Environmental Monitoring & Control Center'));
$title    = isset($title) && $title !== '' ? $title . ' — EMCC' : 'EMCC — ' . $siteName;
$footerText = setting('footer_text', t(
    'เว็บไซต์แสดงผลข้อมูล CEMS, WPMS และ POMS พร้อมแผนที่โรงงานและข้อมูลย้อนหลังจากฐานข้อมูลกลาง',
    'Portal for CEMS, WPMS and POMS data with factory map and historical records from the central database.',
));
$desc     = isset($description) && trim((string) $description) !== '' ? $description : $footerText;
$active   = $active ?? '';
$phones   = tel_links(setting('phone'));
$email    = setting('email');
$address  = setting('address');
$version  = static fn (string $file) => base_url($file) . '?v=' . @filemtime(FCPATH . $file);

$menu = [
    'home'      => [site_url('/'), t('หน้าหลัก', 'Home')],
    'about'     => [site_url('about'), t('เกี่ยวกับ', 'About')],
    'news'      => [site_url('news'), t('ข่าวสาร', 'News')],
    'downloads' => [site_url('downloads'), t('ดาวน์โหลด', 'Downloads')],
    'contact'   => [site_url('contact'), t('ติดต่อเรา', 'Contact')],
];

$socials = array_filter([
    'Facebook' => safe_url(setting('facebook_url')),
    'LINE'     => safe_url(setting('line_url')),
    'YouTube'  => safe_url(setting('youtube_url')),
]);
?><!DOCTYPE html>
<html lang="<?= esc($lang, 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#704a9f">
    <script>
    (function (d) {
        d.classList.add('js');
        var pref = 'system';
        try { pref = localStorage.getItem('emcc.site.theme') || 'system'; } catch (e) {}
        var dark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        d.setAttribute('data-theme-pref', pref);
        if (dark) d.classList.add('dark');
    })(document.documentElement);
    </script>
    <title><?= esc($title) ?></title>
    <meta name="description" content="<?= esc(mb_strimwidth(strip_tags((string) $desc), 0, 200, '…'), 'attr') ?>">
    <meta property="og:site_name" content="EMCC">
    <meta property="og:title" content="<?= esc($title, 'attr') ?>">
    <meta property="og:description" content="<?= esc(mb_strimwidth(strip_tags((string) $desc), 0, 200, '…'), 'attr') ?>">
    <meta property="og:image" content="<?= esc(! empty($ogImage) ? $ogImage : base_url('assets/img/icon-512.png'), 'attr') ?>">
    <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/png" href="<?= base_url('favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
    <link rel="manifest" href="<?= base_url('site.webmanifest') ?>">
    <link rel="stylesheet" href="<?= $version('fonts/prompt/prompt.css') ?>">
    <?= $this->renderSection('styles') ?>
    <link rel="stylesheet" href="<?= $version('assets/css/site.css') ?>">
</head>
<body<?= ! empty($hero) ? ' class="has-hero"' : '' ?>>
<a class="skip-link" href="#main"><?= esc(t('ข้ามไปยังเนื้อหา', 'Skip to content')) ?></a>

<?php if (empty($hero)): ?>
<div class="topbar">
    <div class="container topbar-inner">
        <div class="top-left">
            <?php if ($phones !== []): ?>
            <span>📞 <?= esc(t('เบอร์โทรศัพท์', 'Tel.')) ?>
                <?php foreach ($phones as $i => $p): ?><?= $i > 0 ? ' / ' : ' ' ?><a href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a><?php endforeach ?>
            </span>
            <?php endif ?>
            <?php if ($email): ?><span class="top-email">✉ <a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></span><?php endif ?>
        </div>
        <div class="top-right">
            <div class="lang" role="group" aria-label="<?= esc(t('เลือกภาษา', 'Language'), 'attr') ?>">
                <span><?= esc(t('ภาษา', 'Language')) ?></span>
                <a class="<?= $lang === 'th' ? 'active' : '' ?>" href="<?= site_url('lang/th') ?>" hreflang="th" lang="th"<?= $lang === 'th' ? ' aria-current="true"' : '' ?>>TH</a>
                <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= site_url('lang/en') ?>" hreflang="en" lang="en"<?= $lang === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
            </div>
        </div>
    </div>
</div>
<?php endif ?>

<header class="header" data-header>
    <div class="container header-inner">
        <a class="brand" href="<?= site_url('/') ?>">
            <div class="logo"><img src="<?= base_url('assets/img/ieat-logo.png') ?>" alt="<?= esc(t('ตราการนิคมอุตสาหกรรมแห่งประเทศไทย', 'Industrial Estate Authority of Thailand logo'), 'attr') ?>" width="62" height="62"></div>
            <div class="brand-text">
                <strong><?= esc($siteName) ?></strong>
                <span>Industrial Emission &amp; Wastewater Monitoring</span>
            </div>
        </a>
        <nav class="nav" aria-label="<?= esc(t('เมนูหลัก', 'Main menu'), 'attr') ?>">
            <?php foreach ($menu as $key => [$href, $label]): ?>
            <a href="<?= esc($href, 'attr') ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach ?>
            <a class="login-btn" href="<?= site_url('backend/login') ?>" title="<?= esc(t('สำหรับเจ้าหน้าที่', 'For staff'), 'attr') ?>"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><?= esc(t('เจ้าหน้าที่', 'Staff login')) ?></a>
        </nav>
<?php if (! empty($hero)): ?>
        <div class="header-lang" role="group" aria-label="<?= esc(t('เลือกภาษา', 'Language'), 'attr') ?>">
            <a class="<?= $lang === 'th' ? 'active' : '' ?>" href="<?= site_url('lang/th') ?>" hreflang="th" lang="th"<?= $lang === 'th' ? ' aria-current="true"' : '' ?>>TH</a>
            <span aria-hidden="true">|</span>
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= site_url('lang/en') ?>" hreflang="en" lang="en"<?= $lang === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
        </div>
<?php endif ?>
        <button class="search-btn" type="button" data-search-open aria-label="<?= esc(t('ค้นหา', 'Search'), 'attr') ?>" title="<?= esc(t('ค้นหา', 'Search'), 'attr') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        </button>
        <button class="mobile-toggle" type="button" data-drawer-toggle aria-controls="drawer" aria-expanded="false" aria-label="<?= esc(t('เปิดเมนู', 'Open menu'), 'attr') ?>">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<div class="drawer-backdrop" data-drawer-close></div>
<aside class="drawer" id="drawer" aria-label="<?= esc(t('เมนู', 'Menu'), 'attr') ?>" inert>
    <div class="drawer-head">
        <strong><?= esc(t('เมนู', 'Menu')) ?></strong>
        <button class="drawer-close" type="button" data-drawer-close aria-label="<?= esc(t('ปิดเมนู', 'Close menu'), 'attr') ?>">✕</button>
    </div>
    <nav class="drawer-nav" aria-label="<?= esc(t('เมนูหลัก (มือถือ)', 'Main menu (mobile)'), 'attr') ?>">
        <?php foreach ($menu as $key => [$href, $label]): ?>
        <a href="<?= esc($href, 'attr') ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= esc($label) ?></a>
        <?php endforeach ?>
        <a class="login-btn" href="<?= site_url('backend/login') ?>" title="<?= esc(t('สำหรับเจ้าหน้าที่', 'For staff'), 'attr') ?>"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><?= esc(t('เจ้าหน้าที่', 'Staff login')) ?></a>
    </nav>
</aside>

<main id="main">
<?= $this->renderSection('content') ?>
</main>

<?php $socialIcons = ['Facebook' => '<path d="M14 8h3V4h-3c-2.8 0-4 1.8-4 4.3V10H7v4h3v8h4v-8h3l1-4h-4V8.6c0-.4.3-.6.6-.6Z"/>', 'LINE' => '<path d="M12 3C6.5 3 2 6.6 2 11c0 3.9 3.5 7.2 8.3 7.9.3.1.8.2.9.5.1.3.1.7 0 1l-.1.9c0 .3-.2 1 .9.5s5.9-3.5 8-6c1.4-1.6 2-3.2 2-4.8C22 6.6 17.5 3 12 3Z"/>', 'YouTube' => '<path d="M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1c.4-1.2.4-3.8.4-3.8s0-2.6-.4-3.8ZM10 15V9l5.2 3L10 15Z"/>']; ?>
<footer class="footer">
    <svg class="footer-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60 C240 10 480 10 720 45 S1200 90 1440 30 V90 H0Z" fill="#0e975f" opacity=".55"/><path d="M0 75 C300 30 560 40 820 62 S1240 95 1440 55 V90 H0Z" fill="#4e3272"/></svg>
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4><?= esc($siteName) ?></h4>
                <p><?= nl2br(esc((string) $footerText)) ?></p>
                <?php if ($socials !== []): ?>
                <div class="footer-social">
                    <?php foreach ($socials as $name => $url): ?>
                    <a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= esc($name, 'attr') ?>" title="<?= esc($name, 'attr') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $socialIcons[$name] ?? '' ?></svg></a>
                    <?php endforeach ?>
                </div>
                <?php endif ?>
            </div>
            <div>
                <h4><?= esc(t('เมนูหลัก', 'Main Menu')) ?></h4>
                <a href="<?= site_url('/') ?>#map"><?= esc(t('แผนที่โรงงาน', 'Factory Map')) ?></a>
                <a href="<?= site_url('news') ?>"><?= esc(t('ข่าวสารและกิจกรรม', 'News & Activities')) ?></a>
                <a href="<?= site_url('downloads') ?>"><?= esc(t('ดาวน์โหลด', 'Downloads')) ?></a>
                <a href="<?= site_url('about') ?>"><?= esc(t('เกี่ยวกับ', 'About')) ?></a>
                <a href="<?= site_url('contact') ?>"><?= esc(t('ติดต่อเรา', 'Contact')) ?></a>
            </div>
            <div>
                <h4><?= esc(t('ติดต่อ', 'Contact')) ?></h4>
                <?php if ($phones !== []): ?>
                <p>📞 <?php foreach ($phones as $i => $p): ?><?= $i > 0 ? ' / ' : '' ?><a class="inline" href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a><?php endforeach ?></p>
                <?php endif ?>
                <?php if ($email): ?><p>✉ <a class="inline" href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></p><?php endif ?>
                <?php if ($address): ?><p><?= nl2br(esc($address)) ?></p><?php endif ?>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> EMCC · Environmental Monitoring &amp; Control Center</span>
            <span class="footer-legal">
                <a href="<?= site_url('privacy-policy') ?>"><?= esc(t('นโยบายความเป็นส่วนตัว', 'Privacy Policy')) ?></a>
                <a href="<?= site_url('cookie-policy') ?>"><?= esc(t('นโยบายคุกกี้', 'Cookie Policy')) ?></a>
                <button type="button" class="link-like" data-cookie-settings><?= esc(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></button>
            </span>
            <button class="theme-btn footer-theme" type="button" data-theme-toggle aria-label="<?= esc(t('เปลี่ยนโหมดสี', 'Change color mode'), 'attr') ?>"
                data-labels="<?= esc(json_encode(['light' => t('โหมดสว่าง', 'Light mode'), 'dark' => t('โหมดมืด', 'Dark mode'), 'system' => t('ตามการตั้งค่าเครื่อง', 'Follow device')], JSON_UNESCAPED_UNICODE), 'attr') ?>">
                <svg class="i-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="i-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>
                <svg class="i-system" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                <span data-theme-label><?= esc(t('โหมดสี', 'Color mode')) ?></span>
            </button>
        </div>
    </div>
</footer>

<div class="search-overlay" data-search hidden>
    <div class="search-backdrop" data-search-close></div>
    <form class="search-panel" method="get" action="<?= site_url('search') ?>" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" maxlength="100" minlength="2" required placeholder="<?= esc(t('ค้นหาข่าวหรือเอกสาร...', 'Search news or documents...'), 'attr') ?>" aria-label="<?= esc(t('คำค้นหา', 'Search terms'), 'attr') ?>">
        <button type="submit" class="btn btn-primary"><?= esc(t('ค้นหา', 'Search')) ?></button>
        <button type="button" class="search-close" data-search-close aria-label="<?= esc(t('ปิด', 'Close'), 'attr') ?>">✕</button>
    </form>
</div>

<button type="button" class="to-top" data-to-top aria-label="<?= esc(t('กลับขึ้นด้านบน', 'Back to top'), 'attr') ?>" title="<?= esc(t('กลับขึ้นด้านบน', 'Back to top'), 'attr') ?>">
    <svg viewBox="0 0 48 48" aria-hidden="true"><circle class="ring-bg" cx="24" cy="24" r="21"/><circle class="ring" cx="24" cy="24" r="21" data-to-top-ring/><path class="arrow" d="M24 31V17m-6 6 6-6 6 6"/></svg>
</button>

<div class="cookie-banner" data-cookie-banner hidden role="region" aria-label="<?= esc(t('การใช้คุกกี้', 'Cookie notice'), 'attr') ?>">
    <div class="cookie-banner-inner">
        <span class="cookie-ico" aria-hidden="true">🍪</span>
        <p><?= esc(t('เว็บไซต์นี้ใช้คุกกี้ที่จำเป็นต่อการทำงาน และคุกกี้การตั้งค่าเพื่อจำโหมดสีและการปิดป๊อปอัปของคุณ ไม่มีคุกกี้โฆษณาหรือติดตามพฤติกรรม', 'We use cookies that are needed for the site to work, plus preference cookies to remember your color mode and pop-up choices. No advertising or tracking cookies.')) ?>
            <a href="<?= site_url('cookie-policy') ?>"><?= esc(t('อ่านนโยบายคุกกี้', 'Read our cookie policy')) ?></a></p>
        <div class="cookie-actions">
            <button type="button" class="btn btn-outline" data-cookie-open><?= esc(t('ตั้งค่า', 'Settings')) ?></button>
            <button type="button" class="btn btn-outline" data-cookie-necessary><?= esc(t('เฉพาะที่จำเป็น', 'Necessary only')) ?></button>
            <button type="button" class="btn btn-primary" data-cookie-accept><?= esc(t('ยอมรับทั้งหมด', 'Accept all')) ?></button>
        </div>
    </div>
</div>

<div class="cookie-modal" data-cookie-modal hidden>
    <div class="cookie-modal-backdrop" data-cookie-close></div>
    <div class="cookie-modal-box" role="dialog" aria-modal="true" aria-labelledby="cookieModalTitle">
        <h2 id="cookieModalTitle"><?= esc(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></h2>
        <div class="cookie-opt">
            <div><strong><?= esc(t('คุกกี้ที่จำเป็น', 'Strictly necessary')) ?></strong><small><?= esc(t('จำภาษาที่เลือกและการตั้งค่าคุกกี้นี้ ปิดไม่ได้', 'Remembers your language and this choice. Always on.')) ?></small></div>
            <span class="cookie-always"><?= esc(t('เปิดตลอด', 'Always on')) ?></span>
        </div>
        <label class="cookie-opt">
            <span><strong><?= esc(t('คุกกี้การตั้งค่า', 'Preferences')) ?></strong><small><?= esc(t('จำโหมดสี และ "ไม่ต้องแสดงอีกวันนี้" ของป๊อปอัป', 'Remembers your color mode and "don\'t show again today" for pop-ups.')) ?></small></span>
            <input type="checkbox" class="switch" data-cookie-pref>
        </label>
        <div class="cookie-opt cookie-opt-off">
            <div><strong><?= esc(t('คุกกี้วิเคราะห์ / โฆษณา', 'Analytics / advertising')) ?></strong><small><?= esc(t('เว็บไซต์นี้ไม่ใช้', 'Not used on this website')) ?></small></div>
            <span class="cookie-always off"><?= esc(t('ไม่ใช้', 'None')) ?></span>
        </div>
        <div class="cookie-modal-actions">
            <button type="button" class="btn btn-outline" data-cookie-close><?= esc(t('ยกเลิก', 'Cancel')) ?></button>
            <button type="button" class="btn btn-primary" data-cookie-save><?= esc(t('บันทึกการตั้งค่า', 'Save settings')) ?></button>
        </div>
    </div>
</div>

<?= $this->renderSection('after') ?>
<script src="<?= $version('assets/js/site.js') ?>" defer></script>
</body>
</html>
