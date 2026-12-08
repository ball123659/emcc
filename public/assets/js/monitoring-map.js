(() => {
  'use strict';
  const root = document.querySelector('[data-monitor-map]');
  if (!root) return;
  const message = root.querySelector('[data-message]');
  const panel = root.querySelector('[data-panel]');
  if (!window.L || !L.markerClusterGroup) { message.textContent = 'ไม่สามารถโหลดแผนที่ได้ กรุณาลองใหม่'; return; }

  // สถานะจาก API เท่านั้น ค่าอื่นถือเป็น unknown
  const STATUS = {
    normal:  {label: 'ปกติ',          desc: 'ค่าตรวจวัดทุกรายการอยู่ในเกณฑ์มาตรฐาน', face: 'happy'},
    warning: {label: 'เฝ้าระวัง',      desc: 'มีค่าตรวจวัดใกล้เกณฑ์มาตรฐาน ควรติดตามอย่างใกล้ชิด', face: 'flat'},
    alert:   {label: 'เกินเกณฑ์',      desc: 'มีค่าตรวจวัดเกินเกณฑ์มาตรฐาน', face: 'sad'},
    offline: {label: 'ไม่ส่งข้อมูล',    desc: 'สถานีไม่ได้ส่งข้อมูลในช่วงเวลาล่าสุด ค่าที่แสดงเป็นค่าล่าสุดที่ได้รับ', face: 'off'},
    unknown: {label: 'ไม่ทราบสถานะ',   desc: 'API ไม่ได้ระบุสถานะที่ระบบรู้จัก', face: 'off'},
  };
  const RANK = {alert: 4, warning: 3, normal: 2, unknown: 1, offline: 0};
  const st = s => (STATUS[s] ? s : 'unknown');
  const HOME = [13.7563, 100.5018];

  const map = L.map('emcc-map', {scrollWheelZoom: true, wheelPxPerZoomLevel: 90, zoomSnap: 0.5, zoomDelta: 0.5}).setView(HOME, 9);
  L.tileLayer(root.dataset.tiles, {maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);

  // รวมกลุ่มตอนซูมออก แล้วค่อย ๆ แยกเมื่อซูมเข้า (รัศมีรวมกลุ่มเล็กลงตามระดับซูม)
  // ตั้งแต่ SPREAD_ZOOM ขึ้นไปเลิกรวมกลุ่ม แสดงทุกหมุด หมุดที่ซ้อนกันกระจายรอบจุดจริง ดู spread()
  const MARKER = 30, GAP = 32, SPREAD_ZOOM = 14;
  const CLUSTER_ORDER = ['alert', 'warning', 'normal', 'unknown', 'offline'];
  const group = L.markerClusterGroup({
    animate: true, showCoverageOnHover: false, spiderfyOnMaxZoom: false, zoomToBoundsOnClick: true,
    disableClusteringAtZoom: SPREAD_ZOOM,
    maxClusterRadius: z => (z <= 8 ? 90 : z <= 10 ? 70 : z <= 11 ? 55 : z <= 12 ? 42 : 30),
    iconCreateFunction: clusterIcon,
  }).addTo(map);

  // วงโดนัทแสดงสัดส่วนสถานะในกลุ่ม ตัวเลขตรงกลาง = จำนวนสถานี (สร้างจากตัวเลขเท่านั้น ใช้ innerHTML ได้)
  function clusterIcon(cluster) {
    const count = Object.fromEntries(CLUSTER_ORDER.map(k => [k, 0]));
    cluster.getAllChildMarkers().forEach(m => { count[st(m.station.status)]++; });
    const n = cluster.getChildCount();
    const size = n < 10 ? 44 : n < 30 ? 52 : n < 80 ? 60 : 68;
    const r = 15.9155, C = 100; // เส้นรอบวง = 100 คิดเป็นเปอร์เซ็นต์ได้ตรง ๆ
    let offset = 25, rings = '';
    CLUSTER_ORDER.forEach(k => {
      if (!count[k]) return;
      const len = count[k] / n * C;
      rings += '<circle class="' + k + '" cx="21" cy="21" r="' + r + '" stroke-dasharray="' + len.toFixed(2) + ' ' + (C - len).toFixed(2) + '" stroke-dashoffset="' + offset.toFixed(2) + '"/>';
      offset -= len;
    });
    const worst = CLUSTER_ORDER.find(k => count[k]) || 'offline';
    const title = 'สถานี ' + n + ' แห่ง: ' + CLUSTER_ORDER.filter(k => count[k]).map(k => STATUS[k].label + ' ' + count[k]).join(', ') + ' — คลิกเพื่อซูมเข้า';
    return L.divIcon({
      className: 'mp-cluster ' + worst,
      html: '<div class="mp-cluster-in" title="' + title + '"><svg viewBox="0 0 42 42" aria-hidden="true"><circle class="mp-cluster-bg" cx="21" cy="21" r="20.5"/>' + rings + '</svg><span>' + n + '</span></div><i class="mp-sr">' + title + '</i>',
      iconSize: [size, size],
    });
  }

  const filters = Object.fromEntries([...root.querySelectorAll('[data-filter]')].map(el => [el.dataset.filter, el]));
  const markers = new Map();
  let stations = [], generatedAt = '', stale = false, initialized = false;
  let activeId = null, activeTab = 'params';

  const node = (tag, text, className) => { const n = document.createElement(tag); if (text !== undefined && text !== null) n.textContent = text; if (className) n.className = className; return n; };
  const dateFmt = new Intl.DateTimeFormat('th-TH', {dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Bangkok'});
  const numFmt = new Intl.NumberFormat('th-TH', {maximumFractionDigits: 2});
  // API ใส่ค่าแทนที่ว่างมาบางช่อง เช่น 'N/A', 'None' — ถือว่าไม่มีข้อมูล
  const clean = v => (v === null || v === undefined || /^\s*(n\/?a|none|null|-+)?\s*$/i.test(String(v)) ? '' : String(v).trim());
  function date(value) { const d = new Date(value); return value && !Number.isNaN(d.getTime()) ? dateFmt.format(d) + ' น.' : 'ไม่มีข้อมูล'; }
  function num(value) {
    if (value === null || value === undefined || String(value).trim() === '') return '–';
    const n = Number(value);
    return Number.isFinite(n) ? numFmt.format(n) : String(value);
  }

  // ไอคอน SVG คงที่ (ไม่มีข้อมูลจากผู้ใช้) ใช้ innerHTML ได้
  const SVG = {
    pin: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>',
    close: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    factory: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V10l5 3V10l5 3V10l5 3V4h3v17H3Z"/></svg>',
    clock: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    mapLink: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    chevDown: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
  };

  // off = ระยะเลื่อนหมุดจากจุดจริง (px) เมื่อกระจายหมุดที่ซ้อนกัน
  function icon(s, off) {
    const cls = 'mp-marker ' + st(s.status) + (s.id === activeId ? ' is-active' : '');
    const [dx, dy] = off || [0, 0];
    return L.divIcon({className: cls, html: '<span class="mp-pin">' + SVG.factory + '</span>', iconSize: [MARKER, MARKER], iconAnchor: [MARKER / 2 - dx, MARKER / 2 - dy]});
  }

  // ---------- กระจายหมุดที่ซ้อนกัน ----------
  const leaders = L.layerGroup().addTo(map);
  function spread() {
    if (map.getZoom() < SPREAD_ZOOM) { leaders.clearLayers(); group.getLayers().forEach(m => setOffset(m, [0, 0])); return; }
    const list = group.getLayers().filter(m => m.getElement());
    const pts = list.map(m => map.latLngToLayerPoint(m.getLatLng()));
    // จับกลุ่มหมุดที่ห่างกันน้อยกว่าขนาดหมุด (union-find)
    const parent = list.map((_, i) => i);
    const find = i => (parent[i] === i ? i : (parent[i] = find(parent[i])));
    for (let i = 0; i < list.length; i++) for (let j = i + 1; j < list.length; j++) if (pts[i].distanceTo(pts[j]) < MARKER) parent[find(i)] = find(j);
    const groups = new Map();
    list.forEach((m, i) => { const r = find(i); if (!groups.has(r)) groups.set(r, []); groups.get(r).push(i); });
    leaders.clearLayers();
    for (const idx of groups.values()) {
      if (idx.length === 1) { setOffset(list[idx[0]], [0, 0]); continue; }
      const cx = idx.reduce((a, i) => a + pts[i].x, 0) / idx.length, cy = idx.reduce((a, i) => a + pts[i].y, 0) / idx.length;
      // สถานะที่รุนแรงกว่าอยู่ใกล้ศูนย์กลาง แล้ววางเป็นวงก้นหอย (golden angle) ระยะห่าง ~GAP px
      idx.sort((a, b) => RANK[st(list[b].station.status)] - RANK[st(list[a].station.status)] || String(list[a].station.id).localeCompare(String(list[b].station.id)));
      idx.forEach((i, k) => {
        const r = GAP * 0.56 * Math.sqrt(k + 0.6), a = k * 2.39996;
        const tx = cx + r * Math.cos(a), ty = cy + r * Math.sin(a);
        setOffset(list[i], [Math.round(tx - pts[i].x), Math.round(ty - pts[i].y)]);
        // เส้นโยงจากหมุดไปยังตำแหน่งจริง + จุดตำแหน่งจริง
        const real = list[i].getLatLng();
        leaders.addLayer(L.polyline([real, map.layerPointToLatLng(L.point(tx, ty))], {color: '#334155', weight: 1, opacity: .55, interactive: false}));
        leaders.addLayer(L.circleMarker(real, {radius: 2.5, color: '#334155', weight: 1, fillColor: '#fff', fillOpacity: 1, interactive: false}));
      });
    }
  }
  // ซูมให้เห็นทุกหมุด รวมตำแหน่งหลังกระจายแล้ว (รอบสองซูมออก/เลื่อนได้อย่างเดียว)
  function fitAll(maxZoom) {
    if (!group.getLayers().length) return;
    map.fitBounds(group.getBounds(), {padding: [30, 30], maxZoom, animate: false});
    spread();
    const shown = L.latLngBounds(group.getLayers().map(m => { const o = m.offset || [0, 0]; return map.layerPointToLatLng(map.latLngToLayerPoint(m.getLatLng()).add(L.point(o[0], o[1]))); }));
    map.fitBounds(shown, {padding: [MARKER, MARKER], maxZoom: map.getZoom(), animate: false});
  }
  function setOffset(m, off) {
    if (m.offset && m.offset[0] === off[0] && m.offset[1] === off[1]) return;
    m.offset = off;
    m.setIcon(icon(m.station, off));
  }

  // ---------- การ์ดรายละเอียดสถานี (EMCC Telemetry) ----------
  function tile(p) {
    const ps = st(p.status);
    const t = node('div', null, 'mp-metric ' + ps);
    t.title = (p.name || 'ไม่ระบุ') + ' · ' + STATUS[ps].label + (p.value !== '' && p.value !== null ? ' · ค่าเต็ม ' + p.value : '');

    const top = node('div', null, 'mp-metric-top');
    top.append(node('span', p.name || 'ไม่ระบุ', 'mp-metric-name'));
    const dot = node('span', STATUS[ps].label, 'mp-metric-pill');
    top.append(dot);

    const valRow = node('div', null, 'mp-metric-val');
    valRow.append(node('strong', num(p.value)));
    if (p.unit) valRow.append(node('small', p.unit));

    const foot = node('div', null, 'mp-metric-foot');
    const vNum = Number(p.value), lNum = Number(p.limit);
    const hasBar = p.limit !== null && p.limit !== undefined && String(p.limit).trim() !== '' && Number.isFinite(lNum) && lNum > 0;
    if (hasBar) {
      const pct = Number.isFinite(vNum) && vNum >= 0 ? Math.min(100, Math.round((vNum / lNum) * 100)) : 0;
      const track = node('div', null, 'mp-meter');
      const fill = node('span', null, 'mp-meter-fill');
      fill.style.width = pct + '%';
      track.append(fill);
      const cap = node('div', null, 'mp-metric-cap');
      cap.append(node('span', 'เกณฑ์ ' + num(p.limit)));
      if (Number.isFinite(vNum) && vNum >= 0) cap.append(node('b', pct + '%'));
      foot.append(track, cap);
    } else {
      foot.append(node('span', 'ไม่กำหนดเกณฑ์', 'mp-metric-none'));
    }

    t.append(top, valRow, foot);
    return t;
  }

  function infoRow(list, label, value) {
    const row = node('div', null, 'mp-info-row');
    row.append(node('dt', label), node('dd', value || 'ไม่มีข้อมูล'));
    list.append(row);
  }

  function legend() {
    const wrap = node('div', null, 'mp-legend');
    const btn = node('button', null, 'mp-legend-toggle');
    btn.type = 'button';
    btn.setAttribute('aria-expanded', 'false');
    const dots = node('span', null, 'mp-legend-dots');
    ['normal', 'warning', 'alert', 'offline'].forEach(k => dots.append(node('i', null, k)));
    const chev = node('span', null, 'mp-legend-chev');
    chev.innerHTML = SVG.chevDown;
    btn.append(dots, node('span', 'คำอธิบายสถานะ', 'mp-legend-title'), chev);

    const dl = node('dl', null, 'mp-legend-desc');
    dl.hidden = true;
    ['normal', 'warning', 'alert', 'offline'].forEach(k => {
      const item = node('div', null, 'mp-legend-item ' + k);
      item.append(node('dt', STATUS[k].label), node('dd', STATUS[k].desc));
      dl.append(item);
    });
    btn.addEventListener('click', () => {
      dl.hidden = !dl.hidden;
      btn.setAttribute('aria-expanded', String(!dl.hidden));
    });
    wrap.append(btn, dl);
    return wrap;
  }

  function renderPanel(s) {
    const status = st(s.status);
    const scroll = panel.querySelector('.mp-body');
    const keepScroll = scroll && panel.dataset.id === s.id ? scroll.scrollTop : 0;
    panel.replaceChildren();
    panel.dataset.id = s.id;
    panel.className = 'mp-panel ' + status;

    // ส่วนหัวแบบ EMCC Telemetry Hero
    const hero = node('header', null, 'mp-hero ' + status);
    const topBar = node('div', null, 'mp-hero-top');
    const badges = node('div', null, 'mp-hero-badges');
    const statusBadge = node('span', null, 'mp-status-badge ' + status);
    statusBadge.append(node('i', null, 'mp-status-dot'), STATUS[status].label);
    badges.append(statusBadge);
    if (s.type) badges.append(node('span', s.type, 'mp-type-badge'));

    const close = node('button', null, 'mp-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'ปิดรายละเอียดสถานี');
    close.innerHTML = SVG.close;
    close.addEventListener('click', closePanel);
    topBar.append(badges, close);

    const title = node('h3', s.name || 'ไม่ระบุชื่อสถานี', 'mp-hero-title');
    title.id = 'mp-title';
    title.title = s.name || '';

    const placeText = [clean(s.location), clean(s.city)].filter(Boolean).join(' · ') || clean(s.owner);
    const meta = node('div', null, 'mp-hero-meta');
    if (placeText) {
      const loc = node('span', null, 'mp-meta-item');
      const ico = node('span', null, 'mp-meta-ico'); ico.innerHTML = SVG.pin;
      loc.append(ico, placeText);
      meta.append(loc);
    }
    const upd = node('span', null, 'mp-meta-item');
    const clk = node('span', null, 'mp-meta-ico'); clk.innerHTML = SVG.clock;
    upd.append(clk, date(s.datetime));
    meta.append(upd);

    hero.append(topBar, title, meta);

    // แท็บ
    const tabs = node('div', null, 'mp-tabs');
    tabs.setAttribute('role', 'tablist');
    tabs.setAttribute('aria-label', 'ข้อมูลสถานี');
    const panes = {};
    [['params', 'ค่าตรวจวัด', s.parameters.length], ['info', 'ข้อมูลสถานี', null]].forEach(([key, label, count]) => {
      const b = node('button', null, 'mp-tab');
      b.type = 'button'; b.setAttribute('role', 'tab'); b.id = 'mp-tab-' + key; b.dataset.tab = key;
      b.setAttribute('aria-controls', 'mp-pane-' + key);
      b.append(document.createTextNode(label));
      if (count !== null) b.append(node('span', String(count), 'mp-tab-count'));
      tabs.append(b);
      const pane = node('section', null, 'mp-pane');
      pane.id = 'mp-pane-' + key; pane.setAttribute('role', 'tabpanel'); pane.setAttribute('aria-labelledby', b.id);
      panes[key] = pane;
    });

    if (s.parameters.length) {
      const grid = node('div', null, 'mp-grid' + (s.parameters.length === 1 ? ' is-single' : ''));
      s.parameters.forEach(p => grid.append(tile(p)));
      panes.params.append(grid);
    } else {
      panes.params.append(node('p', 'สถานีนี้ไม่มีรายการค่าตรวจวัด', 'mp-empty'));
    }
    panes.params.append(legend());

    const dl = node('dl', null, 'mp-info');
    infoRow(dl, 'ชื่อสถานี', s.name);
    infoRow(dl, 'ผู้ประกอบการ', clean(s.owner));
    infoRow(dl, 'ระบบตรวจวัด', s.type);
    infoRow(dl, 'พื้นที่', clean(s.location));
    infoRow(dl, 'จังหวัด', clean(s.city));
    infoRow(dl, 'สถานะ', STATUS[status].label);
    infoRow(dl, 'ข้อมูลล่าสุด', date(s.datetime));
    if (s.lat !== null && s.lng !== null) {
      infoRow(dl, 'พิกัด', s.lat.toFixed(5) + ', ' + s.lng.toFixed(5));
    }
    panes.info.append(dl, node('p', STATUS[status].desc, 'mp-note ' + status));
    if (s.lat !== null && s.lng !== null) {
      const mapBtn = node('a', null, 'mp-map-btn');
      mapBtn.href = 'https://www.google.com/maps/search/?api=1&query=' + s.lat + ',' + s.lng;
      mapBtn.target = '_blank';
      mapBtn.rel = 'noopener noreferrer';
      const ico = node('span', null, 'mp-map-btn-ico'); ico.innerHTML = SVG.mapLink;
      mapBtn.append(ico, 'เปิดพิกัดใน Google Maps');
      panes.info.append(mapBtn);
    }

    const body = node('div', null, 'mp-body');
    body.append(panes.params, panes.info);
    panel.append(hero, tabs, body);

    const select = key => {
      activeTab = key;
      tabs.querySelectorAll('[role=tab]').forEach(b => { const on = b.dataset.tab === key; b.setAttribute('aria-selected', String(on)); b.tabIndex = on ? 0 : -1; });
      Object.entries(panes).forEach(([k, p]) => { p.hidden = k !== key; });
    };
    tabs.addEventListener('click', e => { const b = e.target.closest('[role=tab]'); if (b) select(b.dataset.tab); });
    tabs.addEventListener('keydown', e => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      const next = activeTab === 'params' ? 'info' : 'params';
      select(next); tabs.querySelector('[data-tab=' + next + ']').focus();
    });
    select(activeTab);
    body.scrollTop = keepScroll;
  }

  function openPanel(s, focus) {
    const prev = activeId;
    activeId = s.id;
    if (prev !== s.id) activeTab = 'params';
    [prev, s.id].forEach(id => { const m = markers.get(id); if (m) m.setIcon(icon(m.station, m.offset)); });
    renderPanel(s);
    panel.hidden = false;
    root.classList.add('has-panel');
    if (s.lat !== null && s.lng !== null) {
      const wide = window.matchMedia('(min-width: 721px)').matches;
      if (wide) map.panInside([s.lat, s.lng], {paddingTopLeft: [40, 40], paddingBottomRight: [panel.offsetWidth + 40, 40]});
      else map.panTo([s.lat, s.lng]);
    }
    if (focus) panel.querySelector('.mp-close').focus();
  }

  function closePanel() {
    if (activeId === null) return;
    const m = markers.get(activeId);
    activeId = null;
    if (m) { m.setIcon(icon(m.station, m.offset)); if (m.getElement()) m.getElement().focus(); }
    panel.hidden = true;
    root.classList.remove('has-panel');
  }

  // ---------- รายการ / ตัวกรอง ----------
  function options(select, values) {
    const old = select.value;
    while (select.options.length > 1) select.remove(1);
    [...new Set(values.filter(Boolean))].sort((a, b) => a.localeCompare(b, 'th')).forEach(v => select.add(new Option(v, v)));
    select.value = [...select.options].some(o => o.value === old) ? old : '';
  }

  function render() {
    const q = filters.search.value.trim().toLocaleLowerCase();
    const base = stations.filter(s => (!q || (s.name + ' ' + s.owner).toLocaleLowerCase().includes(q)) && (!filters.city.value || s.city === filters.city.value) && (!filters.type.value || s.type === filters.type.value));
    root.querySelectorAll('[data-summary]').forEach(btn => { const key = btn.dataset.summary; btn.querySelector('strong').textContent = key === 'all' ? base.length : base.filter(s => st(s.status) === key).length; btn.setAttribute('aria-pressed', String(key === (filters.status.value || 'all'))); });
    const visible = base.filter(s => !filters.status.value || st(s.status) === filters.status.value);
    const wanted = new Set();
    visible.forEach(s => {
      if (s.lat === null || s.lng === null) return;
      wanted.add(s.id);
      let marker = markers.get(s.id);
      marker && (marker.station = s);
      if (!marker) {
        marker = L.marker([s.lat, s.lng], {icon: icon(s), title: s.name || 'สถานีตรวจวัด', keyboard: true, riseOnHover: true});
        marker.station = s;
        marker.on('click', () => openPanel(marker.station, false));
        marker.on('keypress', e => { if (e.originalEvent.key === 'Enter' || e.originalEvent.key === ' ') openPanel(marker.station, true); });
        markers.set(s.id, marker);
      } else { marker.setLatLng([s.lat, s.lng]); marker.setIcon(icon(s, marker.offset)); }
      if (!group.hasLayer(marker)) group.addLayer(marker);
    });
    for (const [id, marker] of markers) { if (!wanted.has(id) && group.hasLayer(marker)) group.removeLayer(marker); if (!stations.some(s => s.id === id)) markers.delete(id); }
    spread();

    // อัปเดตการ์ดที่เปิดอยู่ด้วยข้อมูลใหม่ ถ้าสถานีหายไปจากผลกรองให้ปิด
    if (activeId !== null) { const s = visible.find(v => v.id === activeId); if (s) renderPanel(s); else closePanel(); }

    const missing = visible.filter(s => s.lat === null || s.lng === null).length;
    message.textContent = (stale ? 'ข้อมูลสำรอง อาจไม่เป็นปัจจุบัน · ' : '') + 'ข้อมูลจาก API: ' + date(generatedAt) + ' · พบ ' + visible.length + ' สถานี' + (missing ? ' (ไม่มีพิกัด ' + missing + ')' : '') + (visible.length ? '' : ' · ไม่พบข้อมูลที่ตรงกับตัวกรอง');
  }

  async function refresh() {
    try {
      const res = await fetch(root.dataset.url, {cache: 'no-store', headers: {'Accept': 'application/json'}});
      if (!res.ok) throw Error('unavailable');
      const data = await res.json();
      if (!Array.isArray(data.stations)) throw Error('invalid');
      stations = data.stations; generatedAt = data.generated_at; stale = data.stale;
      options(filters.city, stations.map(s => s.city)); options(filters.type, stations.map(s => s.type)); render();
      if (!initialized && group.getLayers().length) { fitAll(12); initialized = true; }
    } catch (_) { message.textContent = stations.length ? 'โหลดข้อมูลใหม่ไม่สำเร็จ กำลังแสดงข้อมูลเดิมที่อาจไม่เป็นปัจจุบัน' : 'ไม่สามารถโหลดข้อมูลสถานีได้ กรุณาลองใหม่ภายหลัง'; }
  }

  // เลื่อน/คลิกในแผงและแถบเครื่องมือลอยไม่ให้ไปซูมหรือลากแผนที่
  [panel, root.querySelector('[data-ctrl-panel]'), root.querySelector('[data-ctrl-toggle]'), root.querySelector('.monitor-actions'), root.querySelector('.monitor-dock')].forEach(el => {
    if (!el) return;
    L.DomEvent.disableScrollPropagation(el);
    L.DomEvent.disableClickPropagation(el);
  });
  map.on('click', closePanel);
  map.on('moveend', spread); // moveend เกิดหลังซูมด้วย และครอบหมุดที่เพิ่งเข้ามาในจอ
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) closePanel(); });

  Object.values(filters).forEach(el => el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', render));
  root.querySelectorAll('[data-summary]').forEach(btn => btn.addEventListener('click', () => { filters.status.value = btn.dataset.summary === 'all' ? '' : btn.dataset.summary; render(); }));
  root.querySelector('[data-reset-filters]').addEventListener('click', () => { Object.values(filters).forEach(el => { el.value = ''; }); render(); });
  root.querySelector('[data-fit]').addEventListener('click', () => fitAll(14));
  root.querySelector('[data-reset-map]').addEventListener('click', () => { closePanel(); map.setView(HOME, 9); });
  const fullscreenBtn = root.querySelector('[data-fullscreen]');
  fullscreenBtn.addEventListener('click', async () => { try { if (document.fullscreenElement) await document.exitFullscreen(); else await root.querySelector('.monitor-map-wrap').requestFullscreen(); } catch (_) { message.textContent = 'เบราว์เซอร์ไม่รองรับการแสดงเต็มหน้าจอ'; } });
  document.addEventListener('fullscreenchange', () => {
    const label = fullscreenBtn.querySelector('span');
    if (label) label.textContent = document.fullscreenElement ? 'ออกจากเต็มหน้าจอ' : 'เต็มหน้าจอ';
    setTimeout(() => map.invalidateSize(), 100);
  });
  // แผงซ้าย: เปิด-ปิดด้วยปุ่ม toggle และปุ่มปิดด้านใน
  const ctrl = root.querySelector('[data-ctrl-panel]');
  const ctrlToggle = root.querySelector('[data-ctrl-toggle]');
  const ctrlClose = root.querySelector('[data-ctrl-close]');
  if (ctrl && ctrlToggle) {
    function updateCtrlTab() {
      const closed = ctrl.classList.contains('is-closed');
      ctrlToggle.setAttribute('aria-expanded', String(!closed));
      ctrlToggle.setAttribute('aria-label', closed ? 'แสดงตัวกรอง' : 'ซ่อนตัวกรอง');
    }
    function closeCtrl() {
      ctrl.classList.add('is-closed');
      updateCtrlTab();
    }
    // desktop: เปิดแผงทันทีโดยไม่มี animation
    if (window.matchMedia('(min-width: 721px)').matches) {
      ctrl.style.transition = 'none';
      ctrlToggle.style.transition = 'none';
      ctrl.classList.remove('is-closed');
      ctrl.getBoundingClientRect(); // force reflow ก่อนคืน transition
      ctrl.style.transition = '';
      ctrlToggle.style.transition = '';
    }
    updateCtrlTab();
    ctrlToggle.addEventListener('click', () => { ctrl.classList.toggle('is-closed'); updateCtrlTab(); });
    if (ctrlClose) ctrlClose.addEventListener('click', closeCtrl);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !ctrl.classList.contains('is-closed') && window.matchMedia('(max-width: 720px)').matches) closeCtrl(); });
  }
  window.addEventListener('resize', () => map.invalidateSize());

  refresh(); setInterval(refresh, Math.max(30, Number(root.dataset.refresh) || 300) * 1000);
})();
