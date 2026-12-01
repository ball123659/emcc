<?php
/** แถวไฟล์ดาวน์โหลดแบบย่อ (หน้าแรก / หน้าค้นหา) — ตัวแปร: $item */
$isLink = $item['type'] === 'link';
$badge  = file_badge($item['file_extension'], $isLink);
$meta   = array_filter([
    $item['category_name'],
    $isLink ? t('ลิงก์ภายนอก', 'External link') : strtoupper((string) $item['file_extension']) . ' · ' . human_size((int) $item['file_size']),
]);
?>
<a class="list-item dl-item" href="<?= esc($item['url'], 'attr') ?>"<?= $isLink ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
    <span class="file-ico <?= esc($badge['class'], 'attr') ?>" aria-hidden="true"><?= esc($badge['label']) ?></span>
    <span class="grow">
        <strong><?= esc(loc($item, 'title')) ?></strong><?= new_badge($item['updated_at'] ?? $item['created_at']) ?>
        <small><?= esc(implode(' · ', $meta)) ?></small>
    </span>
    <span class="dl-action"><?= ui_icon($isLink ? 'external' : 'download') ?><span><?= esc($isLink ? t('เปิดลิงก์', 'Open link') : t('ดาวน์โหลด', 'Download')) ?></span></span>
</a>
