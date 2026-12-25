<?php
/** ต้นแบบ Concept C — Government Environmental Command Center (รออนุมัติ, development เท่านั้น) */
?>
<!DOCTYPE html>
<html lang="th">
<head>
<?= view('dev/map_concept_head', ['concept' => 'c', 'title' => 'Concept C — Environmental Command Center (ต้นแบบ)']) ?>
</head>
<body>
<div class="app view-map" data-app data-url="<?= esc(site_url('api/monitoring-map'), 'attr') ?>" data-tiles="<?= esc(env('emcc.mapTileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 'attr') ?>" data-refresh="<?= (int) max(30, min(86400, (int) env('emcc.mapRefreshSeconds', 300))) ?>">
    <header class="top">
        <div class="brand">
            <h1>ศูนย์เฝ้าระวังการระบายมลพิษ</h1>
            <span class="brand-sub">EMCC · แผนที่สถานะสถานีตรวจวัดอัตโนมัติ</span>
        </div>
        <div class="top-meta">
            <div class="clock" aria-label="เวลาข้อมูล">
                <span class="fresh" data-fresh data-key="unknown">กำลังโหลด…</span>
                <span class="clock-t">ข้อมูล API <b class="num" data-gen>–</b></span>
            </div>
            <button type="button" class="btn" data-refresh-btn><span class="ico" data-i="refresh"></span><span class="lbl">รีเฟรช</span></button>
            <button type="button" class="btn btn-icon" data-fullscreen aria-label="เต็มหน้าจอ" title="เต็มหน้าจอ"><span class="ico" data-i="fullscreen"></span></button>
        </div>
    </header>

    <nav class="strip" data-strip aria-label="สรุปสถานะ — คลิกเพื่อกรอง"></nav>

    <div class="work" data-work>
        <aside class="queue" data-side aria-label="คิวติดตามสถานี">
            <div class="q-head">
                <h2>คิวติดตาม</h2>
                <button type="button" class="btn btn-icon btn-ghost d-only" data-collapse aria-label="ซ่อนคิวติดตาม" title="ซ่อนคิวติดตาม"><span class="ico" data-i="chevL"></span></button>
            </div>
            <div class="q-tools">
                <label class="searchbox"><span class="ico" data-i="search"></span><span class="sr">ค้นหา</span><input class="input" type="search" data-filter="q" placeholder="ค้นหาสถานี / ผู้ประกอบการ"></label>
                <div class="q-sel">
                    <select class="select" data-filter="city" aria-label="พื้นที่"></select>
                    <select class="select" data-filter="type" aria-label="ระบบตรวจวัด"></select>
                </div>
                <div class="q-active" data-active hidden><span data-active-text></span><button type="button" class="linkbtn" data-reset>ล้างตัวกรอง</button></div>
            </div>
            <div class="q-body" data-queue></div>
        </aside>
        <button type="button" class="q-open" data-expand hidden><span class="ico" data-i="list"></span><span>คิวติดตาม</span><b data-q-count>–</b></button>

        <main class="stage" data-stage>
            <div id="map" class="map" aria-label="แผนที่สถานีตรวจวัด"></div>
            <div class="map-tools" role="toolbar" aria-label="เครื่องมือแผนที่">
                <label class="focus-toggle" title="ทำให้สถานีปกติและไม่ส่งข้อมูลจางลง เพื่อเห็นสถานีผิดปกติชัดขึ้น"><input type="checkbox" data-focus><span class="sw" aria-hidden="true"></span><span>เน้นสถานีผิดปกติ</span></label>
                <button type="button" class="btn btn-icon" data-fit aria-label="ซูมให้เห็นทุกสถานี" title="ซูมให้เห็นทุกสถานี"><span class="ico" data-i="fit"></span></button>
                <button type="button" class="btn btn-icon" data-home aria-label="กลับมุมมองเริ่มต้น" title="กลับมุมมองเริ่มต้น"><span class="ico" data-i="home"></span></button>
            </div>
            <div class="legend" data-legend aria-label="คำอธิบายสัญลักษณ์"></div>
            <div class="note" data-note role="status" hidden></div>
        </main>

        <aside class="insp" data-insp aria-label="รายละเอียดสถานี" tabindex="-1"></aside>
    </div>

    <nav class="m-switch" aria-label="สลับมุมมอง">
        <button type="button" data-view="map" aria-pressed="true">แผนที่</button>
        <button type="button" data-view="list" aria-pressed="false">คิวติดตาม <b data-q-count2>–</b></button>
    </nav>
</div>
</body>
</html>
