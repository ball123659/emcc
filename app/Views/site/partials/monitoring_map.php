<!-- แผนที่จุดตรวจวัดจาก API -->
<section class="map-section" id="map">
    <div class="map-section-head">
        <div class="section-title">
            <div>
                <h2><?= esc(t('แผนที่แสดงโรงงานและสถานะการระบายของเสีย', 'Factory Emission & Discharge Status Map')) ?></h2>
                <p><?= esc(t('แสดงพิกัดโรงงาน ประเภทระบบตรวจวัด และสถานะข้อมูลล่าสุด เช่น ปกติ เฝ้าระวัง เกินเกณฑ์ หรือไม่ส่งข้อมูล', 'Factory locations, monitoring system types and latest status — normal, watch, exceed or no data.')) ?></p>
            </div>
        </div>
    </div>
    <div class="monitor monitor-fullbleed" data-monitor-map data-url="<?= esc(site_url('api/monitoring-map'), 'attr') ?>" data-tiles="<?= esc(env('emcc.mapTileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 'attr') ?>" data-refresh="<?= (int) max(30, min(86400, (int) env('emcc.mapRefreshSeconds', 300))) ?>">
        <div class="monitor-map-wrap">
            <div class="monitor-ctrl is-closed" data-ctrl-panel>
                <div class="monitor-ctrl-inner">
                    <div class="monitor-ctrl-head">
                        <div class="monitor-ctrl-head-row">
                            <h3>ตัวกรองและสรุปสถานะ</h3>
                            <button type="button" class="monitor-ctrl-close" data-ctrl-close aria-label="ปิดตัวกรอง">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                            </button>
                        </div>
                        <p class="monitor-note">ข้อมูลแสดงเป็นรายสถานี เนื่องจาก API ไม่มีรหัสโรงงานสำหรับรวมสถานีอย่างแน่นอน</p>
                    </div>
                    <div class="monitor-summary" aria-label="สรุปสถานีตรวจวัด">
                        <button type="button" data-summary="all">ทั้งหมด <strong>–</strong></button>
                        <button type="button" data-summary="normal">ปกติ <strong>–</strong></button>
                        <button type="button" data-summary="warning">เฝ้าระวัง <strong>–</strong></button>
                        <button type="button" data-summary="alert">เกินเกณฑ์ <strong>–</strong></button>
                        <button type="button" data-summary="offline">ไม่ส่งข้อมูล <strong>–</strong></button>
                        <button type="button" data-summary="unknown">ไม่ทราบสถานะ <strong>–</strong></button>
                    </div>
                    <div class="monitor-filters">
                        <label>ค้นหาสถานีหรือผู้ประกอบการ <input type="search" data-filter="search" placeholder="พิมพ์ชื่อเพื่อค้นหา"></label>
                        <label>พื้นที่ <select data-filter="city"><option value="">ทุกพื้นที่</option></select></label>
                        <label>ระบบตรวจวัด <select data-filter="type"><option value="">ทุกระบบ</option></select></label>
                        <label>สถานะ <select data-filter="status"><option value="">ทุกสถานะ</option><option value="normal">ปกติ</option><option value="warning">เฝ้าระวัง</option><option value="alert">เกินเกณฑ์</option><option value="offline">ไม่ส่งข้อมูล</option><option value="unknown">ไม่ทราบสถานะ</option></select></label>
                        <button type="button" data-reset-filters>ล้างตัวกรอง</button>
                    </div>
                </div>
            </div>
            <button class="monitor-ctrl-tab" type="button" data-ctrl-toggle aria-label="แสดงตัวกรอง" aria-expanded="false">
                <svg class="ctrl-ico-desktop" viewBox="0 0 10 16" aria-hidden="true" focusable="false"><polyline points="7,1 2,8 7,15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg class="ctrl-ico-mobile" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M7 12h10M10 18h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span class="ctrl-label-mobile">ตัวกรอง</span>
            </button>
            <div class="monitor-actions" role="toolbar" aria-label="เครื่องมือแผนที่">
                <button type="button" data-fit title="ซูมให้เห็นทุกสถานี">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>แสดงทุกจุด</span>
                </button>
                <button type="button" data-reset-map title="กลับไปยังมุมมองเริ่มต้น">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>รีเซ็ตแผนที่</span>
                </button>
                <button type="button" data-fullscreen title="สลับโหมดเต็มหน้าจอ">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>เต็มหน้าจอ</span>
                </button>
            </div>
            <div id="emcc-map" aria-label="แผนที่สถานีตรวจวัด"></div>
            <div class="monitor-dock">
                <div class="monitor-legend"><span class="normal">ปกติ</span><span class="warning">เฝ้าระวัง</span><span class="alert">เกินเกณฑ์</span><span class="offline">ไม่ส่งข้อมูล</span><span class="unknown">ไม่ทราบสถานะ</span></div>
                <div class="monitor-toolbar"><span class="monitor-live-dot" aria-hidden="true"></span><span data-message role="status">กำลังโหลดข้อมูลสถานี…</span></div>
            </div>
            <aside class="mp-panel" data-panel role="dialog" aria-modal="false" aria-labelledby="mp-title" hidden></aside>
        </div>
    </div>
</section>
