<?php
$latest = [];

try {
    $latest = (new \App\Models\NewsModel())->published()->findAll(3);
} catch (\Throwable) {
    // ฐานข้อมูลใช้ไม่ได้ — แสดงหน้า 404 โดยไม่มีข่าวล่าสุด
}
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<section class="nf">
    <div class="container nf-inner">
        <div class="nf-art" aria-hidden="true">
            <span class="nf-num">4</span><span class="nf-globe">🌏</span><span class="nf-num">4</span>
        </div>
        <h1><?= esc(t('ไม่พบหน้าที่ต้องการ', 'Page not found')) ?></h1>
        <p><?= esc(t('ลิงก์อาจไม่ถูกต้อง หรือข้อมูลถูกย้าย/ลบไปแล้ว ลองค้นหาหรือกลับไปหน้าแรก', 'The link may be wrong or the content was moved or removed. Try searching or go back home.')) ?></p>
        <form class="search-page-form nf-search" method="get" action="<?= site_url('search') ?>" role="search">
            <span aria-hidden="true">🔍</span>
            <input type="search" name="q" maxlength="100" minlength="2" required placeholder="<?= esc(t('ค้นหาข่าวหรือเอกสาร', 'Search news or documents'), 'attr') ?>" aria-label="<?= esc(t('คำค้นหา', 'Search terms'), 'attr') ?>">
            <button type="submit" class="btn btn-primary"><?= esc(t('ค้นหา', 'Search')) ?></button>
        </form>
        <a class="btn btn-outline" href="<?= site_url('/') ?>"><?= esc(t('← กลับหน้าแรก', '← Back to home')) ?></a>

        <?php if ($latest !== []): ?>
        <div class="nf-latest">
            <h2><?= esc(t('ข่าวล่าสุด', 'Latest news')) ?></h2>
            <?php foreach ($latest as $item): ?>
            <a class="list-item" href="<?= esc(news_url($item), 'attr') ?>"><div><strong><?= esc(loc($item, 'title')) ?></strong><small><?= esc(site_date($item['published_at'])) ?></small></div><span class="dl-action"><?= ui_icon('eye') ?><span><?= esc(t('อ่าน', 'Read')) ?></span></span></a>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
