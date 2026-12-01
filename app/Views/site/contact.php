<?php
$phones  = tel_links(setting('phone'));
$email   = setting('email');
$address = setting('address');
$mapUrl  = safe_url(setting('map_embed_url'));
// ฝังแผนที่ได้เฉพาะลิงก์ "ฝังแผนที่" ของ Google Maps (https://www.google.com/maps/embed?...)
$embed   = $mapUrl !== null && str_starts_with($mapUrl, 'https://www.google.com/maps/embed?') ? $mapUrl : null;
$openMap = $embed === null && $mapUrl !== null
    ? $mapUrl
    : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address ?: 'สำนักงานนิคมอุตสาหกรรมมาบตาพุด');
$office  = t('สำนักงานนิคมอุตสาหกรรมมาบตาพุด', 'Map Ta Phut Industrial Estate Office');
$socials = array_filter([
    'Facebook' => safe_url(setting('facebook_url')),
    'LINE'     => safe_url(setting('line_url')),
    'YouTube'  => safe_url(setting('youtube_url')),
]);
$copied = t('คัดลอกแล้ว', 'Copied');
$ico = [
    'phone' => '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/>',
    'mail'  => '<path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/>',
    'pin'   => '<path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
    'clock' => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10.6 3.3 3.3-1.4 1.4L11 13.4V6h2z"/>',
    'copy'  => '<path d="M16 1H6a2 2 0 0 0-2 2v12h2V3h10zm3 4H10a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm0 16H10V7h9z"/>',
    'nav'   => '<path d="M21 3 3 10.5l7 2.5 2.5 7z"/>',
];
$svg = static fn (string $k) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $ico[$k] . '</svg>';
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<section class="ct-hero">
    <div class="ct-hero-bg" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="container ct-hero-inner">
        <nav class="breadcrumb" aria-label="<?= esc(t('ตำแหน่งหน้า', 'Breadcrumb'), 'attr') ?>">
            <a href="<?= site_url('/') ?>"><?= esc(t('หน้าหลัก', 'Home')) ?></a><span aria-hidden="true">›</span><span aria-current="page"><?= esc(t('ติดต่อเรา', 'Contact')) ?></span>
        </nav>
        <span class="ct-eyebrow"><span class="live-dot" aria-hidden="true"></span><?= esc(t('ศูนย์ EMCC เฝ้าระวังตลอด 24 ชั่วโมง', 'EMCC monitors around the clock, 24/7')) ?></span>
        <h1><?= esc(t('ติดต่อเรา', 'Contact Us')) ?></h1>
        <p><?= esc(t('มีข้อสงสัยเรื่องข้อมูลการตรวจวัด ต้องการเอกสาร หรือพบเหตุผิดปกติด้านสิ่งแวดล้อม ติดต่อเจ้าหน้าที่ได้ทุกช่องทางด้านล่าง', 'Questions about monitoring data, need a document, or noticed something unusual? Reach our officers through any channel below.')) ?></p>
        <?php if ($phones !== []): ?>
        <a class="ct-hero-call" href="<?= esc($phones[0]['href'], 'attr') ?>"><span class="ring" aria-hidden="true"><?= $svg('phone') ?></span><span><small><?= esc(t('โทรหาเราเลย', 'Call us now')) ?></small><?= esc($phones[0]['label']) ?></span></a>
        <?php endif ?>
    </div>
</section>

<section class="ct-cards-wrap">
    <div class="container ct-cards">
        <article class="ct-card">
            <span class="ct-ico c-purple"><?= $svg('phone') ?></span>
            <h2><?= esc(t('โทรศัพท์', 'Phone')) ?></h2>
            <?php if ($phones !== []): ?>
            <?php foreach ($phones as $p): ?>
            <div class="ct-row">
                <a class="ct-value" href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a>
                <button type="button" class="ct-copy" data-copy="<?= esc($p['label'], 'attr') ?>" data-copied="<?= esc($copied, 'attr') ?>" title="<?= esc(t('คัดลอก', 'Copy'), 'attr') ?>" aria-label="<?= esc(t('คัดลอกเบอร์ ', 'Copy number ') . $p['label'], 'attr') ?>"><?= $svg('copy') ?></button>
            </div>
            <?php endforeach ?>
            <?php else: ?><p class="ct-empty">–</p><?php endif ?>
            <p class="ct-note"><?= esc(t('กดที่เบอร์เพื่อโทรออกได้ทันทีจากมือถือ', 'Tap a number to call from your phone')) ?></p>
        </article>

        <article class="ct-card">
            <span class="ct-ico c-green"><?= $svg('mail') ?></span>
            <h2><?= esc(t('อีเมล', 'Email')) ?></h2>
            <?php if ($email): ?>
            <div class="ct-row">
                <a class="ct-value" href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a>
                <button type="button" class="ct-copy" data-copy="<?= esc($email, 'attr') ?>" data-copied="<?= esc($copied, 'attr') ?>" title="<?= esc(t('คัดลอก', 'Copy'), 'attr') ?>" aria-label="<?= esc(t('คัดลอกอีเมล', 'Copy email'), 'attr') ?>"><?= $svg('copy') ?></button>
            </div>
            <a class="ct-link" href="mailto:<?= esc($email, 'attr') ?>"><?= esc(t('เขียนอีเมลถึงเรา →', 'Write to us →')) ?></a>
            <?php else: ?><p class="ct-empty">–</p><?php endif ?>
        </article>

        <article class="ct-card">
            <span class="ct-ico c-orange"><?= $svg('pin') ?></span>
            <h2><?= esc(t('ที่ตั้งสำนักงาน', 'Office')) ?></h2>
            <p class="ct-address"><?= $address ? nl2br(esc($address)) : esc($office) ?></p>
            <a class="ct-link" href="<?= esc($openMap, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc(t('ขอเส้นทาง →', 'Get directions →')) ?></a>
        </article>
    </div>
</section>

<section class="ct-map-section">
    <div class="container ct-map-layout">
        <div class="ct-map">
            <?php if ($embed): ?>
            <iframe src="<?= esc($embed, 'attr') ?>" title="<?= esc(t('แผนที่: ', 'Map: ') . $office, 'attr') ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <?php else: ?>
            <a class="ct-map-art" href="<?= esc($openMap, 'attr') ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= esc(t('เปิดแผนที่ใน Google Maps', 'Open in Google Maps'), 'attr') ?>">
                <svg class="ct-map-svg" viewBox="0 0 600 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <rect width="600" height="400" fill="#eef3ee"/>
                    <path d="M0 300 C120 280 220 320 330 300 S520 270 600 290 V400 H0Z" fill="#cfe4f2"/>
                    <g fill="#dcefd9"><ellipse cx="90" cy="90" rx="80" ry="50"/><ellipse cx="500" cy="80" rx="90" ry="55"/><ellipse cx="420" cy="220" rx="60" ry="35"/></g>
                    <g stroke="#fff" stroke-width="10" fill="none" stroke-linecap="round"><path d="M0 170 C200 150 380 190 600 160"/><path d="M300 0 L280 300"/><path d="M120 300 L180 170"/><path d="M470 160 L520 0"/></g>
                    <g stroke="#e4ddc8" stroke-width="3" fill="none"><path d="M0 170 C200 150 380 190 600 160"/></g>
                </svg>
                <span class="ct-pin" aria-hidden="true"><?= $svg('pin') ?></span>
            </a>
            <?php endif ?>
        </div>
        <aside class="ct-office">
            <img src="<?= base_url('assets/img/ieat-logo.png') ?>" alt="" width="64" height="64">
            <h2><?= esc($office) ?></h2>
            <p><?= esc(t('ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม (EMCC) การนิคมอุตสาหกรรมแห่งประเทศไทย', 'Environmental Monitoring & Control Center (EMCC), Industrial Estate Authority of Thailand')) ?></p>
            <div class="ct-actions">
                <a class="btn btn-primary" href="<?= esc($openMap, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= $svg('nav') ?> <?= esc(t('นำทางด้วย Google Maps', 'Navigate with Google Maps')) ?></a>
                <?php if ($phones !== []): ?><a class="btn btn-outline" href="<?= esc($phones[0]['href'], 'attr') ?>"><?= $svg('phone') ?> <?= esc(t('โทร', 'Call')) ?> <?= esc($phones[0]['label']) ?></a><?php endif ?>
                <?php if ($email): ?><a class="btn btn-outline" href="mailto:<?= esc($email, 'attr') ?>"><?= $svg('mail') ?> <?= esc(t('ส่งอีเมล', 'Send email')) ?></a><?php endif ?>
            </div>
            <?php if ($socials !== []): ?>
            <div class="ct-social">
                <span><?= esc(t('ติดตามเรา', 'Follow us')) ?></span>
                <?php foreach ($socials as $name => $url): ?>
                <a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($name) ?></a>
                <?php endforeach ?>
            </div>
            <?php endif ?>
        </aside>
    </div>
</section>

<section class="ct-help">
    <div class="container">
        <div class="section-head center">
            <h2><?= esc(t('หาข้อมูลด้วยตัวเองได้ทันที', 'Find answers yourself')) ?></h2>
            <p><?= esc(t('ข้อมูลหลายอย่างเปิดดูได้บนเว็บไซต์โดยไม่ต้องรอเจ้าหน้าที่', 'Much of our information is available on the website right away')) ?></p>
        </div>
        <div class="ct-help-grid">
            <a class="ct-help-card" href="<?= site_url('/') ?>#map"><span aria-hidden="true">🗺️</span><strong><?= esc(t('สถานะจุดตรวจวัด', 'Monitoring status')) ?></strong><small><?= esc(t('ดูสถานะการระบายล่าสุดบนแผนที่', 'Latest emission status on the map')) ?></small></a>
            <a class="ct-help-card" href="<?= site_url('downloads') ?>"><span aria-hidden="true">📂</span><strong><?= esc(t('เอกสารและแบบฟอร์ม', 'Documents & forms')) ?></strong><small><?= esc(t('รายงาน คู่มือ และแบบฟอร์มต่าง ๆ', 'Reports, manuals and forms')) ?></small></a>
            <a class="ct-help-card" href="<?= site_url('news') ?>"><span aria-hidden="true">📰</span><strong><?= esc(t('ข่าวและประกาศ', 'News & notices')) ?></strong><small><?= esc(t('ประกาศและกิจกรรมล่าสุดของศูนย์', 'Latest notices and activities')) ?></small></a>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
