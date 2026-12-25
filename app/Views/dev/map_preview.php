<?php
/**
 * หน้าทดสอบแผนที่สำหรับเครื่อง dev — ไม่ใช้ฐานข้อมูล (layout หลักเรียก setting() ซึ่งต้องต่อ DB)
 * เปิดได้เฉพาะ CI_ENVIRONMENT = development ดู MonitoringMap::preview()
 */
$asset = static fn (string $path): string => esc(base_url($path), 'attr');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ทดสอบแผนที่จุดตรวจวัด (dev)</title>
    <link rel="stylesheet" href="<?= $asset('fonts/prompt/prompt.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/vendor/leaflet/dist/leaflet.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/vendor/markercluster/MarkerCluster.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/css/monitoring-map.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/css/site.css') ?>">
</head>
<body>
<?= view('site/partials/monitoring_map') ?>
<script src="<?= $asset('assets/vendor/leaflet/dist/leaflet.js') ?>" defer></script>
<script src="<?= $asset('assets/vendor/markercluster/leaflet.markercluster.js') ?>" defer></script>
<script src="<?= $asset('assets/js/monitoring-map.js') ?>" defer></script>
</body>
</html>
