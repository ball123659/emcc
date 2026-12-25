/* Concept C — Government Environmental Command Center (ต้นแบบ) */
(() => {
  'use strict';
  const E = window.EMCC;
  const app = document.querySelector('[data-app]');
  if (!app || !E || !window.L) return;
  const {STATUS, RANK, st, el, SVG, glyph, icon, badge} = E;
  const $ = s => app.querySelector(s);
  app.querySelectorAll('[data-i]').forEach(n => { n.innerHTML = SVG[n.dataset.i]; });
  const insp = $('[data-insp]'), note = $('[data-note]'), queue = $('[data-queue]');
  const isMobile = () => E.mq('(max-width: 760px)');
  const isOverlay = () => E.mq('(max-width: 1180px)');
  const STRIP = ['alert', 'warning', 'normal', 'offline', 'unknown'];
  const DESC = {alert: 'ต้องตรวจสอบทันที', warning: 'ติดตามอย่างใกล้ชิด', normal: 'อยู่ในเกณฑ์มาตรฐาน', offline: 'ขาดการส่งข้อมูล', unknown: 'API ไม่ระบุสถานะ'};
  const ABN = new Set(['alert', 'warning']);
  let activeTab = 'params';
  const openSec = {alert: true, warning: true, offline: false, normal: false, unknown: false};
  let sumCache = new WeakMap();
  const summary = s => { let v = sumCache.get(s); if (!v) { v = E.stationSummary(s); sumCache.set(s, v); } return v; };

  const api = E.createMap({
    mapEl: document.getElementById('map'), url: app.dataset.url, tiles: app.dataset.tiles, refreshSeconds: app.dataset.refresh,
    markerSize: 22,
    markerIcon: (s, f) => ({size: [24, 24], className: '', html: '<span class="mc s-' + st(s.status) + (f.active ? ' is-active' : '') + (f.dim && !f.active ? ' is-dim' : '') + '">' + SVG.glyph[st(s.status)] + '</span>'}),
    clusterIcon: (c, n, worst) => {
      const abn = c.alert + c.warning;
      const size = n < 10 ? 32 : n < 30 ? 38 : n < 80 ? 44 : 50;
      const dim = api && api.state.dim && !abn;
      return L.divIcon({className: 'emcc-marker', iconSize: [size, size],
        html: '<span class="cc-cl' + (abn ? ' s-' + worst : '') + (dim ? ' is-dim' : '') + '">' + n + (abn ? '<em>' + SVG.glyph[worst] + c[worst] + '</em>' : '') + '</span>'});
    },
    safeArea: () => {
      const open = app.classList.contains('has-insp');
      if (isMobile()) return {l: 0, r: 0, t: 44, b: 0};
      return {l: 0, r: open && isOverlay() ? 440 : 0, t: 48, b: 60};
    },
    onData: a => { sumCache = new WeakMap(); E.fillSelect(filters.city, a.state.stations.map(s => s.city), 'ทุกพื้นที่'); E.fillSelect(filters.type, a.state.stations.map(s => s.type), 'ทุกระบบตรวจวัด'); },
    onRender: render,
    onStatus: renderStatus,
    onSelect: renderInspector,
  });

  function renderStatus(a, manual) {
    const fr = E.freshness(a);
    const f = $('[data-fresh]'); f.dataset.key = fr.key; f.textContent = fr.label; f.title = fr.label;
    $('[data-gen]').textContent = E.fmtDate(a.state.generatedAt);
    $('[data-refresh-btn]').classList.toggle('is-busy', a.state.loading);
    if (a.state.error) showNote(a.state.error, true);
    else if (manual === true) showNote('อัปเดตข้อมูลแล้ว', false, 2200);
  }
  let noteTimer = 0;
  function showNote(text, warn, ms) { note.textContent = text; note.classList.toggle('is-warn', !!warn); note.hidden = false; clearTimeout(noteTimer); if (ms) noteTimer = setTimeout(() => { note.hidden = true; }, ms); }
  $('[data-refresh-btn]').addEventListener('click', () => api.refresh(true));
  $('[data-fullscreen]').addEventListener('click', () => api.fullscreen(app));

  // ---------- ตัวกรอง ----------
  const filters = {q: $('[data-filter="q"]'), city: $('[data-filter="city"]'), type: $('[data-filter="type"]')};
  filters.q.addEventListener('input', () => api.setFilter('q', filters.q.value));
  filters.city.addEventListener('change', () => api.setFilter('city', filters.city.value));
  filters.type.addEventListener('change', () => api.setFilter('type', filters.type.value));
  $('[data-reset]').addEventListener('click', () => { api.resetFilters(); filters.q.value = ''; filters.city.value = ''; filters.type.value = ''; });
  $('[data-focus]').addEventListener('change', e => api.setDim(e.target.checked ? s => !ABN.has(st(s.status)) : null));

  // ---------- แถบสถานะ + คิว ----------
  function render(a) {
    const base = a.base(), c = a.counts(base), f = a.state.filter;
    $('[data-strip]').replaceChildren(...STRIP.map(k => {
      const b = el('button', 'seg s-' + k + (c[k] ? '' : ' is-zero')); b.type = 'button';
      b.setAttribute('aria-pressed', String(f.status.size === 1 && f.status.has(k)));
      const l = el('span', 'seg-l'); l.append(glyph(k), STATUS[k].label);
      b.append(el('span', 'seg-n', String(c[k])), l, el('span', 'seg-d', DESC[k]));
      b.setAttribute('aria-label', STATUS[k].label + ' ' + c[k] + ' สถานี — ' + DESC[k]);
      // คลิก = ดูเฉพาะสถานะนี้, คลิกซ้ำ = กลับเป็นทั้งหมด
      b.addEventListener('click', () => { a.setFilter('status', f.status.size === 1 && f.status.has(k) ? null : k); if (!openSec[k]) { openSec[k] = true; render(a); } });
      return b;
    }));
    const n = a.activeFilterCount();
    $('[data-active]').hidden = !n;
    $('[data-active-text]').textContent = 'ใช้ตัวกรอง ' + n + ' รายการ · แสดง ' + a.visible().length + ' สถานี';
    const abn = c.alert + c.warning;
    $('[data-q-count]').textContent = abn; $('[data-q-count2]').textContent = abn;

    const vis = a.visible();
    const frag = document.createDocumentFragment();
    STRIP.forEach(k => {
      const items = vis.filter(s => st(s.status) === k);
      if (!items.length) return;
      if (k === 'offline') items.sort((x, y) => (new Date(x.datetime).getTime() || 0) - (new Date(y.datetime).getTime() || 0));
      else items.sort((x, y) => ((summary(y).top || {}).pct || 0) - ((summary(x).top || {}).pct || 0) || x.name.localeCompare(y.name, 'th'));
      const d = el('details', 'qsec s-' + k); d.open = openSec[k];
      d.addEventListener('toggle', () => { openSec[k] = d.open; });
      const sm = el('summary'); sm.append(glyph(k), STATUS[k].label, el('span', 'cnt', String(items.length)));
      if (k === 'offline') sm.append(el('small', null, 'เรียงจากขาดข้อมูลนานสุด'));
      sm.append(icon('chevD'));
      const ul = el('ul', 'qlist');
      items.forEach(s => ul.append(queueItem(s, k)));
      d.append(sm, ul); frag.append(d);
    });
    queue.replaceChildren(frag);
    if (!vis.length && a.state.stations.length) queue.append(el('p', 'empty', 'ไม่พบสถานีที่ตรงกับตัวกรอง ลองล้างตัวกรอง'));
    if (!a.state.error && note.classList.contains('is-warn')) note.hidden = true;
  }
  function queueItem(s, k) {
    const li = el('li');
    const b = el('button', 'qitem s-' + k); b.type = 'button'; b.dataset.id = s.id;
    if (s.id === api.state.activeId) b.setAttribute('aria-current', 'true');
    const top = el('span', 'qi-top'); top.append(el('b', null, s.name || 'ไม่ระบุชื่อ'), el('span', null, k === 'offline' ? E.timeAgo(s.datetime) : E.fmtTime(s.datetime)));
    b.append(top, el('span', 'qi-sub', [E.clean(s.owner), s.type, E.clean(s.city)].filter(Boolean).join(' · ')));
    if (ABN.has(k)) {
      const ps = summary(s).params.filter(p => ABN.has(p.status)).sort((x, y) => RANK[y.status] - RANK[x.status] || (y.pct ?? -1) - (x.pct ?? -1));
      const box = el('span', 'qi-ps');
      ps.slice(0, 3).forEach(p => {
        const r = el('span', 'qp s-' + p.status); const n = el('span', 'qp-n', p.display); n.title = p.name;
        const v = el('span', 'qp-v', p.valueText); if (p.hasLimit) v.append(el('small', null, ' / ' + p.limitText + (p.pct !== null ? ' (' + p.pctText + ')' : '')));
        r.append(glyph(p.status), n, v); box.append(r);
      });
      if (ps.length > 3) box.append(el('span', 'qi-more', 'และอีก ' + (ps.length - 3) + ' รายการ'));
      b.append(box);
    }
    li.append(b);
    return li;
  }
  queue.addEventListener('click', e => { const b = e.target.closest('.qitem'); if (b) api.select(b.dataset.id, {from: 'list'}); });

  // ย่อ/แสดงคิว (เดสก์ท็อป) และสลับมุมมอง (มือถือ)
  const setQueue = open => { app.classList.toggle('q-closed', !open); $('[data-expand]').hidden = open; };
  $('[data-collapse]').addEventListener('click', () => setQueue(false));
  $('[data-expand]').addEventListener('click', () => setQueue(true));
  const setView = v => { app.classList.toggle('view-list', v === 'list'); app.classList.toggle('view-map', v === 'map'); app.querySelectorAll('[data-view]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.view === v))); };
  app.querySelectorAll('[data-view]').forEach(b => b.addEventListener('click', () => setView(b.dataset.view)));
  $('[data-fit]').addEventListener('click', () => api.fitAll(14));
  $('[data-home]').addEventListener('click', () => api.home());

  // ---------- คำอธิบายสัญลักษณ์ ----------
  const lg = $('[data-legend]');
  STRIP.forEach(k => { const s = el('span'); const mk = el('span', 'mk'); const m = el('span', 'mc s-' + k); m.innerHTML = SVG.glyph[k]; mk.append(m); s.append(mk, STATUS[k].label); lg.append(s); });
  const cl = el('span'); const mk = el('span', 'mk'); mk.innerHTML = '<span class="cc-cl" style="position:relative;inset:auto;width:22px;height:22px;font-size:10.5px">9</span>'; cl.append(mk, 'กลุ่มสถานี'); lg.append(cl);

  // ---------- รายละเอียดสถานี ----------
  function renderInspector(s, a, opt) {
    queue.querySelectorAll('.qitem[aria-current]').forEach(x => x.removeAttribute('aria-current'));
    if (!s) { app.classList.remove('has-insp'); E.autoHideSide(app, 'q-closed', false); $('[data-expand]').hidden = !app.classList.contains('q-closed'); return; }
    E.autoHideSide(app, 'q-closed', true); $('[data-expand]').hidden = !app.classList.contains('q-closed');
    const qi = queue.querySelector('.qitem[data-id="' + CSS.escape(s.id) + '"]');
    if (qi) { qi.setAttribute('aria-current', 'true'); if (opt.from === 'map') qi.scrollIntoView({block: 'nearest'}); }
    if (isMobile() && opt.from === 'list') setView('map');
    const status = st(s.status), sm = summary(s);
    const keepScroll = opt.from === 'refresh' ? (insp.querySelector('.ib') || {}).scrollTop || 0 : 0;
    if (opt.from !== 'refresh' && insp.dataset.id !== s.id) activeTab = 'params';
    insp.dataset.id = s.id;
    const wrap = el('div', 'insp-in');

    // แถบสถานะด้านบน: บอกสถานะ + จำนวนค่าที่ผิดปกติ
    const band = el('div', 'band s-' + status);
    const bt = el('div', 'band-t');
    const abn = sm.count.alert + sm.count.warning;
    bt.append(el('b', null, STATUS[status].label + (abn ? ' · ผิดปกติ ' + abn + ' จาก ' + s.parameters.length + ' รายการ' : '')));
    const ago = E.timeAgo(s.datetime);
    bt.append(el('span', null, 'ข้อมูล ' + E.fmtDate(s.datetime) + (ago ? ' (' + ago + ')' : '')));
    const close = el('button', 'btn btn-icon btn-ghost'); close.type = 'button'; close.setAttribute('aria-label', 'ปิดรายละเอียดสถานี'); close.append(icon('close')); close.addEventListener('click', () => a.clear());
    band.append(glyph(status), bt, close);

    const h = el('header', 'ih');
    const title = el('h2', null, s.name || 'ไม่ระบุชื่อสถานี'); title.id = 'insp-title';
    const meta = el('p', 'ih-meta');
    const m = (label, v) => { if (!v) return; const x = el('span'); x.append(label + ' ', el('b', null, v)); meta.append(x); };
    m('ผู้ประกอบการ', E.clean(s.owner)); m('ระบบ', s.type); m('จังหวัด', E.clean(s.city)); m('พื้นที่', E.clean(s.location));
    h.append(title, meta);

    const T = E.tabs([['params', 'ค่าตรวจวัด', s.parameters.length], ['info', 'ข้อมูลสถานี']], activeTab, k => { activeTab = k; });
    const focus = sm.params.filter(p => ABN.has(p.status)).sort((x, y) => RANK[y.status] - RANK[x.status] || (y.pct ?? -1) - (x.pct ?? -1));
    if (focus.length) {
      T.panes.params.append(el('h3', 'ptitle', 'ค่าที่ต้องติดตาม'));
      const ul = el('ul', 'focus-list');
      focus.forEach(p => {
        const li = el('li', 'frow s-' + p.status);
        const fh = el('div', 'frow-h'); const n = el('span', 'frow-n', p.display); n.title = p.name; fh.append(n, badge(p.status));
        const fv = el('div', 'frow-v'); fv.append(el('strong', null, p.valueText + (p.unit && p.hasValue ? ' ' + p.unit : '')));
        fv.append(el('span', null, p.hasLimit ? 'เกณฑ์ ' + p.limitText + (p.pct !== null ? ' · ' + p.pctText + ' ของเกณฑ์' : '') : 'ไม่มีเกณฑ์กำหนด'));
        li.append(fh, fv); if (p.pct !== null) li.append(E.thresholdBar(p));
        ul.append(li);
      });
      T.panes.params.append(ul);
    }
    if (s.parameters.length) {
      T.panes.params.append(el('h3', 'ptitle', 'ค่าตรวจวัดทั้งหมด'));
      const tb = el('table', 'ptable');
      const thead = el('thead'); const hr = el('tr');
      ['พารามิเตอร์', 'ค่าล่าสุด', 'เกณฑ์', '% เกณฑ์', ''].forEach((t, i) => { const th = el('th', null, t); th.scope = 'col'; if (i === 4) th.append(el('span', 'sr', 'สถานะ')); hr.append(th); });
      thead.append(hr); tb.append(thead);
      const tbody = el('tbody');
      sm.params.forEach(p => {
        const tr = el('tr', 's-' + p.status);
        const n = el('td', null, p.display); n.title = p.name;
        const v = el('td', p.hasValue ? null : 'is-none', p.valueText + (p.unit && p.hasValue ? ' ' + p.unit : ''));
        const l = el('td', p.hasLimit ? null : 'is-none', p.hasLimit ? p.limitText : '–');
        const pc = el('td', p.pct === null ? 'is-none' : null, p.pct === null ? '–' : p.pctText);
        const g = el('td'); const gl = glyph(p.status); gl.title = STATUS[p.status].label; gl.setAttribute('role', 'img'); gl.setAttribute('aria-label', STATUS[p.status].label); g.append(gl);
        tr.append(n, v, l, pc, g); tbody.append(tr);
      });
      tb.append(tbody);
      T.panes.params.append(tb, el('p', 'tnote', '“–” ในช่องเกณฑ์ = API ไม่ได้ระบุเกณฑ์สำหรับค่านี้ · หน่วยแสดงเฉพาะที่ API ส่งมา'));
    } else T.panes.params.append(el('p', 'empty', 'สถานีนี้ไม่มีรายการค่าตรวจวัด'));
    T.panes.info.append(E.infoList(s), el('p', 'info-note s-' + status, STATUS[status].desc));
    const link = E.mapsLink(s); if (link) T.panes.info.append(link);
    const body = el('div', 'ib'); body.append(h, T.bar, T.panes.params, T.panes.info);
    wrap.append(band, body);
    insp.replaceChildren(wrap);
    insp.setAttribute('aria-labelledby', 'insp-title');
    body.scrollTop = keepScroll;
    app.classList.add('has-insp');
    if (opt.focus) close.focus();
  }
  E.stopMapEvents(insp, $('[data-side]'), $('.map-tools'), lg, note, $('[data-expand]'));
})();
