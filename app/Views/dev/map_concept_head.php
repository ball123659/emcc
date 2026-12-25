<?php
/**
 * ส่วน <head> ร่วมของต้นแบบแผนที่ V2 — ใช้เฉพาะหน้า dev/map-concept/*
 * @var string $concept a|b|c
 * @var string $title
 * @var string|null $extraCss ชั้นสไตล์เพิ่ม (เช่น concept D ใช้โค้ด B + สไตล์ของตัวเอง)
 */
$asset = static fn (string $path): string => esc(base_url($path), 'attr');
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($title) ?></title>
<link rel="stylesheet" href="<?= $asset('fonts/prompt/prompt.css') ?>">
<link rel="stylesheet" href="<?= $asset('assets/vendor/leaflet/dist/leaflet.css') ?>">
<link rel="stylesheet" href="<?= $asset('assets/vendor/markercluster/MarkerCluster.css') ?>">
<link rel="stylesheet" href="<?= $asset('assets/prototypes/map-v2/base.css') ?>">
<link rel="stylesheet" href="<?= $asset('assets/prototypes/map-v2/concept-' . $concept . '.css') ?>">
<?php if (! empty($extraCss)): ?>
<link rel="stylesheet" href="<?= $asset('assets/prototypes/map-v2/concept-' . $extraCss . '.css') ?>">
<?php endif ?>
<script src="<?= $asset('assets/vendor/leaflet/dist/leaflet.js') ?>" defer></script>
<script src="<?= $asset('assets/vendor/markercluster/leaflet.markercluster.js') ?>" defer></script>
<script src="<?= $asset('assets/prototypes/map-v2/core.js') ?>" defer></script>
<script src="<?= $asset('assets/prototypes/map-v2/concept-' . $concept . '.js') ?>" defer></script>
