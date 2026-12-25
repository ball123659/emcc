/* Concept A — Modern Environmental GIS (ต้นแบบ) */
(() => {
  'use strict';
  const E = window.EMCC;
  const app = document.querySelector('[data-app]');
  if (!app || !E || !window.L) return;
  const {STATUS, ORDER, st, el, SVG, glyph, icon, badge} = E;
  const $ = s => app.querySelector(s);
  app.querySelectorAll('[data-i]').forEach(n => { n.innerHTML = SVG[n.dataset.i]; });

  const side = $('[data-side]'), insp = $('[data-insp]'), scrim = $('[data-scrim]'), note = $('[data-note]');
  const isMobile = () => E.mq('(max-width: 760px)');
  const isOverlay = () => E.mq('(max-width: 1180px)');
  let activeTab = 'params';

  // ---------- แผนที่ ----------
  const api = E.createMap({
    mapEl: document.getElementById('map'), url: app.dataset.url, tiles: app.dataset.tiles, refreshSeconds: app.dataset.refresh,
    markerSize: 22, scale: true,
    markerIcon: (s, f) => ({size: [22, 22], className: '', html: '<span class="ma s-' + st(s.status) + (f.active ? ' is-active' : '') + '">' + SVG.glyph[st(s.status)] + '</span>'}),
    clusterIcon: (c, n, worst) => {
      const abn = c.alert + c.warning;
      const size = n < 10 ? 32 : n < 30 ? 38 : n < 80 ? 44 : 50;
      const top = abn ? c[worst] : 0; // ป้ายนับเฉพาะสถานะที่รุนแรงที่สุด (สัดส่วนทั้งหมดดูได้จาก tooltip)
      const label = 'สถานี ' + n + ' แห่ง' + (abn ? ' ' + E.STATUS[worst].label + ' ' + top + ' แห่ง' : '');
      return L.divIcon({className: 'emcc-marker', iconSize: [size, size],
        html: '<span class="ca-cl' + (abn ? ' s-' + worst : '') + '" aria-label="' + label + '">' + n + (abn ? '<em>' + top + '</em>' : '') + '</span>'});
    },
    safeArea: () => {
      const open = app.classList.contains('has-insp');
      if (isMobile()) return {l: 0, r: 0, t: 48, b: open ? insp.offsetHeight : 0};
      if (isOverlay()) return {l: 0, r: open ? 420 : 0, t: 0, b: 0};
      return {l: 0, r: 0, t: 0, b: 40};
    },
    onData: renderFilters,
    onRender: renderSide,
    onStatus: renderStatus,
    onSelect: renderInspector,
  });

  // ---------- หัว: ความสดข้อมูล / รีเฟรช / เต็มจอ ----------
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

  // ---------- แผงซ้าย ----------
  const filters = {q: $('[data-filter="q"]'), city: $('[data-filter="city"]'), type: $('[data-filter="type"]')};
  filters.q.addEventListener('input', () => api.setFilter('q', filters.q.value));
  filters.city.addEventListener('change', () => api.setFilter('city', filters.city.value));
  filters.type.addEventListener('change', () => api.setFilter('type', filters.type.value));
  function renderFilters(a) {
    E.fillSelect(filters.city, a.state.stations.map(s => s.city), 'ทุกพื้นที่');
    E.fillSelect(filters.type, a.state.stations.map(s => s.type), 'ทุกระบบ');
  }
  $('[data-all]').addEventListener('click', () => api.setFilter('status', null));
  $('[data-reset]').addEventListener('click', () => { api.resetFilters(); syncInputs(); });
  function syncInputs() { const f = api.state.filter; filters.q.value = f.q; filters.city.value = f.city; filters.type.value = f.type; }

  function statusButton(cls, k, count, total, inner) {
    const b = el('button', cls + ' s-' + k + (count ? '' : ' is-zero'));
    b.type = 'button'; b.dataset.status = k;
    b.setAttribute('aria-pressed', String(api.state.filter.status.has(k)));
    b.setAttribute('aria-label', STATUS[k].label + ' ' + count + ' สถานี');
    inner(b, count, total);
    b.addEventListener('click', () => api.toggleStatus(k));
    return b;
  }
  function renderSide(a) {
    const base = a.base(), c = a.counts(base), total = base.length, f = a.state.filter;
    $('[data-total]').textContent = total;
    $('[data-all]').setAttribute('aria-pressed', String(!f.status.size));
    const dist = $('[data-dist]'); dist.replaceChildren();
    ORDER.forEach(k => { if (c[k]) { const i = el('i', 's-' + k); i.style.flex = c[k]; dist.append(i); } });

    $('[data-status-list]').replaceChildren(...ORDER.map(k => statusButton('srow', k, c[k], total, (b, n) => {
      b.append(glyph(k), el('span', null, STATUS[k].label), el('b', null, String(n)), el('small', null, total ? Math.round(n / total * 100) + '%' : ''));
    })));
    $('[data-rail-list]').replaceChildren(...ORDER.map(k => statusButton('rail-s', k, c[k], total, (b, n) => { b.title = STATUS[k].label; b.append(glyph(k), el('span', null, String(n))); })));

    // มือถือ: ชิปสถานะบนแผนที่
    const all = el('button', 'mchip all'); all.type = 'button'; all.setAttribute('aria-pressed', String(!f.status.size));
    all.append('ทั้งหมด ', el('b', null, String(total))); all.addEventListener('click', () => api.setFilter('status', null));
    $('[data-m-chips]').replaceChildren(all, ...ORDER.filter(k => c[k] || k !== 'unknown').map(k => statusButton('mchip', k, c[k], total, (b, n) => { b.append(glyph(k), STATUS[k].label + ' ', el('b', null, String(n))); })));

    // ตัวกรองที่ใช้อยู่
    const chips = [];
    const chip = (label, clear) => { const x = el('span', 'chip'); x.append(el('span', null, label)); const b = el('button'); b.type = 'button'; b.setAttribute('aria-label', 'เอาตัวกรอง ' + label + ' ออก'); b.append(icon('close')); b.addEventListener('click', () => { clear(); syncInputs(); }); x.append(b); chips.push(x); };
    if (f.q.trim()) chip('ค้นหา: ' + f.q.trim(), () => api.setFilter('q', ''));
    if (f.city) chip('พื้นที่: ' + f.city, () => api.setFilter('city', ''));
    if (f.type) chip('ระบบ: ' + f.type, () => api.setFilter('type', ''));
    f.status.forEach(k => chip('สถานะ: ' + STATUS[k].label, () => api.toggleStatus(k)));
    $('[data-chips]').replaceChildren(...chips);
    $('[data-active]').hidden = !chips.length;
    const btn = $('[data-open-side]'); btn.classList.toggle('has-dot', chips.length > 0);

    const vis = a.visible(), missing = vis.filter(s => s.lat === null || s.lng === null).length;
    if (a.state.error) return;
    if (a.state.stations.length && !vis.length) showNote('ไม่พบสถานีที่ตรงกับตัวกรอง — ลองล้างตัวกรอง', true);
    else if (missing) showNote('มี ' + missing + ' สถานีที่ไม่มีพิกัด จึงไม่แสดงบนแผนที่', false, 4000);
    else if (note.classList.contains('is-warn')) note.hidden = true;
  }

  // พับ/ขยายแผงซ้าย (เดสก์ท็อป) และลิ้นชัก (มือถือ)
  const setSide = open => {
    if (isMobile()) { app.classList.toggle('side-open', open); scrim.hidden = !open; $('[data-open-side]').setAttribute('aria-expanded', String(open)); if (open) filters.q.focus({preventScroll: true}); }
    else side.classList.toggle('is-collapsed', !open);
  };
  $('[data-collapse]').addEventListener('click', () => setSide(false));
  $('[data-expand]').addEventListener('click', () => setSide(true));
  $('[data-expand-search]').addEventListener('click', () => { setSide(true); setTimeout(() => filters.q.focus(), 220); });
  $('[data-open-side]').addEventListener('click', () => setSide(!app.classList.contains('side-open')));
  scrim.addEventListener('click', () => setSide(false));
  if (E.mq('(min-width: 761px) and (max-width: 1180px)')) side.classList.add('is-collapsed');

  $('[data-fit]').addEventListener('click', () => api.fitAll(14));
  $('[data-home]').addEventListener('click', () => api.home());

  // ---------- คำอธิบายสถานะ ----------
  const legend = $('[data-legend]');
  ORDER.forEach(k => { const s = el('span'); s.append(glyph(k), STATUS[k].label); legend.append(s); });
  const cl = el('span'); const cli = el('span', 'legend-cl', '12'); cl.append(cli, 'กลุ่มสถานี');
  legend.append(el('span', 'legend-sep'), cl);

  // ---------- แผงรายละเอียดสถานี ----------
  function paramRow(raw) {
    const p = E.param(raw);
    const li = el('li', 'prow s-' + p.status);
    const name = el('span', 'pname', p.display); name.title = p.name;
    const val = el('span', 'pval' + (p.hasValue ? '' : ' is-none'));
    val.append(el('strong', null, p.valueText)); if (p.unit && p.hasValue) val.append(el('small', null, p.unit));
    const meta = el('span', 'pmeta'); meta.append(glyph(p.status), STATUS[p.status].label);
    const lim = el('span', 'plim' + (p.hasLimit ? '' : ' is-none'), p.hasLimit ? 'เกณฑ์ ' + p.limitText + (p.unit ? ' ' + p.unit : '') + (p.pct !== null ? ' · ' + p.pctText : '') : 'ไม่มีเกณฑ์กำหนด');
    li.append(name, val, meta, lim);
    if (p.pct !== null) li.append(E.thresholdBar(p));
    return li;
  }
  function renderInspector(s, a, opt) {
    if (!s) { app.classList.remove('has-insp'); insp.classList.remove('is-full'); return; }
    const status = st(s.status);
    const keepScroll = opt.from === 'refresh' ? (insp.querySelector('.ib') || {}).scrollTop || 0 : 0;
    if (opt.from !== 'refresh' && insp.dataset.id !== s.id) activeTab = 'params';
    insp.dataset.id = s.id;
    const wrap = el('div', 'insp-in');

    const handle = el('button', 'sheet-handle'); handle.type = 'button'; handle.setAttribute('aria-label', 'ขยาย/ย่อแผงรายละเอียด');
    handle.addEventListener('click', () => insp.classList.toggle('is-full'));
    const h = el('header', 'ih');
    const top = el('div', 'ih-top');
    const kicker = el('span', 'ih-kicker');
    kicker.append(el('b', null, s.type || 'ไม่ระบุระบบ'), [E.clean(s.city), E.clean(s.location)].filter(Boolean).join(' · ') || 'ไม่ระบุพื้นที่');
    const close = el('button', 'btn btn-icon btn-ghost'); close.type = 'button'; close.setAttribute('aria-label', 'ปิดรายละเอียดสถานี'); close.append(icon('close'));
    close.addEventListener('click', () => a.clear());
    top.append(kicker, close);
    const title = el('h2', null, s.name || 'ไม่ระบุชื่อสถานี'); title.id = 'insp-title';
    h.append(top, title);
    if (E.clean(s.owner)) h.append(el('p', 'ih-owner', E.clean(s.owner)));
    const sr = el('div', 'ih-status'); const t = el('span', 'ih-time');
    const ago = E.timeAgo(s.datetime);
    t.append('ข้อมูล ', el('b', null, E.fmtDate(s.datetime)), ago ? ' · ' + ago : '');
    sr.append(badge(status), t); h.append(sr);

    const sum = E.stationSummary(s);
    const sumEl = el('div', 'ih-sum');
    const part = (label, n, cls) => { const x = el('span', cls); x.append(label + ' ', el('b', null, String(n))); sumEl.append(x); };
    part('ค่าตรวจวัด', s.parameters.length);
    if (sum.count.alert) part('เกินเกณฑ์', sum.count.alert, 's-alert');
    if (sum.count.warning) part('เฝ้าระวัง', sum.count.warning, 's-warning');
    const noLimit = sum.params.filter(p => !p.hasLimit).length; if (noLimit) part('ไม่มีเกณฑ์', noLimit);

    const T = E.tabs([['params', 'ค่าตรวจวัด', s.parameters.length], ['info', 'ข้อมูลสถานี']], activeTab, k => { activeTab = k; });
    if (s.parameters.length) { const ul = el('ul', 'plist'); s.parameters.forEach(p => ul.append(paramRow(p))); T.panes.params.append(ul); }
    else T.panes.params.append(el('p', 'empty', 'สถานีนี้ไม่มีรายการค่าตรวจวัด'));
    T.panes.info.append(E.infoList(s), el('p', 'info-note s-' + status, STATUS[status].desc));
    const link = E.mapsLink(s); if (link) T.panes.info.append(link);
    const body = el('div', 'ib'); body.append(T.panes.params, T.panes.info);
    wrap.append(handle, h, sumEl, T.bar, body);
    insp.replaceChildren(wrap);
    insp.setAttribute('aria-labelledby', 'insp-title');
    body.scrollTop = keepScroll;
    app.classList.add('has-insp');
    if (isMobile()) setSide(false);
    if (opt.focus) close.focus();
  }
  E.stopMapEvents(insp, side, $('.map-tools'), $('[data-legend]'), $('[data-m-chips]'), note);
})();
