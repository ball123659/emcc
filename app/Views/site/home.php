<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>

<?php
$total  = count($slides) + 1;
$enLine = 'Environmental Monitoring & Control Center:';
?>
<section class="slideshow" data-slideshow aria-roledescription="carousel" aria-label="<?= esc(t('ภาพไฮไลต์', 'Highlights'), 'attr') ?>">
    <div class="slides" data-track>
        <?php /* สไลด์แรก (บังคับแสดงก่อนเสมอ): ตัวอักษรเคลื่อนไหว — ไม่ได้มาจากหลังบ้าน */ ?>
        <div class="slide slide-intro is-active" role="group" aria-roledescription="slide" aria-label="1 / <?= $total ?>" data-duration="8000">
            <picture class="slide-photo">
                <source media="(max-width: 720px)" srcset="<?= base_url('assets/img/hero-emcc-sm.webp') ?>">
                <img src="<?= base_url('assets/img/hero-emcc.webp') ?>" alt="" fetchpriority="high">
            </picture>
            <div class="intro-shade" aria-hidden="true"></div>
            <div class="intro-content">
                <div class="intro-logo"><img src="<?= base_url('assets/img/ieat-logo.png') ?>" alt="I-EA-T"></div>
                <span class="intro-divider" aria-hidden="true"></span>
                <div class="intro-text">
                    <h1 class="intro-title"><?= esc(t('ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม', 'Environmental Monitoring & Control Center')) ?></h1>
                    <p class="intro-sub" aria-label="<?= esc($enLine . ' EMCC', 'attr') ?>"><?php
                        foreach (preg_split('//u', $enLine, -1, PREG_SPLIT_NO_EMPTY) as $i => $ch) {
                            echo '<span style="--i:' . $i . '" aria-hidden="true">' . ($ch === ' ' ? '&nbsp;' : esc($ch)) . '</span>';
                        }
                    ?> <b aria-hidden="true">EMCC</b></p>
                    <p class="intro-note"><?= esc(t('นิคมอุตสาหกรรมในพื้นที่มาบตาพุดคอมเพล็กซ์ · การนิคมอุตสาหกรรมแห่งประเทศไทย', 'Map Ta Phut Complex industrial estates · Industrial Estate Authority of Thailand')) ?></p>
                </div>
                <svg class="intro-leaf" viewBox="0 0 120 90" aria-hidden="true"><path d="M8 82 C40 70 70 52 92 24" fill="none" stroke="#3cb44a" stroke-width="4" stroke-linecap="round"/><path d="M92 24 C96 8 108 4 116 2 C114 18 106 34 92 40 C84 44 78 40 80 34 C82 30 88 28 92 24Z" fill="#6cc04a"/></svg>
            </div>
        </div>

        <?php foreach ($slides as $i => $slide):
            $img    = media_url(site_locale() === 'en' && $slide['image_en'] ? $slide['image_en'] : $slide['image_th']) ?? media_url($slide['image_th']);
            $mobile = media_url($slide['image_mobile']);
            $tag    = $slide['href'] ? 'a' : 'div';
            $attrs  = $slide['href'] ? ' href="' . esc($slide['href'], 'attr') . '"' . ($slide['link_type'] === 'url' && $slide['open_new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') : '';
        ?>
        <<?= $tag ?> class="slide photo" role="group" aria-roledescription="slide" aria-label="<?= $i + 2 ?> / <?= $total ?>"<?= $attrs ?> aria-hidden="true" tabindex="-1">
            <?php if ($img): ?>
            <picture class="slide-photo">
                <?php if ($mobile): ?><source media="(max-width: 720px)" srcset="<?= esc($mobile, 'attr') ?>"><?php endif ?>
                <img src="<?= esc($img, 'attr') ?>" alt="<?= esc(loc($slide, 'alt'), 'attr') ?>" loading="lazy">
            </picture>
            <?php endif ?>
        </<?= $tag ?>>
        <?php endforeach ?>
    </div>
    <?php if ($total > 1): ?>
    <div class="slide-arrows">
        <button class="slide-arrow" type="button" data-prev aria-label="<?= esc(t('ภาพก่อนหน้า', 'Previous slide'), 'attr') ?>">‹</button>
        <button class="slide-arrow" type="button" data-next aria-label="<?= esc(t('ภาพถัดไป', 'Next slide'), 'attr') ?>">›</button>
    </div>
    <div class="slide-dots" data-dots>
        <?php for ($i = 0; $i < $total; $i++): ?>
        <button type="button" class="slide-dot<?= $i === 0 ? ' active' : '' ?>" aria-label="<?= esc(t('ภาพที่ ', 'Slide ') . ($i + 1), 'attr') ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
        <?php endfor ?>
    </div>
    <div class="slide-progress"><div class="slide-progress-bar" data-progress></div></div>
    <?php endif ?>
</section>

<section class="quick-section">
    <div class="container quick-grid">
        <?php foreach ([
            ['#map', '🗺️', t('แผนที่จุดตรวจวัด', 'Monitoring Map'), t('สถานะการระบายของโรงงานล่าสุด', 'Latest factory emission status')],
            [site_url('news'), '📰', t('ข่าวสารและกิจกรรม', 'News & Activities'), t('ประกาศและความเคลื่อนไหวของศูนย์', 'Notices and updates from the center')],
            [site_url('downloads'), '📂', t('ดาวน์โหลดเอกสาร', 'Downloads'), t('รายงาน คู่มือ และแบบฟอร์ม', 'Reports, manuals and forms')],
            [site_url('contact'), '📞', t('ติดต่อเรา', 'Contact Us'), t('ช่องทางติดต่อศูนย์ EMCC', 'Ways to reach EMCC')],
        ] as [$href, $ico, $label, $text]): ?>
        <a class="quick-card" href="<?= esc($href, 'attr') ?>">
            <span class="quick-icon" aria-hidden="true"><?= $ico ?></span>
            <span><strong><?= esc($label) ?></strong><small><?= esc($text) ?></small></span>
            <span class="quick-arrow" aria-hidden="true">→</span>
        </a>
        <?php endforeach ?>
    </div>
</section>

<section class="stats-strip" aria-label="<?= esc(t('ตัวเลขสรุป', 'At a glance'), 'attr') ?>">
    <div class="container stats-row">
        <?php foreach ([
            [$stats['news'], t('ข่าวและประกาศ', 'News & notices')],
            [$stats['views'], t('ครั้งที่อ่านข่าว', 'News views')],
            [$stats['downloads'], t('เอกสารให้ดาวน์โหลด', 'Documents')],
            [$stats['hits'], t('ครั้งที่ดาวน์โหลด', 'Downloads')],
        ] as [$n, $label]): ?>
        <div class="stat-item"><strong data-count="<?= (int) $n ?>"><?= number_format((int) $n) ?></strong><span><?= esc($label) ?></span></div>
        <?php endforeach ?>
    </div>
</section>

<!-- แผนที่จุดตรวจวัด: พื้นที่ของระบบแผนที่ (dev อีกคน) — อย่าแก้ส่วนนี้ -->
<section class="map-section" id="map">
    <div class="container">
        <div class="section-title">
            <div>
                <h2><?= esc(t('แผนที่แสดงโรงงานและสถานะการระบายของเสีย', 'Factory Emission & Discharge Status Map')) ?></h2>
                <p><?= esc(t('แสดงพิกัดโรงงาน ประเภทระบบตรวจวัด และสถานะข้อมูลล่าสุด เช่น ปกติ เฝ้าระวัง เกินเกณฑ์ หรือไม่ส่งข้อมูล', 'Factory locations, monitoring system types and latest status — normal, watch, exceed or no data.')) ?></p>
            </div>
        </div>
    </div>
    <div class="map-fullbleed">
        <div class="map-box" id="emcc-map">
            <div class="map-placeholder">
                <span aria-hidden="true">🗺️</span>
                <p><?= esc(t('ระบบแผนที่จุดตรวจวัดกำลังจัดทำ', 'The monitoring map is coming soon')) ?></p>
            </div>
        </div>
    </div>
</section>

<?php if ($news !== []): ?>
<section class="section news-section" id="news">
    <div class="container">
        <div class="section-title">
            <div>
                <h2><?= esc(t('ข่าวสารและประกาศ', 'News & Announcements')) ?></h2>
                <p><?= esc(t('ประกาศ กิจกรรม และความเคลื่อนไหวล่าสุดของศูนย์ EMCC', 'Latest notices, activities and updates from EMCC')) ?></p>
            </div>
        </div>
        <?php $lead = $news[0]; $leadUrl = news_url($lead); $leadImg = media_url($lead['cover_image']); ?>
        <div class="news-showcase">
            <article class="news-lead">
                <a class="news-lead-img" href="<?= esc($leadUrl, 'attr') ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($leadImg): ?><img src="<?= esc($leadImg, 'attr') ?>" alt="" loading="lazy"><?php endif ?>
                </a>
                <div class="news-lead-body">
                    <div class="news-meta">
                        <?php if ($lead['category_name'] !== ''): ?><span class="news-tag"><?= esc($lead['category_name']) ?></span><?php endif ?>
                        <?= new_badge($lead['published_at']) ?>
                        <span class="news-by"><?= esc(site_date($lead['published_at'])) ?></span>
                    </div>
                    <h3><a href="<?= esc($leadUrl, 'attr') ?>"><?= esc(loc($lead, 'title')) ?></a></h3>
                    <?php if (loc($lead, 'excerpt') !== ''): ?><p><?= esc(mb_strimwidth(loc($lead, 'excerpt'), 0, 200, '…')) ?></p><?php endif ?>
                    <a class="news-more" href="<?= esc($leadUrl, 'attr') ?>"><?= esc(t('อ่านต่อ', 'Read More')) ?> <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <?php if (count($news) > 1): ?>
            <div class="news-grid">
                <?php foreach (array_slice($news, 1) as $item): ?>
                <?= view('site/partials/news_card', ['item' => $item]) ?>
                <?php endforeach ?>
            </div>
            <?php endif ?>
        </div>
        <div class="news-cta-wrap">
            <a class="news-cta" href="<?= site_url('news') ?>"><b><?= esc(t('อ่านเพิ่มเติม', 'Read more')) ?></b><span aria-hidden="true">↗</span></a>
        </div>
    </div>
</section>
<?php endif ?>

<?php if ($downloads !== []): ?>
<section class="data-strip" id="download">
    <div class="container">
        <div class="list-card">
            <div class="list-card-head">
                <h3><?= esc(t('ดาวน์โหลดข้อมูลและเอกสาร', 'Downloads & Documents')) ?></h3>
                <a class="see-all" href="<?= site_url('downloads') ?>"><?= esc(t('ดูทั้งหมด →', 'See all →')) ?></a>
            </div>
            <?php foreach ($downloads as $item):
                $isLink = $item['type'] === 'link';
            ?>
            <a class="list-item" href="<?= esc($item['url'], 'attr') ?>"<?= $isLink ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <div>
                    <strong><?= esc(loc($item, 'title')) ?></strong><?= new_badge($item['created_at']) ?>
                    <small><?= esc(implode(' · ', array_filter([$item['category_name'], $isLink ? t('ลิงก์ภายนอก', 'External link') : strtoupper((string) $item['file_extension']) . ' ' . human_size((int) $item['file_size'])]))) ?></small>
                </div>
                <span class="download-btn" aria-hidden="true"><?= $isLink ? '↗' : '⬇' ?></span>
            </a>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<?= $this->endSection() ?>

<?= $this->section('after') ?>
<?= view('site/partials/popups', ['popups' => $popups]) ?>
<?= $this->endSection() ?>
