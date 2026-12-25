<?php
/** ต้นแบบ Concept A — Modern Environmental GIS (รออนุมัติ, development เท่านั้น) */
?>
<!DOCTYPE html>
<html lang="th">
<head>
<?= view('dev/map_concept_head', ['concept' => 'a', 'title' => 'Concept A — Modern Environmental GIS (ต้นแบบ)']) ?>
</head>
<body>
<div class="app" data-app data-url="<?= esc(site_url('api/monitoring-map'), 'attr') ?>" data-tiles="<?= esc(env('emcc.mapTileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 'attr') ?>" data-refresh="<?= (int) max(30, min(86400, (int) env('emcc.mapRefreshSeconds', 300))) ?>">
    <header class="top">
        <button type="button" class="btn btn-icon btn-ghost m-only" data-open-side aria-label="เปิดแผงภาพรวมและตัวกรอง" aria-controls="side" aria-expanded="false"><span class="ico" data-i="filter"></span></button>
        <div class="brand">
            <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><path d="M8.5 10.5c1.2-2 2.6-2.5 3.5-1s2.3 1 3.5-1"/></svg></span>
            <div class="brand-text">
                <h1>แผนที่สถานะการระบายมลพิษจากโรงงาน</h1>
                <p>ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม · ข้อมูลรายสถานีจากระบบตรวจวัดอัตโนมัติ</p>
            </div>
        </div>
        <div class="top-meta">
            <span class="fresh" data-fresh data-key="unknown">กำลังโหลด…</span>
            <span class="top-gen d-only">ข้อมูล API <b class="num" data-gen>–</b></span>
            <button type="button" class="btn btn-icon btn-ghost" data-refresh-btn aria-label="โหลดข้อมูลล่าสุด" title="โหลดข้อมูลล่าสุด"><span class="ico" data-i="refresh"></span></button>
            <button type="button" class="btn btn-icon btn-ghost" data-fullscreen aria-label="เต็มหน้าจอ" title="เต็มหน้าจอ"><span class="ico" data-i="fullscreen"></span></button>
        </div>
    </header>

    <div class="work" data-work>
        <aside class="side" id="side" data-side aria-label="ภาพรวมและตัวกรองสถานี">
            <div class="side-full">
                <div class="side-head">
                    <h2>ภาพรวมสถานี</h2>
                    <button type="button" class="btn btn-icon btn-ghost" data-collapse aria-label="ย่อแผง" title="ย่อแผง"><span class="ico" data-i="chevL"></span></button>
                </div>
                <div class="side-scroll">
                    <button type="button" class="total" data-all aria-pressed="true">
                        <span class="total-row"><span class="total-n num" data-total>–</span><span class="total-l">สถานีทั้งหมด</span></span>
                        <span class="dist" data-dist aria-hidden="true"></span>
                    </button>
                    <div class="status-list" data-status-list role="group" aria-label="กรองตามสถานะ (เลือกได้หลายสถานะ)"></div>

                    <div class="side-sec">
                        <h3>ค้นหาและตัวกรอง</h3>
                        <label class="searchbox"><span class="ico" data-i="search"></span><span class="sr">ค้นหาสถานีหรือผู้ประกอบการ</span><input class="input" type="search" data-filter="q" placeholder="ชื่อสถานีหรือผู้ประกอบการ"></label>
                        <label class="field">พื้นที่ (จังหวัด)<select class="select" data-filter="city"></select></label>
                        <label class="field">ระบบตรวจวัด<select class="select" data-filter="type"></select></label>
                    </div>
                    <div class="active" data-active hidden>
                        <div class="active-head"><span>ตัวกรองที่ใช้อยู่</span><button type="button" class="linkbtn" data-reset>ล้างทั้งหมด</button></div>
                        <div class="chips" data-chips></div>
                    </div>
                    <p class="side-note">แสดงเป็นรายสถานี เนื่องจาก API ไม่มีรหัสโรงงานสำหรับรวมสถานีของโรงงานเดียวกัน</p>
                </div>
            </div>
            <div class="rail" data-rail>
                <button type="button" class="rail-btn" data-expand aria-label="ขยายแผงภาพรวม" title="ขยายแผงภาพรวม"><span class="ico" data-i="chevR"></span></button>
                <div class="rail-list" data-rail-list></div>
                <button type="button" class="rail-btn" data-expand-search aria-label="ค้นหาสถานี" title="ค้นหาสถานี"><span class="ico" data-i="search"></span></button>
            </div>
        </aside>
        <div class="scrim" data-scrim hidden></div>

        <main class="stage" data-stage>
            <div id="map" class="map" aria-label="แผนที่สถานีตรวจวัด"></div>
            <div class="m-chips" data-m-chips role="group" aria-label="กรองตามสถานะ"></div>
            <div class="map-tools" role="toolbar" aria-label="เครื่องมือแผนที่">
                <button type="button" class="tool" data-fit title="ซูมให้เห็นทุกสถานี" aria-label="ซูมให้เห็นทุกสถานี"><span class="ico" data-i="fit"></span></button>
                <button type="button" class="tool" data-home title="กลับมุมมองเริ่มต้น" aria-label="กลับมุมมองเริ่มต้น"><span class="ico" data-i="home"></span></button>
            </div>
            <div class="legend" data-legend aria-label="คำอธิบายสถานะ"></div>
            <div class="note" data-note role="status" hidden></div>
        </main>

        <aside class="insp" data-insp aria-label="รายละเอียดสถานี" tabindex="-1"></aside>
    </div>
</div>
</body>
</html>
