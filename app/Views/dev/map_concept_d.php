<?php
/** ต้นแบบ Concept D — Concept B ปรับหน้าตาแบบเอกสารราชการ/เครื่องมือวัด (ใช้ JS ของ B, development เท่านั้น) */
?>
<!DOCTYPE html>
<html lang="th">
<head>
<?= view('dev/map_concept_head', ['concept' => 'b', 'extraCss' => 'd', 'title' => 'Concept D — แผนที่สถานีตรวจวัด (ต้นแบบ)']) ?>
<?php if (empty($embedded) && service('request')->getGet('sim') !== null): // ตัวจำลองข้อมูลสดสำหรับดู animation (หน้านี้เปิดได้เฉพาะ development อยู่แล้ว) ?>
<script src="<?= esc(base_url('assets/prototypes/map-v2/sim-b.js'), 'attr') ?>" defer></script>
<?php endif ?>
<?php if (! empty($embedded)): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/map-theme.css') . '?v=' . filemtime(FCPATH . 'assets/css/map-theme.css'), 'attr') ?>">
<script src="<?= esc(base_url('assets/js/map-theme.js') . '?v=' . filemtime(FCPATH . 'assets/js/map-theme.js'), 'attr') ?>" defer></script>
<?php endif ?>
</head>
<body>
<div class="app" data-app data-url="<?= esc(site_url('api/monitoring-map'), 'attr') ?>" data-tiles="<?= esc(env('emcc.mapTileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 'attr') ?>" data-refresh="<?= (int) max(30, min(86400, (int) env('emcc.mapRefreshSeconds', 300))) ?>">
    <header class="top">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true"><b>EMCC</b><small>ศูนย์เฝ้าระวังฯ</small></span>
            <div class="brand-text">
                <h1>ระบบติดตามการระบายมลพิษ</h1>
                <p>แผนที่สถานีตรวจวัดคุณภาพอากาศ น้ำ และปล่องระบาย</p>
            </div>
        </div>
        <dl class="kpis" data-kpis aria-label="สรุปภาพรวม"></dl>
        <div class="top-meta">
            <?php if (! empty($embedded)): ?>
            <details class="map-settings" data-map-settings>
                <summary title="&#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634;" aria-label="&#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/><path d="M19.4 13a8 8 0 0 0 0-2l2-1.5-2-3.4-2.3 1a8 8 0 0 0-1.7-1L15 3H9l-.4 3.1a8 8 0 0 0-1.7 1l-2.3-1-2 3.4 2 1.5a8 8 0 0 0 0 2l-2 1.5 2 3.4 2.3-1a8 8 0 0 0 1.7 1L9 21h6l.4-3.1a8 8 0 0 0 1.7-1l2.3 1 2-3.4-2-1.5Z"/></svg>
                </summary>
                <div class="map-settings-panel" role="group" aria-label="&#3650;&#3627;&#3617;&#3604;&#3626;&#3637;">
                    <div class="map-settings-title">&#3650;&#3627;&#3617;&#3604;&#3626;&#3637;</div>
                    <button type="button" data-map-theme="light"><span aria-hidden="true">&#9728;</span> &#3626;&#3623;&#3656;&#3634;&#3591;</button>
                    <button type="button" data-map-theme="dark"><span aria-hidden="true">&#9790;</span> &#3617;&#3639;&#3604;</button>
                    <button type="button" data-map-theme="system"><span aria-hidden="true">&#9680;</span> &#3605;&#3634;&#3617;&#3619;&#3632;&#3610;&#3610;</button>
                </div>
            </details>
            <?php endif ?>
            <div class="fresh-box">
                <span class="fresh" data-fresh data-key="unknown">กำลังโหลด…</span>
                <span class="fresh-sub">API <b class="num" data-gen>–</b></span>
            </div>
            <button type="button" class="btn btn-icon" data-fullscreen aria-label="เต็มหน้าจอ" title="เต็มหน้าจอ"><span class="ico" data-i="fullscreen"></span></button>
        </div>
    </header>

    <div class="work" data-work>
        <aside class="explorer" data-side aria-label="รายการสถานี">
            <button type="button" class="sheet-handle" data-sheet-toggle aria-label="ขยาย/ย่อรายการสถานี"></button>
            <section class="dist-card" aria-label="สัดส่วนสถานะสถานี">
                <div class="dist-head"><h2>สถานะสถานี</h2><span class="dist-total"><b class="num" data-total>–</b> สถานี</span></div>
                <div class="dist-bar" data-dist aria-hidden="true"></div>
                <div class="dist-grid" data-dist-grid role="group" aria-label="กรองตามสถานะ (เลือกได้หลายสถานะ)"></div>
            </section>
            <div class="ex-tools">
                <label class="searchbox"><span class="ico" data-i="search"></span><span class="sr">ค้นหา</span><input class="input" type="search" data-filter="q" placeholder="ค้นหาสถานี / ผู้ประกอบการ"></label>
                <button type="button" class="btn btn-icon" data-more aria-expanded="false" aria-controls="more" title="ตัวกรองเพิ่มเติม"><span class="ico" data-i="filter"></span><span class="dot" data-more-dot hidden></span></button>
            </div>
            <div class="more" id="more" data-more-panel hidden>
                <label class="field">พื้นที่ (จังหวัด)<select class="select" data-filter="city"></select></label>
                <label class="field">ระบบตรวจวัด<select class="select" data-filter="type"></select></label>
            </div>
            <div class="ex-bar">
                <span data-result>–</span>
                <span class="ex-bar-r"><label class="sort">เรียง <select data-sort><option value="sev">ความรุนแรง</option><option value="pct">% ของเกณฑ์</option><option value="name">ชื่อ</option><option value="age">ข้อมูลเก่าสุด</option></select></label><button type="button" class="linkbtn" data-reset hidden>ล้างตัวกรอง</button></span>
            </div>
            <ul class="slist" data-list role="listbox" aria-label="สถานีตามตัวกรอง"></ul>
        </aside>
        <button type="button" class="ex-toggle" data-collapse aria-label="ซ่อนรายการสถานี" aria-expanded="true"><span class="ico" data-i="chevL"></span></button>

        <main class="stage" data-stage>
            <div id="map" class="map" aria-label="แผนที่สถานีตรวจวัด"></div>
            <div class="map-tools" role="toolbar" aria-label="เครื่องมือแผนที่">
                <button type="button" class="btn" data-fit><span class="ico" data-i="fit"></span><span>ทุกสถานี</span></button>
                <button type="button" class="btn btn-icon" data-home aria-label="กลับมุมมองเริ่มต้น (นิคมอุตสาหกรรมมาบตาพุด)" title="กลับมุมมองเริ่มต้น (นิคมอุตสาหกรรมมาบตาพุด)"><span class="ico" data-i="home"></span></button>
            </div>
            <details class="legend" data-legend>
                <summary>คำอธิบายสัญลักษณ์</summary>
                <div class="legend-body" data-legend-body></div>
            </details>
            <div class="note" data-note role="status" hidden></div>
        </main>

        <aside class="insp" data-insp aria-label="รายละเอียดสถานี" tabindex="-1"></aside>
    </div>
</div>
</body>
</html>
