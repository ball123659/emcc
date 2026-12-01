<?php
$phones  = tel_links(setting('phone'));
$email   = setting('email');
$address = setting('address');
$mapUrl  = safe_url(setting('map_embed_url'));
$office  = t('สำนักงานนิคมอุตสาหกรรมมาบตาพุด', 'Map Ta Phut Industrial Estate Office');
// พิกัดสำนักงาน (ใช้เปิด Google Maps เมื่อไม่ได้ตั้งลิงก์ในหลังบ้าน) — ถ้าย้ายสำนักงาน แก้ที่นี่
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
?>
<?= $this->extend('layouts/site') ?>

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
            <a class="contact-map" href="<?= esc($openMap, 'attr') ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= esc(t('เปิดแผนที่ ', 'Open map: ') . $office . t(' ใน Google Maps', ' in Google Maps'), 'attr') ?>">
                <svg class="map-art" viewBox="0 0 800 520" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <defs>
                        <linearGradient id="mSea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b9dcef"/><stop offset="1" stop-color="#8fc4e3"/></linearGradient>
                        <linearGradient id="mLand" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4f1e8"/><stop offset="1" stop-color="#ece8db"/></linearGradient>
                        <pattern id="mGrid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="#e3ddcd" stroke-width="1"/></pattern>
                        <pattern id="mHatch" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0V10" stroke="#c9b6e6" stroke-width="3"/></pattern>
                        <filter id="mShadow" x="-20%" y="-20%" width="140%" height="160%"><feDropShadow dx="0" dy="6" stdDeviation="6" flood-color="#2c1647" flood-opacity=".28"/></filter>
                    </defs>
                    <rect width="800" height="520" fill="url(#mLand)"/>
                    <rect width="800" height="520" fill="url(#mGrid)"/>
                    <!-- พื้นที่สีเขียว -->
                    <g fill="#d6ecd2">
                        <path d="M30 40 C110 10 210 30 230 90 S150 190 70 170 10 90 30 40Z"/>
                        <path d="M610 30 C700 20 780 60 770 120 S660 180 610 140 560 50 610 30Z"/>
                        <path d="M560 250 C620 230 680 250 690 290 S620 340 570 320 520 270 560 250Z"/>
                        <circle cx="120" cy="300" r="46"/>
                    </g>
                    <g fill="#bfe0b8"><circle cx="80" cy="80" r="10"/><circle cx="105" cy="95" r="8"/><circle cx="660" cy="80" r="9"/><circle cx="690" cy="100" r="7"/><circle cx="610" cy="285" r="8"/></g>
                    <!-- นิคมอุตสาหกรรม -->
                    <path d="M300 150 L560 140 L585 255 L540 330 L320 340 L280 250Z" fill="#efe8f8" stroke="#b9a3da" stroke-width="2.5" stroke-dasharray="10 7"/>
                    <path d="M300 150 L560 140 L585 255 L540 330 L320 340 L280 250Z" fill="url(#mHatch)" opacity=".25"/>
                    <g fill="#ddd2ee" stroke="#c4b2e0" stroke-width="1.5">
                        <rect x="320" y="175" width="60" height="38" rx="5"/><rect x="395" y="170" width="48" height="44" rx="5"/><rect x="460" y="168" width="70" height="34" rx="5"/>
                        <rect x="315" y="270" width="54" height="44" rx="5"/><rect x="480" y="262" width="62" height="46" rx="5"/>
                    </g>
                    <g fill="#c4b2e0"><circle cx="350" cy="194" r="7"/><circle cx="500" cy="185" r="7"/><circle cx="510" cy="285" r="8"/></g>
                    <!-- ทะเลและท่าเรือ -->
                    <path d="M0 395 C120 380 220 410 340 398 S560 372 660 386 760 402 800 392 V520 H0Z" fill="url(#mSea)"/>
                    <path class="map-wave" d="M0 395 C120 380 220 410 340 398 S560 372 660 386 760 402 800 392" fill="none" stroke="#fff" stroke-width="3" opacity=".7"/>
                    <path class="map-wave w2" d="M0 430 C140 418 260 442 380 432 S600 410 800 428" fill="none" stroke="#fff" stroke-width="2" opacity=".45"/>
                    <g fill="#e7e2d5" stroke="#cfc7b2" stroke-width="2"><rect x="420" y="380" width="22" height="80" rx="3"/><rect x="390" y="452" width="120" height="20" rx="4"/><rect x="520" y="378" width="18" height="52" rx="3"/></g>
                    <!-- ถนน -->
                    <g fill="none" stroke-linecap="round">
                        <path d="M0 120 C200 105 420 125 600 110 S760 95 800 100" stroke="#e6c36a" stroke-width="16"/>
                        <path d="M0 120 C200 105 420 125 600 110 S760 95 800 100" stroke="#f7dc93" stroke-width="10"/>
                        <g stroke="#fff" stroke-width="9">
                            <path d="M260 0 L290 400"/><path d="M430 116 L425 395"/><path d="M600 110 L560 330"/><path d="M290 250 L585 250"/><path d="M150 112 L190 390"/>
                        </g>
                    </g>
                    <circle class="map-car" r="5" fill="#704a9f"><animateMotion dur="9s" repeatCount="indefinite" path="M0 120 C200 105 420 125 600 110 S760 95 800 100"/></circle>
                    <circle class="map-car" r="4.5" fill="#0e975f"><animateMotion dur="7s" repeatCount="indefinite" path="M430 116 L425 395"/></circle>
                    <!-- ชื่อสถานที่ -->
                    <g font-family="Prompt, sans-serif" text-anchor="middle">
                        <text x="440" y="235" font-size="17" font-weight="700" fill="#4e3272"><?= esc(t('นิคมอุตสาหกรรมมาบตาพุด', 'Map Ta Phut Industrial Estate')) ?></text>
                        <text x="140" y="96" font-size="13" fill="#8a6d1f" transform="rotate(-3 140 96)"><?= esc(t('ถนนสุขุมวิท (ทล.3)', 'Sukhumvit Rd. (Hwy 3)')) ?></text>
                        <text x="300" y="490" font-size="22" font-style="italic" fill="#5f93b5" letter-spacing="6"><?= esc(t('อ่าวไทย', 'Gulf of Thailand')) ?></text>
                        <text x="455" y="505" font-size="12" fill="#4a7a99"><?= esc(t('ท่าเรืออุตสาหกรรม', 'Industrial Port')) ?></text>
                        <text x="680" y="190" font-size="12" fill="#5d6b7e"><?= esc(t('ชุมชนมาบตาพุด', 'Map Ta Phut community')) ?></text>
                    </g>
                    <!-- เข็มทิศ -->
                    <g transform="translate(745 460)">
                        <circle r="26" fill="#fff" opacity=".9" filter="url(#mShadow)"/>
                        <path d="M0 -19 L6 0 L0 19 L-6 0Z" fill="#cfd6e0"/><path d="M0 -19 L6 0 L-6 0Z" fill="#d94848"/>
                        <text y="-30" font-size="11" font-weight="700" text-anchor="middle" fill="#4e3272" font-family="Prompt, sans-serif">N</text>
                    </g>
                    <!-- หมุดสำนักงาน -->
                    <g class="map-pin" transform="translate(430 205)">
                        <ellipse class="map-pin-pulse" cx="0" cy="0" rx="26" ry="9" fill="#704a9f"/>
                        <g class="map-pin-body" filter="url(#mShadow)">
                            <path d="M0 0 C-4 -12 -22 -24 -22 -42 A22 22 0 1 1 22 -42 C22 -24 4 -12 0 0Z" fill="#704a9f"/>
                            <path d="M0 0 C-4 -12 -22 -24 -22 -42 A22 22 0 0 1 0 -64Z" fill="#0e975f" opacity=".55"/>
                            <circle cy="-42" r="13" fill="#fff"/>
                            <image href="<?= base_url('assets/img/ieat-mark.png') ?>" x="-10" y="-52" width="20" height="20"/>
                        </g>
                    </g>
                </svg>
                <span class="map-open" aria-hidden="true"><?= $svg('pin') ?> <?= esc(t('แตะเพื่อเปิดใน Google Maps', 'Tap to open in Google Maps')) ?></span>
            </a>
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

