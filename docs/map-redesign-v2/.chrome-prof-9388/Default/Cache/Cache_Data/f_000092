/* Concept B — Environmental Intelligence Platform (ต้นแบบ) + อัปเดตข้อมูลสดแบบมี animation */
(() => {
  'use strict';
  const E = window.EMCC;
  const app = document.querySelector('[data-app]');
  if (!app || !E || !window.L) return;
  const {STATUS, ORDER, RANK, st, el, SVG, glyph, icon, badge} = E;
  const $ = s => app.querySelector(s);
  app.querySelectorAll('[data-i]').forEach(n => { n.innerHTML = SVG[n.dataset.i]; });
  const side = $('[data-side]'), insp = $('[data-insp]'), note = $('[data-note]'), list = $('[data-list]');
  const isMobile = () => E.mq('(max-width: 760px)');
  const isOverlay = () => E.mq('(max-width: 1180px)');
  let activeTab = 'params', pFilter = 'all', pSort = 'sev';
  const PIN = '<svg class="pin" viewBox="0 0 26 32" aria-hidden="true"><path d="M13 1.2C6.5 1.2 1.6 6 1.6 12.3c0 7.4 9.3 16.2 10.6 18.2.4.6 1.2.6 1.6 0 1.3-2 10.6-10.8 10.6-18.2C24.4 6 19.5 1.2 13 1.2Z"/></svg>';
  const SIM = new URLSearchParams(location.search).has('sim'); // หน้า dev: ตัวจำลองข้อมูล (ไม่ดึง API ซ้ำอัตโนมัติ)

  // สรุปต่อสถานี (คำนวณครั้งเดียวต่อชุดข้อมูล)
  let sumCache = new WeakMap();
  const summary = s => { let v = sumCache.get(s); if (!v) { v = E.stationSummary(s); sumCache.set(s, v); } return v; };

  // ---------- Live update: ตัวช่วย animation (CSS transform/opacity + Web Animations API, ไม่มีไลบรารีเพิ่ม) ----------
  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const EASE = 'cubic-bezier(.45, 0, .25, 1)';
  const onScreen = n => { const r = n.getBoundingClientRect(); return r.width > 0 && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth; };
  const numOf = t => { const n = Number(String(t).replace(/[^0-9.\-]/g, '')); return Number.isFinite(n) ? n : null; };
  // ตัวเลขหมุนแนวตั้ง: dir > 0 ค่าเพิ่ม (ค่าเก่าเลื่อนขึ้น ค่าใหม่ขึ้นจากด้านล่าง), dir < 0 ค่าลด (กลับทิศ)
  function roll(node, text, dir, animate) {
    const cur = node.dataset.v ?? node.textContent;
    node.dataset.v = text;
    if (cur === text) return;
    if (node._roll) { node._roll.forEach(x => x.cancel()); node._roll = null; }
    if (!animate || !dir || reduced() || !onScreen(node)) { node.classList.remove('rolling'); node.textContent = text; return; }
    const a = el('span', null, cur), b = el('span', null, text), y = dir > 0 ? 1 : -1;
    node.classList.add('rolling'); node.replaceChildren(a, b);
    const o = {duration: 320, easing: 'cubic-bezier(.3, 0, .2, 1)', fill: 'both'};
    const A = a.animate([{transform: 'translateY(0)', opacity: 1}, {transform: 'translateY(' + (-y * 95) + '%)', opacity: 0}], o);
    const B = b.animate([{transform: 'translateY(' + (y * 95) + '%)', opacity: 0}, {transform: 'translateY(0)', opacity: 1}], o);
    node._roll = [A, B];
    B.onfinish = () => { if (node._roll && node._roll[1] === B) { node._roll = null; node.classList.remove('rolling'); node.textContent = text; } };
  }
  const rollNum = (node, n, animate) => { const old = numOf(node.dataset.v ?? node.textContent); roll(node, String(n), old === null ? 0 : Math.sign(n - old), animate); };
  // ไฮไลต์พื้นหลังชั่วคราว ~0.9 วิ: เกินเกณฑ์ใหม่ = แดงอ่อน, กลับมาปกติ = เขียวอ่อน (ครั้งเดียว ไม่กะพริบซ้ำ)
  function flash(node, to, from) {
    if (reduced() || !onScreen(node)) return;
    // สีทึบ (ไม่โปร่งแสง) เพื่อให้แถวที่กำลังเลื่อนผ่านแถวอื่นไม่เห็นตัวอักษรซ้อนกัน
    const c = to === 'alert' ? '#fbe4e3' : to === 'normal' && (from === 'alert' || from === 'warning') ? '#e3f3e9' : to === 'warning' ? '#fcf1d6' : '#f0edf7';
    node.animate([{backgroundColor: c, offset: 0}, {backgroundColor: c, offset: .3}], {duration: 900, easing: 'ease-out'});
  }

  const api = E.createMap({
    mapEl: document.getElementById('map'), url: app.dataset.url, tiles: app.dataset.tiles, refreshSeconds: app.dataset.refresh,
    noAutoRefresh: SIM, markerSize: 26, scale: true,
    home: [[12.655, 101.095], [12.745, 101.180]], // มุมมองเริ่มต้น: นิคมอุตสาหกรรมมาบตาพุด จ.ระยอง
    markerIcon: (s, f) => ({size: [26, 32], anchor: [13, 31], className: '',
      html: '<span class="mb ' + markerClass(s, f) + '" data-t="' + E.typeIcon(s.type) + '">' + PIN + '<span class="ti">' + SVG.type[E.typeIcon(s.type)] + '</span></span>'}),
    // สถานะเปลี่ยน: แก้ class บนหมุดเดิม → สีค่อย ๆ เปลี่ยน (CSS transition) + เกินเกณฑ์ใหม่ขยายเบา ๆ 1 ครั้ง
    patchMarker: (node, s, f, prevStatus) => {
      const mb = node.querySelector('.mb');
      if (!mb || mb.dataset.t !== E.typeIcon(s.type)) return false;
      mb.className = 'mb ' + markerClass(s, f);
      const k = st(s.status);
      if (prevStatus && prevStatus !== k && k === 'alert' && !reduced()) mb.animate([{transform: 'scale(1)'}, {transform: 'scale(1.38)', offset: .4}, {transform: 'scale(1)'}], {duration: 750, easing: 'ease-in-out'});
      return true;
    },
    clusterIcon: (c, n) => {
      const w = n < 10 ? 34 : n < 100 ? 42 : 48;
      const bar = ORDER.filter(k => c[k]).map(k => '<i class="s-' + k + '" style="flex:' + c[k] + '"></i>').join('');
      return L.divIcon({className: 'emcc-marker', iconSize: [w, 30], html: '<span class="cb-cl"><b>' + n + '</b><span class="cb-bar">' + bar + '</span></span>'});
    },
    safeArea: () => {
      const open = app.classList.contains('has-insp');
      if (isMobile()) return {l: 0, r: 0, t: 40, b: open ? insp.offsetHeight : side.offsetHeight};
      if (isOverlay()) return {l: 0, r: open ? 440 : 0, t: 40, b: 0};
      return {l: 0, r: 0, t: 40, b: 0};
    },
    onData: a => { sumCache = new WeakMap(); E.fillSelect(filters.city, a.state.stations.map(s => s.city), 'ทุกพื้นที่'); E.fillSelect(filters.type, a.state.stations.map(s => s.type), 'ทุกระบบ'); },
    onRender: render,
    onStatus: renderStatus,
    onSelect: renderInspector,
  });
  function markerClass(s, f) { return 's-' + st(s.status) + (f.active ? ' is-active' : '') + (f.hover ? ' is-hover' : ''); }

  // เครดิตแผนที่: เอา 'Leaflet' ออก (ไลเซนส์ไม่บังคับ) ย่อเหลือ '© OpenStreetMap' ซึ่งต้องคงไว้ตามเงื่อนไข ODbL / นโยบาย tile ของ OSM
  const ac = api.map.attributionControl;
  ac.setPrefix(false);
  ac.removeAttribution('&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors');
  ac.addAttribution('<a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener" title="ข้อมูลแผนที่ © ผู้ร่วมพัฒนา OpenStreetMap">© OpenStreetMap</a>');

  // ---------- หัว ----------
  function renderStatus(a, manual) {
    const fr = E.freshness(a);
    const f = $('[data-fresh]'); f.dataset.key = fr.key; f.textContent = fr.label; f.title = fr.label;
    $('[data-gen]').textContent = E.fmtDate(a.state.generatedAt);
    if (a.state.error) showNote(a.state.error, true);
    else if (manual === true) showNote('อัปเดตข้อมูลแล้ว', false, 2200);
  }
  let noteTimer = 0;
  function showNote(text, warn, ms) { note.textContent = text; note.classList.toggle('is-warn', !!warn); note.hidden = false; clearTimeout(noteTimer); if (ms) noteTimer = setTimeout(() => { note.hidden = true; }, ms); }
  // ดึงข้อมูลอัตโนมัติทุก 1 ชม. (data-refresh=3600) ไม่มีปุ่มรีเฟรช; ข้อความ 'อัปเดต x นาทีที่แล้ว' คำนวณใหม่ทุกนาทีโดยไม่เรียก API
  setInterval(() => renderStatus(api), 60000);
  $('[data-fullscreen]').addEventListener('click', () => api.fullscreen(app));

  // KPI บนหัว: สร้างครั้งเดียว แล้วหมุนเฉพาะตัวเลขที่เปลี่ยน
  const KPI = [['abn', 'สถานีผิดปกติ', 'แห่ง'], ['sending', 'สถานีที่ส่งข้อมูล', ''], ['exceed', 'ค่าที่เกินเกณฑ์', 'รายการ'], ['types', 'ระบบตรวจวัด', 'ระบบ']];
  const kpiEls = {};
  $('[data-kpis]').replaceChildren(...KPI.map(([k, label, small]) => {
    const d = el('div', 'kpi'), dd = el('dd'), n = el('span', 'rn'), sm = el('small', null, small);
    dd.append(n, sm); d.append(el('dt', null, label), dd); kpiEls[k] = {d, n, sm};
    return d;
  }));
  function renderKpis(base, c, anim) {
    const abn = c.alert + c.warning;
    kpiEls.abn.d.classList.toggle('s-alert', abn > 0);
    rollNum(kpiEls.abn.n, abn, anim);
    rollNum(kpiEls.sending.n, base.length - c.offline, anim); kpiEls.sending.sm.textContent = '/ ' + base.length;
    rollNum(kpiEls.exceed.n, base.reduce((n, s) => n + summary(s).count.alert, 0), anim);
    rollNum(kpiEls.types.n, new Set(base.map(s => s.type).filter(Boolean)).size, anim);
  }

  // ---------- Explorer ----------
  const filters = {q: $('[data-filter="q"]'), city: $('[data-filter="city"]'), type: $('[data-filter="type"]')};
  filters.q.addEventListener('input', () => api.setFilter('q', filters.q.value));
  filters.q.addEventListener('focus', () => { if (isMobile()) side.classList.add('is-full'); });
  filters.city.addEventListener('change', () => api.setFilter('city', filters.city.value));
  filters.type.addEventListener('change', () => api.setFilter('type', filters.type.value));
  const sortSel = $('[data-sort]');
  sortSel.addEventListener('change', () => render(api));
  $('[data-reset]').addEventListener('click', () => { api.resetFilters(); filters.q.value = ''; filters.city.value = ''; filters.type.value = ''; });
  const more = $('[data-more]');
  more.addEventListener('click', () => { const open = more.getAttribute('aria-expanded') !== 'true'; more.setAttribute('aria-expanded', String(open)); $('[data-more-panel]').hidden = !open; });
  $('[data-sheet-toggle]').addEventListener('click', () => side.classList.toggle('is-full'));
  $('[data-collapse]').addEventListener('click', () => { const closed = app.classList.toggle('ex-closed'); $('[data-collapse]').setAttribute('aria-expanded', String(!closed)); $('[data-collapse]').setAttribute('aria-label', closed ? 'แสดงรายการสถานี' : 'ซ่อนรายการสถานี'); });

  // แถบสัดส่วน + ช่องสถานะ: สร้างครั้งเดียว (ความกว้างแต่ละช่วงเปลี่ยนด้วย transition)
  const total = $('[data-total]'); total.classList.add('rn');
  const segs = {}, cells = {};
  $('[data-dist]').replaceChildren(...ORDER.map(k => (segs[k] = el('i', 's-' + k + ' is-zero'))));
  $('[data-dist-grid]').replaceChildren(...ORDER.map(k => {
    const b = el('button', 'dcell s-' + k); b.type = 'button'; b.title = STATUS[k].label;
    const n = el('span', 'rn', '0'); const bb = el('b'); bb.append(n);
    b.append(bb, el('span', null, STATUS[k].label));
    b.addEventListener('click', () => api.toggleStatus(k));
    cells[k] = {b, n};
    return b;
  }));

  function metricParts(s) {
    const sm = summary(s), k = st(s.status);
    if (k === 'alert' || k === 'warning') {
      const w = sm.params.filter(p => p.status === k).sort((a, b) => (b.pct || 0) - (a.pct || 0))[0];
      return w ? {label: w.display, pct: w.pct, text: w.pct !== null ? w.pctText : ''} : {label: STATUS[k].label, pct: null, text: ''};
    }
    if (k === 'normal') return sm.top ? {label: 'สูงสุด', pct: sm.top.pct, text: sm.top.pctText} : {label: 'ไม่มีเกณฑ์', pct: null, text: ''};
    return {label: STATUS[k].label, pct: null, text: ''};
  }
  const sorters = {
    sev: (a, b) => RANK[st(b.status)] - RANK[st(a.status)] || ((summary(b).top || {}).pct || 0) - ((summary(a).top || {}).pct || 0) || a.name.localeCompare(b.name, 'th'),
    pct: (a, b) => ((summary(b).top || {}).pct ?? -1) - ((summary(a).top || {}).pct ?? -1),
    name: (a, b) => a.name.localeCompare(b.name, 'th'),
    age: (a, b) => (new Date(a.datetime).getTime() || 0) - (new Date(b.datetime).getTime() || 0),
  };

  // ---- รายการสถานีแบบผูก DOM กับรหัสสถานี (ไม่สร้างรายการใหม่ทั้งหมดทุกครั้ง) ----
  const rows = new Map(), heads = new Map();
  let emptyEl = null;
  const setText = (n, t) => { if (n.textContent !== t) n.textContent = t; };
  function makeRow(s) {
    const li = el('li', 'sitem'); li.setAttribute('role', 'option'); li.tabIndex = 0; li.dataset.id = s.id; li._key = 'r:' + s.id;
    const ic = el('span', 'sitem-ic'), gs = el('span', 'gslot'); ic.append(icon('type.' + E.typeIcon(s.type)), gs);
    const t = el('span', 'sitem-t'), nm = el('b'), sub = el('span'); t.append(nm, sub);
    const m = el('span', 'sitem-m'), mb = el('b'), mn = el('span', 'mn'), rn = el('span', 'rn'), age = el('span', 'age');
    mb.append(mn, rn); m.append(mb, age);
    li.append(ic, t, m);
    li._r = {ic, gs, nm, sub, mn, rn, age};
    return li;
  }
  function updateRow(li, s, anim) {
    const r = li._r, k = st(s.status), prevK = li._k;
    if (prevK !== k) {
      li.className = 'sitem s-' + k; r.gs.replaceChildren(glyph(k)); r.ic.title = STATUS[k].label;
      if (anim && prevK) { li._moved = true; li._flash = [k, prevK]; }
      li._k = k;
    }
    setText(r.nm, s.name || 'ไม่ระบุชื่อ');
    setText(r.sub, [E.clean(s.owner), s.type].filter(Boolean).join(' · '));
    const mp = metricParts(s);
    if (li._label !== mp.label) { li._label = mp.label; r.mn.textContent = mp.label; roll(r.rn, mp.text, 0, false); }
    else roll(r.rn, mp.text, li._pct != null && mp.pct != null ? Math.sign(mp.pct - li._pct) : 0, anim);
    li._pct = mp.pct;
    setText(r.age, E.timeAgo(s.datetime) || '–');
    li.setAttribute('aria-selected', String(s.id === api.state.activeId));
  }
  function makeHead(k) { const li = el('li', 'sgroup'); li._key = 'h:' + k; const n = el('span', 'rn'); li.append(el('span', null, STATUS[k].label + ' · '), n); li._n = n; return li; }
  const forget = n => { if (n._key && n._key[0] === 'r') rows.delete(n._key.slice(2)); else if (n._key && n._key[0] === 'h') heads.delete(n._key.slice(2)); };

  // FLIP: วัดตำแหน่งเดิม → จัดลำดับ DOM ใหม่ → วัดตำแหน่งใหม่ → เลื่อนจากที่เดิมไปที่ใหม่ (transform เท่านั้น)
  // แถวที่อยู่นอกจอทั้งก่อนและหลังจะย้ายทันทีโดยไม่มี animation; scrollTop ของรายการไม่เปลี่ยน
  function reconcile(desired, anim) {
    const box = list.getBoundingClientRect();
    const vis = r => r && r.bottom > box.top && r.top < box.bottom;
    const kids = [...list.children].filter(n => !n.classList.contains('ghost'));
    const first = new Map();
    if (anim) kids.forEach(n => first.set(n, n.getBoundingClientRect()));
    kids.forEach(n => n.getAnimations().forEach(x => { if (x.id === 'flip' || x.id === 'enter') x.cancel(); }));
    const want = new Set(desired), active = document.activeElement;
    const leaving = kids.filter(n => !want.has(n));
    const ghosts = anim ? leaving.filter(n => vis(first.get(n))).map(n => [n, n.offsetTop]) : [];
    leaving.forEach(n => { forget(n); n.remove(); });
    let prev = null;
    desired.forEach(n => { const at = prev ? prev.nextSibling : list.firstChild; if (at !== n) list.insertBefore(n, at); prev = n; });
    ghosts.forEach(([n, top]) => {   // ส่วนที่หายไป (เช่นหัวกลุ่มที่ไม่มีสถานีแล้ว) ค่อย ๆ จางออกที่ตำแหน่งเดิม
      n.classList.add('ghost'); n.style.top = top + 'px'; list.append(n);
      n.animate([{opacity: 1}, {opacity: 0}], {duration: 280, easing: 'ease-out', fill: 'forwards'}).onfinish = () => n.remove();
    });
    if (active && list.contains(active) && document.activeElement !== active) active.focus({preventScroll: true});
    if (anim) desired.forEach(n => {
      const last = n.getBoundingClientRect(), f = first.get(n);
      if (n._flash) { flash(n, n._flash[0], n._flash[1]); n._flash = null; }
      if (!f) { if (vis(last)) n.animate([{opacity: 0, transform: 'translateY(-4px)'}, {opacity: 1, transform: 'none'}], {duration: 320, easing: 'ease-out', id: 'enter'}); return; }
      const dy = f.top - last.top;
      if (Math.abs(dy) < 1 || (!vis(f) && !vis(last))) return;
      if (n._moved) n.classList.add('is-moving');
      const x = n.animate([{transform: 'translateY(' + dy + 'px)'}, {transform: 'translateY(0)'}], {duration: 540, easing: EASE, id: 'flip'});
      x.onfinish = x.oncancel = () => n.classList.remove('is-moving');
    });
    desired.forEach(n => { n._moved = false; n._flash = null; });
  }

  let ready = false;
  function render(a) {
    const anim = !!a.diff && !reduced();   // animate เฉพาะตอนได้ข้อมูลชุดใหม่ที่ต่างจากเดิม (ไม่ใช่ตอนกรอง/ค้นหา/เรียง)
    const base = a.base(), c = a.counts(base), f = a.state.filter;
    rollNum(total, base.length, anim);
    renderKpis(base, c, anim);
    ORDER.forEach(k => {
      segs[k].style.flexGrow = c[k]; segs[k].classList.toggle('is-zero', !c[k]);
      const cell = cells[k];
      cell.b.classList.toggle('is-zero', !c[k]);
      cell.b.setAttribute('aria-pressed', String(f.status.has(k))); cell.b.setAttribute('aria-label', STATUS[k].label + ' ' + c[k] + ' สถานี');
      rollNum(cell.n, c[k], anim);
    });
    const n = a.activeFilterCount();
    $('[data-reset]').hidden = !n;
    $('[data-more-dot]').hidden = !(f.city || f.type);

    const vis = a.visible().slice().sort(sorters[sortSel.value]);
    $('[data-result]').textContent = 'แสดง ' + vis.length + ' จาก ' + a.state.stations.length + ' สถานี';
    const counts = sortSel.value === 'sev' ? E.countsOf(vis) : null;
    const desired = [];
    let group = null;
    vis.forEach(s => {
      const k = st(s.status);
      if (counts && group !== k) {
        group = k;
        let h = heads.get(k); const isNew = !h;
        if (!h) { h = makeHead(k); heads.set(k, h); }
        rollNum(h._n, counts[k], anim && !isNew);
        desired.push(h);
      }
      let li = rows.get(s.id); const isNew = !li;
      if (!li) { li = makeRow(s); rows.set(s.id, li); }
      updateRow(li, s, anim && !isNew);
      desired.push(li);
    });
    if (!vis.length && a.state.stations.length) { emptyEl = emptyEl || el('li', 'empty', 'ไม่พบสถานีที่ตรงกับตัวกรอง ลองล้างตัวกรองหรือเปลี่ยนคำค้น'); desired.push(emptyEl); }
    reconcile(desired, anim);
    if (!a.state.error && note.classList.contains('is-warn')) note.hidden = true;
    if (!ready && a.state.stations.length) { ready = true; requestAnimationFrame(() => app.classList.add('live-ready')); }
  }
  list.addEventListener('click', e => { const li = e.target.closest('.sitem'); if (li && !li.classList.contains('ghost')) api.select(li.dataset.id, {from: 'list'}); });
  list.addEventListener('keydown', e => {
    const li = e.target.closest('.sitem'); if (!li) return;
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); api.select(li.dataset.id, {from: 'list', focus: true}); }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); let n = li; do { n = e.key === 'ArrowDown' ? n.nextElementSibling : n.previousElementSibling; } while (n && (!n.classList.contains('sitem') || n.classList.contains('ghost'))); if (n) n.focus(); }
  });
  list.addEventListener('mouseover', e => { const li = e.target.closest('.sitem'); if (li && !li.classList.contains('ghost') && api.state.hoverId !== li.dataset.id) api.hover(li.dataset.id); });
  list.addEventListener('mouseleave', () => api.hover(null));

  $('[data-fit]').addEventListener('click', () => api.fitAll(14));
  $('[data-home]').addEventListener('click', () => api.home());

  // ---------- คำอธิบายสัญลักษณ์ ----------
  const lb = $('[data-legend-body]');
  lb.append(el('h4', null, 'สถานะ (สีหมุด)'));
  ORDER.forEach(k => { const d = el('div'); d.append(glyph(k), STATUS[k].label); lb.append(d); });
  lb.append(el('h4', null, 'ระบบตรวจวัด (ไอคอนในหมุด)'));
  [['stack', 'ปล่องระบาย (CEMs)'], ['water', 'น้ำทิ้ง (OPMS / WQMS)'], ['gas', 'ตรวจจับก๊าซ / ก๊าซพิษ'], ['air', 'คุณภาพอากาศ'], ['siren', 'เหตุฉุกเฉิน'], ['truck', 'หน่วยเคลื่อนที่']].forEach(([k, label]) => { const d = el('div'); d.append(icon('type.' + k), label); lb.append(d); });

  // ---------- แผงตรวจสอบสถานี ----------
  // คีย์ค่าตรวจวัด = ชื่อ + ลำดับที่ซ้ำ (ชื่อซ้ำในสถานีเดียวกันได้)
  function keyed(params) { const seen = {}; return params.map(p => { seen[p.name] = (seen[p.name] || 0) + 1; return [p.name + '#' + seen[p.name], p]; }); }
  // prev = ค่าเดิมของค่าตรวจวัดนี้ (เฉพาะตอนข้อมูลใหม่เข้ามา) → แสดงค่าเดิมก่อนแล้วหมุน/เลื่อนไปค่าใหม่
  function card(p, prev, queue) {
    const li = el('li', 'pcard s-' + p.status);
    const h = el('div', 'pcard-h'); const n = el('span', 'pcard-n', p.display); n.title = p.name;
    const g = glyph(p.status); g.title = STATUS[p.status].label; g.setAttribute('role', 'img'); g.setAttribute('aria-label', STATUS[p.status].label);
    h.append(n, g);
    const v = el('div', 'pcard-v' + (p.hasValue ? '' : ' is-none'));
    const vn = el('span', 'rn', p.valueText); v.append(vn);
    if (p.unit && p.hasValue) v.append(el('small', null, p.unit));
    li.append(h, v);
    if (prev && prev.hasValue && p.hasValue && prev.valueText !== p.valueText) {
      vn.textContent = prev.valueText; vn.dataset.v = prev.valueText;
      queue.push(() => roll(vn, p.valueText, Math.sign((p.num ?? 0) - (prev.num ?? 0)), true));
    }
    if (p.pct !== null) {
      const bar = E.thresholdBar(p); li.append(bar);
      if (prev && prev.pct !== null && prev.pct !== p.pct) { const fill = bar.firstChild; const to = fill.style.width; fill.style.width = Math.max(2, Math.min(100, prev.pct)) + '%'; queue.push(() => { fill.style.width = to; }); }
    }
    const f = el('div', 'pcard-f' + (p.hasLimit ? '' : ' is-none'));
    if (p.hasLimit) {
      if (p.pct !== null) {
        const pn = el('b', 'rn', p.pctText); f.append(pn, ' ของเกณฑ์ ');
        if (prev && prev.pct !== null && prev.pctText !== p.pctText) { pn.textContent = prev.pctText; pn.dataset.v = prev.pctText; queue.push(() => roll(pn, p.pctText, Math.sign(p.pct - prev.pct), true)); }
      } else f.append('เกณฑ์ ');
      f.append(p.limitText + (p.unit ? ' ' + p.unit : ''));
    } else f.textContent = 'ไม่มีเกณฑ์กำหนด';
    if (p.status !== 'normal') f.title = STATUS[p.status].label;
    li.append(f);
    if (prev && prev.status !== p.status) queue.push(() => flash(li, p.status, prev.status));
    return li;
  }
  function focusKey() {
    const a = document.activeElement; if (!a || !insp.contains(a)) return null;
    if (a.dataset.tab) return '[data-tab="' + a.dataset.tab + '"]';
    if (a.dataset.k) return '.seg [data-k="' + a.dataset.k + '"]';
    if (a.tagName === 'SELECT') return '.ptools select';
    if (a.matches('.ih .btn')) return '.ih .btn';
    return null;
  }
  function renderInspector(s, a, opt) {
    if (!s) {
      list.querySelectorAll('.sitem[aria-selected=true]').forEach(x => x.setAttribute('aria-selected', 'false'));
      app.classList.remove('has-insp'); insp.classList.remove('is-full'); E.autoHideSide(app, 'ex-closed', false); return;
    }
    const d = opt.from === 'refresh' ? a.diff : null;
    // ข้อมูลใหม่แต่สถานีที่เปิดอยู่ไม่เปลี่ยน → ไม่แตะแผง (คงตำแหน่งเลื่อน/โฟกัส/สิ่งที่เลือกไว้)
    if (opt.from === 'refresh' && insp.dataset.id === s.id && (!d || !d.changed.has(s.id))) return;
    list.querySelectorAll('.sitem[aria-selected=true]').forEach(x => x.setAttribute('aria-selected', 'false'));
    E.autoHideSide(app, 'ex-closed', true);
    const li = rows.get(s.id);
    if (li) { li.setAttribute('aria-selected', 'true'); if (opt.from === 'map') li.scrollIntoView({block: 'nearest'}); }
    const status = st(s.status), sm = summary(s);
    const prevS = d && insp.dataset.id === s.id ? d.prev.get(s.id) : null;
    const prevSum = prevS ? E.stationSummary(prevS) : null;
    const prevMap = prevSum ? new Map(keyed(prevSum.params)) : null;
    const queue = [], fk = focusKey();
    const keepScroll = opt.from === 'refresh' ? (insp.querySelector('.ib') || {}).scrollTop || 0 : 0;
    if (opt.from !== 'refresh' && insp.dataset.id !== s.id) activeTab = 'params';
    insp.dataset.id = s.id;
    const wrap = el('div', 'insp-in');
    const handle = el('button', 'sheet-handle'); handle.type = 'button'; handle.setAttribute('aria-label', 'ขยาย/ย่อแผงรายละเอียด'); handle.addEventListener('click', () => insp.classList.toggle('is-full'));

    const h = el('header', 'ih');
    const top = el('div', 'ih-top');
    const type = el('span', 'ih-type'); type.append(icon('type.' + E.typeIcon(s.type)), s.type || 'ไม่ระบุระบบ');
    const close = el('button', 'btn btn-icon btn-ghost'); close.type = 'button'; close.setAttribute('aria-label', 'ปิดรายละเอียดสถานี'); close.append(icon('close')); close.addEventListener('click', () => a.clear());
    top.append(type, el('span', 'ih-city', [E.clean(s.city), E.clean(s.location)].filter(Boolean).join(' · ')), close);
    const title = el('h2', null, s.name || 'ไม่ระบุชื่อสถานี'); title.id = 'insp-title';
    h.append(top, title);
    if (E.clean(s.owner)) h.append(el('p', 'ih-owner', E.clean(s.owner)));
    const sr = el('div', 'ih-status'); const ago = E.timeAgo(s.datetime);
    const t = el('span'); t.append('ข้อมูล ', el('b', null, E.fmtDate(s.datetime)), ago ? ' · ' + ago : '');
    const bd = badge(status); sr.append(bd, t); h.append(sr);
    if (prevS && st(prevS.status) !== status) queue.push(() => flash(h, status, st(prevS.status)));

    const ms = el('dl', 'mstats');
    const stat = (label, val, prevVal, small, cls, dir) => {
      const dv = el('div', 'mstat' + (cls ? ' ' + cls : '')); const dd = el('dd'); const vn = el('span', 'rn', val); dd.append(vn);
      if (small) dd.append(el('small', null, small));
      dv.append(el('dt', null, label), dd); ms.append(dv);
      if (prevVal != null && prevVal !== val) { vn.textContent = prevVal; vn.dataset.v = prevVal; queue.push(() => roll(vn, val, dir, true)); }
    };
    stat('ค่าตรวจวัด', String(s.parameters.length), null, 'รายการ');
    const abn = sm.count.alert + sm.count.warning, pAbn = prevSum ? prevSum.count.alert + prevSum.count.warning : null;
    stat('ผิดปกติ', String(abn), pAbn === null ? null : String(pAbn), 'รายการ', sm.count.alert ? 's-alert' : abn ? 's-warning' : '', Math.sign(abn - (pAbn ?? abn)));
    if (sm.top) stat('สูงสุดเทียบเกณฑ์', sm.top.pctText, prevSum && prevSum.top && prevSum.top.name === sm.top.name ? prevSum.top.pctText : null, sm.top.display, sm.top.status === 'alert' || sm.top.status === 'warning' ? 's-' + sm.top.status : '', prevSum && prevSum.top ? Math.sign(sm.top.pct - prevSum.top.pct) : 0);
    else stat('สูงสุดเทียบเกณฑ์', '–', null, 'ไม่มีเกณฑ์');

    const T = E.tabs([['params', 'ค่าตรวจวัด', s.parameters.length], ['info', 'ข้อมูลสถานี']], activeTab, k => { activeTab = k; });
    if (s.parameters.length) {
      const tools = el('div', 'ptools'); const seg = el('div', 'seg'); seg.setAttribute('role', 'group'); seg.setAttribute('aria-label', 'กรองค่าตรวจวัด');
      const grid = el('ul', 'pgrid');
      const items = keyed(sm.params);
      const draw = firstDraw => {
        let ps = items.slice();
        if (pFilter === 'abn') ps = ps.filter(([, p]) => p.status === 'alert' || p.status === 'warning');
        if (pFilter === 'lim') ps = ps.filter(([, p]) => p.hasLimit);
        if (pSort === 'sev') ps.sort(([, x], [, y]) => RANK[y.status] - RANK[x.status] || (y.pct ?? -1) - (x.pct ?? -1));
        grid.replaceChildren(...ps.map(([k, p]) => card(p, firstDraw && prevMap ? prevMap.get(k) : null, queue)));
        if (!ps.length) grid.append(el('li', 'empty', pFilter === 'abn' ? 'ไม่มีค่าที่ผิดปกติ' : 'ไม่มีค่าที่มีเกณฑ์กำหนด'));
        seg.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.k === pFilter)));
      };
      [['all', 'ทั้งหมด'], ['abn', 'ผิดปกติ ' + abn], ['lim', 'มีเกณฑ์']].forEach(([k, label]) => { const b = el('button', null, label); b.type = 'button'; b.dataset.k = k; b.addEventListener('click', () => { pFilter = k; draw(false); }); seg.append(b); });
      const so = el('label', 'sort'); const sel = el('select'); [['sev', 'ความรุนแรง'], ['api', 'ลำดับจาก API']].forEach(([v, l]) => sel.add(new Option(l, v))); sel.value = pSort; sel.addEventListener('change', () => { pSort = sel.value; draw(false); });
      so.append('เรียง ', sel);
      tools.append(seg, so); draw(true);
      T.panes.params.append(tools, grid);
    } else T.panes.params.append(el('p', 'empty', 'สถานีนี้ไม่มีรายการค่าตรวจวัด'));
    T.panes.info.append(E.infoList(s), el('p', 'info-note s-' + status, STATUS[status].desc));
    const link = E.mapsLink(s); if (link) T.panes.info.append(link);
    const body = el('div', 'ib'); body.append(T.panes.params, T.panes.info);
    wrap.append(handle, h, ms, T.bar, body);
    insp.replaceChildren(wrap);
    insp.setAttribute('aria-labelledby', 'insp-title');
    body.scrollTop = keepScroll;
    app.classList.add('has-insp');
    if (fk) { const n = insp.querySelector(fk); if (n) n.focus({preventScroll: true}); }
    if (opt.focus) close.focus();
    if (queue.length) { void insp.offsetWidth; queue.forEach(fn => fn()); }   // ค่าเดิมถูกวาดแล้ว → เริ่มหมุน/เลื่อนไปค่าใหม่
  }
  E.stopMapEvents(insp, side, $('.map-tools'), $('[data-legend]'), note, $('[data-collapse]'));
})();
