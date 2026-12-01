<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<?= view('site/partials/banner', [
    'heading' => t('ค้นหา', 'Search'),
    'text'    => t('ค้นหาข่าวสาร ประกาศ และเอกสารดาวน์โหลดทั้งหมดของศูนย์ EMCC', 'Search all EMCC news, notices and documents'),
    'crumbs'  => [[t('ค้นหา', 'Search'), null]],
]) ?>

<div class="page-wrap">
    <div class="container">
        <form class="search-page-form" method="get" action="<?= site_url('search') ?>" role="search">
            <span aria-hidden="true">🔍</span>
            <input type="search" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" minlength="2" required placeholder="<?= esc(t('พิมพ์คำที่ต้องการค้นหา อย่างน้อย 2 ตัวอักษร', 'Type at least 2 characters'), 'attr') ?>" aria-label="<?= esc(t('คำค้นหา', 'Search terms'), 'attr') ?>">
            <button type="submit" class="btn btn-primary"><?= esc(t('ค้นหา', 'Search')) ?></button>
        </form>

        <?php if (mb_strlen($q) >= 2): ?>
        <p class="dl-count"><?= esc(t('พบ ' . number_format(count($news) + count($downloads)) . ' รายการ สำหรับ "' . $q . '"', number_format(count($news) + count($downloads)) . ' results for "' . $q . '"')) ?><?php if ($more): ?> — <?= esc(t('แสดงเฉพาะ 30 รายการแรกของแต่ละหมวด ลองใช้คำที่เจาะจงขึ้น', 'showing the first 30 per section; try a more specific keyword')) ?><?php endif ?></p>

        <?php if ($news === [] && $downloads === []): ?>
        <div class="empty-state">
            <span aria-hidden="true">🔎</span>
            <p><?= esc(t('ไม่พบผลลัพธ์ ลองใช้คำที่สั้นลง หรือคำอื่นที่มีความหมายใกล้เคียง', 'No results. Try a shorter or different keyword.')) ?></p>
        </div>
        <?php endif ?>

        <?php if ($news !== []): ?>
        <div class="section-head"><h2><?= esc(t('ข่าวสาร', 'News')) ?> <span class="count-pill"><?= count($news) ?></span></h2></div>
        <div class="article-grid">
            <?php foreach ($news as $i => $item): ?>
            <?= view('site/partials/article_card', ['item' => $item, 'i' => $i]) ?>
            <?php endforeach ?>
        </div>
        <?php endif ?>

        <?php if ($downloads !== []): ?>
        <div class="section-head" style="margin-top:44px"><h2><?= esc(t('เอกสารดาวน์โหลด', 'Documents')) ?> <span class="count-pill"><?= count($downloads) ?></span></h2></div>
        <div class="list-card">
            <?php foreach ($downloads as $item): $isLink = $item['type'] === 'link'; $badge = file_badge($item['file_extension'], $isLink); ?>
            <a class="list-item" href="<?= esc($item['url'], 'attr') ?>"<?= $isLink ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <span class="file-ico <?= esc($badge['class'], 'attr') ?>" aria-hidden="true"><?= esc($badge['label']) ?></span>
                <div class="grow">
                    <strong><?= esc(loc($item, 'title')) ?></strong>
                    <small><?= esc($item['category_name']) ?></small>
                </div>
                <span class="download-btn" aria-hidden="true"><?= $isLink ? '↗' : '⬇' ?></span>
            </a>
            <?php endforeach ?>
        </div>
        <?php endif ?>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
