<?php
/** ต้นแบบ Concept B — Environmental Intelligence Platform (รออนุมัติ, development เท่านั้น) */
?>
<!DOCTYPE html>
<html lang="th">
<head>
<?= view('dev/map_concept_head', ['concept' => 'b', 'title' => 'Concept B — Environmental Intelligence Platform (ต้นแบบ)']) ?>
<?php if (service('request')->getGet('sim') !== null): // ตัวจำลองข้อมูลสดสำหรับดู animation (หน้านี้เปิดได้เฉพาะ development อยู่แล้ว) ?>
<script src="<?= esc(base_url('assets/prototypes/map-v2/sim-b.js'), 'attr') ?>" defer></script>
<?php endif ?>
</head>
<body>
<div class="app" data-app data-url="<?= esc(site_url('api/monitoring-map'), 'attr') ?>" data-tiles="<?= esc(env('emcc.mapTileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 'attr') ?>" data-refresh="3600">
    <header class="top">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">EMCC</span>
            <div class="brand-text">
                <h1>ระบบติดตามการระบายมลพิษ</h1>
                <p>แผนที่สถานีตรวจวัดคุณภาพอากาศ น้ำ และปล่องระบาย</p>
            </div>
        </div>
        <dl class="kpis" data-kpis aria-label="สรุปภาพรวม"></dl>
        <div class="top-meta">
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
