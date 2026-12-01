<?php
$phones  = tel_links(setting('phone'));
$email   = setting('email');
$address = setting('address');
$mapUrl  = safe_url(setting('map_embed_url'));
$office  = t('สำนักงานนิคมอุตสาหกรรมมาบตาพุด', 'Map Ta Phut Industrial Estate Office');
// พิกัดสำนักงาน (สำนักงานนิคมอุตสาหกรรมมาบตาพุด) — ถ้าย้ายสำนักงาน แก้ที่นี่
$lat = 12.6819;
$lng = 101.1531;
$openMap = $mapUrl !== null && ! str_contains($mapUrl, '/maps/embed') ? $mapUrl : 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
$socials = array_filter([
    'Facebook' => safe_url(setting('facebook_url')),
    'LINE'     => safe_url(setting('line_url')),
    'YouTube'  => safe_url(setting('youtube_url')),
]);
$copied  = t('คัดลอกแล้ว', 'Copied');
$ico = [
    'phone' => '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/>',
    'mail'  => '<path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/>',
    'pin'   => '<path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
    'copy'  => '<path d="M16 1H6a2 2 0 0 0-2 2v12h2V3h10zm3 4H10a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm0 16H10V7h9z"/>',
];
$svg = static fn (string $k) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $ico[$k] . '</svg>';
$version = static fn (string $file) => base_url($file) . '?v=' . @filemtime(FCPATH . $file);
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= $version('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('site/partials/banner', [
    'heading' => t('ติดต่อเรา', 'Contact Us'),
    'text'    => t('ช่องทางติดต่อสำนักงานนิคมอุตสาหกรรมมาบตาพุด และศูนย์ EMCC', 'Contact channels for Map Ta Phut Industrial Estate Office and EMCC'),
    'crumbs'  => [[t('ติดต่อเรา', 'Contact'), null]],
]) ?>

<section class="contact-section">
    <div class="contact-glow" aria-hidden="true"></div>
    <div class="container contact-layout">
        <div class="contact-info">
            <h2 class="contact-title"><?= esc(t('ช่องทางการติดต่อ', 'Get in touch')) ?></h2>
            <div class="contact-block">
                <h3><span class="live-dot" aria-hidden="true"></span><?= esc(t('ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม (EMCC) 24 ชม.', 'Environmental Monitoring & Control Center (EMCC) 24 hrs')) ?></h3>

                <?php foreach ($phones as $i => $p): ?>
                <div class="contact-line">
                    <span class="contact-ico"><?= $svg('phone') ?></span>
                    <span class="contact-text"><small><?= esc($i === 0 ? t('โทรศัพท์', 'Phone') : t('โทรศัพท์ (สำรอง)', 'Phone (alt.)')) ?></small><a href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a></span>
                    <button type="button" class="contact-copy" data-copy="<?= esc($p['label'], 'attr') ?>" data-copied="<?= esc($copied, 'attr') ?>" aria-label="<?= esc(t('คัดลอกเบอร์ ', 'Copy number ') . $p['label'], 'attr') ?>" title="<?= esc(t('คัดลอก', 'Copy'), 'attr') ?>"><?= $svg('copy') ?></button>
                </div>
                <?php endforeach ?>

                <?php if ($email): ?>
                <div class="contact-line">
                    <span class="contact-ico"><?= $svg('mail') ?></span>
                    <span class="contact-text"><small><?= esc(t('อีเมล', 'Email')) ?></small><a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></span>
                    <button type="button" class="contact-copy" data-copy="<?= esc($email, 'attr') ?>" data-copied="<?= esc($copied, 'attr') ?>" aria-label="<?= esc(t('คัดลอกอีเมล', 'Copy email'), 'attr') ?>" title="<?= esc(t('คัดลอก', 'Copy'), 'attr') ?>"><?= $svg('copy') ?></button>
                </div>
                <?php endif ?>

                <?php if ($address): ?>
                <div class="contact-line">
                    <span class="contact-ico"><?= $svg('pin') ?></span>
                    <span class="contact-text"><small><?= esc(t('ที่อยู่', 'Address')) ?></small><span><?= nl2br(esc($address)) ?></span></span>
                </div>
                <?php endif ?>

                <?php if ($phones === [] && ! $email && ! $address): ?>
                <p class="contact-empty"><?= esc(t('ยังไม่ได้ระบุข้อมูลติดต่อ', 'Contact details are not available yet.')) ?></p>
                <?php endif ?>
            </div>

            <?php if ($socials !== []): ?>
            <div class="contact-social">
                <span><?= esc(t('ติดตามเรา', 'Follow us')) ?></span>
                <?php foreach ($socials as $name => $url): ?><a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($name) ?></a><?php endforeach ?>
            </div>
            <?php endif ?>
        </div>

        <div class="contact-map-wrap">
            <div id="contactMap" class="contact-map" data-lat="<?= $lat ?>" data-lng="<?= $lng ?>"
                 data-title="<?= esc($office, 'attr') ?>" data-hint="<?= esc(t('คลิกที่แผนที่เพื่อเลื่อน/ซูม', 'Click the map to pan and zoom'), 'attr') ?>"
                 role="region" aria-label="<?= esc(t('แผนที่ที่ตั้ง: ', 'Location map: ') . $office, 'attr') ?>"></div>
            <div class="contact-map-card">
                <img src="<?= base_url('assets/img/ieat-mark.png') ?>" alt="" width="34" height="34">
                <div>
                    <strong><?= esc($office) ?></strong>
                    <small><?= esc(t('ต.มาบตาพุด อ.เมืองระยอง จ.ระยอง', 'Map Ta Phut, Mueang Rayong, Rayong')) ?></small>
                    <a href="<?= esc($openMap, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= $svg('pin') ?> <?= esc(t('เปิดใน Google Maps', 'Open in Google Maps')) ?></a>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('after') ?>
<script src="<?= $version('assets/vendor/leaflet/leaflet.js') ?>" defer></script>
<script src="<?= $version('assets/js/contact-map.js') ?>" defer></script>
<?= $this->endSection() ?>
