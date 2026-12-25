/*
 * EMCC Map V2 — แกนกลางที่ต้นแบบทั้ง 3 แบบใช้ร่วมกัน (ต้นแบบ รออนุมัติ ยังไม่ใช้ใน production)
 * ตรรกะข้อมูลยกมาจาก assets/js/monitoring-map.js: สถานะมาจาก API เท่านั้น, ไม่คำนวณเกณฑ์เอง,
 * ใช้ endpoint เดิม (api/monitoring-map) และรอบ refresh เดิม, กระจายหมุดที่ซ้อนกันแบบเดิม
 * ข้อความจาก API แสดงผ่าน textContent เท่านั้น; innerHTML ใช้กับ SVG คงที่และตัวเลขเท่านั้น
 */
(() => {
  'use strict';

  const STATUS = {
    alert:   {label: 'เกินเกณฑ์',     desc: 'มีค่าตรวจวัดเกินเกณฑ์มาตรฐาน'},
    warning: {label: 'เฝ้าระวัง',      desc: 'มีค่าตรวจวัดใกล้เกณฑ์มาตรฐาน ควรติดตามอย่างใกล้ชิด'},
    normal:  {label: 'ปกติ',          desc: 'ค่าตรวจวัดทุกรายการอยู่ในเกณฑ์มาตรฐาน'},
    offline: {label: 'ไม่ส่งข้อมูล',    desc: 'สถานีไม่ได้ส่งข้อมูลในช่วงเวลาล่าสุด ค่าที่แสดงเป็นค่าล่าสุดที่ได้รับ'},
    unknown: {label: 'ไม่ทราบสถานะ',   desc: 'API ไม่ได้ระบุสถานะที่ระบบรู้จัก'},
  };
  const ORDER = ['alert', 'warning', 'normal', 'offline', 'unknown'];        // ลำดับแสดงผล (รุนแรงก่อน)
  const RANK = {alert: 4, warning: 3, normal: 2, unknown: 1, offline: 0};    // เท่ากับของเดิม
  const CLUSTER_ORDER = ['alert', 'warning', 'normal', 'unknown', 'offline']; // สถานะเด่นของกลุ่ม (ของเดิม)
  const st = s => (STATUS[s] ? s : 'unknown');
  const HOME = [13.7563, 100.5018];

  // ---------- รูปแบบตัวเลข / วันที่ / ชื่อสาร ----------
  const dateFmt = new Intl.DateTimeFormat('th-TH', {dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Bangkok'});
  const timeFmt = new Intl.DateTimeFormat('th-TH', {hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Bangkok'});
  const nf2 = new Intl.NumberFormat('th-TH', {maximumFractionDigits: 2});
  const nf4 = new Intl.NumberFormat('th-TH', {maximumFractionDigits: 4});
  // API ใส่ค่าแทนที่ว่างมาบางช่อง เช่น 'N/A', 'None' — ถือว่าไม่มีข้อมูล (เหมือนของเดิม) ส่วน "0" เป็นค่าจริง
  const clean = v => (v === null || v === undefined || /^\s*(n\/?a|none|null|-+)?\s*$/i.test(String(v)) ? '' : String(v).trim());
  const toDate = v => { const d = new Date(v); return v && !Number.isNaN(d.getTime()) ? d : null; };
  const fmtDate = v => { const d = toDate(v); return d ? dateFmt.format(d) + ' น.' : 'ไม่มีข้อมูล'; };
  const fmtTime = v => { const d = toDate(v); return d ? timeFmt.format(d) + ' น.' : '–'; };
  function ageMinutes(v) { const d = toDate(v); return d ? Math.floor((Date.now() - d.getTime()) / 60000) : null; }
  function timeAgo(v) {
    const min = ageMinutes(v);
    if (min === null || min < 0) return '';
    if (min < 1) return 'เมื่อสักครู่';
    if (min < 60) return min + ' นาทีที่แล้ว';
    if (min < 1440) return Math.floor(min / 60) + ' ชั่วโมงที่แล้ว';
    return Math.floor(min / 1440) + ' วันที่แล้ว';
  }
  // ค่าน้อยกว่า 1 แสดงทศนิยมได้ถึง 4 ตำแหน่ง (ของเดิมปัด 0.0007 เป็น 0 ซึ่งทำให้เข้าใจผิด)
  function fmtNum(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return String(v);
    return (Math.abs(n) < 1 ? nf4 : nf2).format(n);
  }
  // ชื่อสารแบบตัวห้อย เฉพาะชื่อที่แน่ใจ (ไม่แปลง H2 ที่หมายถึงเตาหมายเลข 2) ชื่อเดิมคงไว้ใน title
  function chem(name) {
    return String(name)
      .replace(/(?<![A-Za-z])PM ?2\.5(?![0-9])/g, 'PM₂.₅')
      .replace(/(?<![A-Za-z])PM ?10(?![0-9])/g, 'PM₁₀')
      .replace(/(?<![A-Za-z])N[Oo][xX](?![a-z])/g, 'NOₓ')
      .replace(/(?<![A-Za-z0-9])H2S(?![a-z])/g, 'H₂S')
      .replace(/(?<![A-Za-z])(SO2|NO2|CH4|O3|O2|Cl2|CL2)(?![0-9a-z])/g, m => m.replace('CL', 'Cl').replace(/\d$/, d => '₀₁₂₃₄₅₆₇₈₉'[d]));
  }

  // ข้อมูลค่าตรวจวัด 1 รายการ: ไม่เดาหน่วย/เกณฑ์ที่ API ไม่ได้ส่งมา
  function param(p) {
    const status = st(p.status);
    const raw = clean(p.value);
    const hasValue = raw !== '';
    const v = Number(raw), l = Number(clean(p.limit));
    const hasLimit = clean(p.limit) !== '' && Number.isFinite(l) && l > 0;
    const pct = hasValue && hasLimit && Number.isFinite(v) && v >= 0 ? (v / l) * 100 : null;
    return {
      name: p.name || 'ไม่ระบุ', display: chem(p.name || 'ไม่ระบุ'), status, hasValue, num: hasValue && Number.isFinite(v) ? v : null,
      valueText: hasValue ? fmtNum(raw) : 'ไม่มีข้อมูล', unit: clean(p.unit),
      hasLimit, limitText: hasLimit ? fmtNum(l) : '', pct,
      pctText: pct === null ? '' : (pct >= 1000 ? '>999' : Math.round(pct)) + '%',
    };
  }
  function stationSummary(s) {
    const ps = s.parameters.map(param);
    const count = Object.fromEntries(ORDER.map(k => [k, 0]));
    ps.forEach(p => { count[p.status]++; });
    const withPct = ps.filter(p => p.pct !== null).sort((a, b) => b.pct - a.pct);
    return {params: ps, count, top: withPct[0] || null};
  }

  // ---------- DOM helpers ----------
  function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; }
  const SVG = {
    glyph: {
      alert:   '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 12.5V4.2M4.6 7.4 8 4l3.4 3.4"/></svg>',
      warning: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 3.6v5.6"/><path d="M8 12.3v.1"/></svg>',
      normal:  '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3.8 8.4 2.7 2.7 5.7-6"/></svg>',
      offline: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4.3 8h7.4"/></svg>',
      unknown: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M5.8 6.1a2.3 2.3 0 1 1 3.3 2.1c-.7.3-1.1.8-1.1 1.5v.3"/><path d="M8 12.6v.1"/></svg>',
    },
    close: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    search: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>',
    refresh: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.3-4.6L4 8.5M4 4v4.5h4.5M4 13a8 8 0 0 0 14.3 4.6L20 15.5M20 20v-4.5h-4.5"/></svg>',
    fullscreen: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>',
    fit: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>',
    home: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11 12 4l8 7M6.5 9.5V20h11V9.5"/></svg>',
    chevL: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 6-6 6 6 6"/></svg>',
    chevR: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg>',
    chevD: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9.5 6 6 6-6"/></svg>',
    filter: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>',
    list: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/></svg>',
    external: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>',
    expand: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14.5 6-6 6 6"/></svg>',
    // ประเภทระบบตรวจวัด (ใช้ใน Concept B)
    type: {
      stack: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 20V9h4v11M11 20v-7h4v7M17 20v-5h3v5M3 20h18M7 6.5c0-1.5 1.5-1.5 1.5-3"/></svg>',
      water: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5s-6 6.6-6 10.6a6 6 0 0 0 12 0c0-4-6-10.6-6-10.6Z"/></svg>',
      gas:   '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="2"/><path d="M8 8a5.6 5.6 0 0 0 0 8M16 8a5.6 5.6 0 0 1 0 8M5.2 5.2a9.6 9.6 0 0 0 0 13.6M18.8 5.2a9.6 9.6 0 0 1 0 13.6"/></svg>',
      air:   '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9h11a3 3 0 1 0-3-3M3 15h15a3 3 0 1 1-3 3M3 12h7"/></svg>',
      siren: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18v-5a6 6 0 0 1 12 0v5M4 18h16v2H4zM12 3v2M4.2 6.2l1.4 1.4M19.8 6.2l-1.4 1.4"/></svg>',
      truck: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h11v10H3zM14 9h4l3 3.5V16h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>',
      dot:   '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/></svg>',
    },
  };
  function typeIcon(type) {
    const t = String(type || '').toUpperCase();
    if (/CEM/.test(t)) return 'stack';
    if (/OPMS|WQMS|WPMS|WATER/.test(t)) return 'water';
    if (/GAS|TOXIC/.test(t)) return 'gas';
    if (/AIR/.test(t)) return 'air';
    if (/EMERGENCY/.test(t)) return 'siren';
    if (/MOBILE/.test(t)) return 'truck';
    return 'dot';
  }
  function glyph(status, cls) { const i = el('span', 'g ' + (cls || '') + ' s-' + st(status)); i.innerHTML = SVG.glyph[st(status)]; return i; }
  function icon(name, cls) { const i = el('span', 'ico ' + (cls || '')); i.innerHTML = name.includes('.') ? SVG.type[name.split('.')[1]] : SVG[name]; return i; }
  function badge(status, text) { const b = el('span', 'badge s-' + st(status)); b.append(glyph(status), el('span', null, text || STATUS[st(status)].label)); return b; }
  function countsOf(list) { const c = Object.fromEntries(ORDER.map(k => [k, 0])); list.forEach(s => { c[st(s.status)]++; }); return c; }
  const worstOf = c => CLUSTER_ORDER.find(k => c[k]) || 'offline';

  // ---------- แผนที่ ----------
  function createMap(o) {
    const SPREAD_ZOOM = 14, MARKER = o.markerSize || 24, GAP = (o.markerSize || 24) + 4;
    const map = L.map(o.mapEl, {zoomControl: false, scrollWheelZoom: true, wheelPxPerZoomLevel: 90, zoomSnap: 0.5, zoomDelta: 0.5}).setView(HOME, 9);
    L.control.zoom({position: o.zoomPosition || 'bottomright', zoomInTitle: 'ซูมเข้า', zoomOutTitle: 'ซูมออก'}).addTo(map);
    if (o.scale) L.control.scale({position: 'bottomright', imperial: false}).addTo(map);
    map.attributionControl.setPrefix('<a href="https://leafletjs.com" title="Leaflet">Leaflet</a>');
    L.tileLayer(o.tiles, {maxZoom: 19, className: 'emcc-tiles', attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);

    const group = L.markerClusterGroup({
      animate: true, showCoverageOnHover: false, spiderfyOnMaxZoom: false, zoomToBoundsOnClick: true,
      disableClusteringAtZoom: SPREAD_ZOOM,
      maxClusterRadius: z => (z <= 8 ? 90 : z <= 10 ? 70 : z <= 11 ? 55 : z <= 12 ? 42 : 30),
      iconCreateFunction: c => { const counts = countsOf(c.getAllChildMarkers().map(m => m.station)); return o.clusterIcon(counts, c.getChildCount(), worstOf(counts)); },
    }).addTo(map);
    // สัดส่วนสถานะทุกค่าในกลุ่ม แสดงเมื่อชี้ (ข้อความคงที่ + ตัวเลข)
    group.on('clustermouseover', e => {
      const c = countsOf(e.layer.getAllChildMarkers().map(m => m.station));
      const rows = ORDER.filter(k => c[k]).map(k => '<li class="s-' + k + '"><span class="g s-' + k + '">' + SVG.glyph[k] + '</span>' + STATUS[k].label + '<b>' + c[k] + '</b></li>').join('');
      e.layer.bindTooltip('<div class="tip-h">' + e.layer.getChildCount() + ' สถานี</div><ul class="tip-list">' + rows + '</ul><div class="tip-f">คลิกเพื่อซูมเข้า</div>', {direction: 'top', className: 'emcc-tip', offset: [0, -14], opacity: 1}).openTooltip();
    });
    group.on('clustermouseout', e => e.layer.unbindTooltip());

    const markers = new Map();
    const state = {stations: [], generatedAt: '', receivedAt: 0, stale: false, loading: true, error: '', lastFetch: 0,
      filter: {q: '', city: '', type: '', status: new Set()}, activeId: null, hoverId: null, dim: null};

    const flagsOf = s => ({active: s.id === state.activeId, hover: s.id === state.hoverId, dim: state.dim ? state.dim(s) : false});
    function markerIcon(s, off, spec) {
      spec = spec || o.markerIcon(s, flagsOf(s));
      const [w, h] = spec.size, [dx, dy] = off || [0, 0];
      const anchor = spec.anchor || [w / 2, h / 2];
      return L.divIcon({className: 'emcc-marker ' + spec.className, html: spec.html, iconSize: [w, h], iconAnchor: [anchor[0] - dx, anchor[1] - dy]});
    }
    // อัปเดตไอคอนหมุดเฉพาะเมื่อเปลี่ยนจริง; ถ้าตำแหน่งเดิมและแนวคิดรองรับ (o.patchMarker) จะแก้ class บน element เดิม
    // แทนการสร้างใหม่ → สีเปลี่ยนแบบ transition ได้ ไม่กระพริบ (options.icon ยังอัปเดตไว้ใช้ตอน cluster สร้างหมุดใหม่)
    function applyIcon(m, off) {
      off = off || m.offset || [0, 0];
      const s = m.station, fl = flagsOf(s), spec = o.markerIcon(s, fl);
      const key = spec.className + '|' + spec.html + '|' + off[0] + ',' + off[1];
      if (m._emccKey === key) return;
      const ic = markerIcon(s, off, spec), elx = m.getElement();
      const sameOff = m._emccOff && m._emccOff[0] === off[0] && m._emccOff[1] === off[1];
      if (elx && m._emccKey && sameOff && o.patchMarker && o.patchMarker(elx, s, fl, m._emccStatus)) m.options.icon = ic;
      else m.setIcon(ic);
      m._emccKey = key; m._emccOff = off; m._emccStatus = st(s.status);
    }
    function setOffset(m, off) { if (m.offset && m.offset[0] === off[0] && m.offset[1] === off[1]) return; m.offset = off; applyIcon(m, off); }
    const repaint = id => { const m = markers.get(id); if (m) applyIcon(m); };

    // ---- กระจายหมุดที่ซ้อนกัน (ยกมาจากของเดิม) ----
    const leaders = L.layerGroup().addTo(map);
    function spread() {
      if (map.getZoom() < SPREAD_ZOOM) { leaders.clearLayers(); group.getLayers().forEach(m => setOffset(m, [0, 0])); return; }
      const list = group.getLayers().filter(m => m.getElement());
      const pts = list.map(m => map.latLngToLayerPoint(m.getLatLng()));
      const parent = list.map((_, i) => i);
      const find = i => (parent[i] === i ? i : (parent[i] = find(parent[i])));
      for (let i = 0; i < list.length; i++) for (let j = i + 1; j < list.length; j++) if (pts[i].distanceTo(pts[j]) < MARKER) parent[find(i)] = find(j);
      const groups = new Map();
      list.forEach((m, i) => { const r = find(i); if (!groups.has(r)) groups.set(r, []); groups.get(r).push(i); });
      leaders.clearLayers();
      for (const idx of groups.values()) {
        if (idx.length === 1) { setOffset(list[idx[0]], [0, 0]); continue; }
        const cx = idx.reduce((a, i) => a + pts[i].x, 0) / idx.length, cy = idx.reduce((a, i) => a + pts[i].y, 0) / idx.length;
        idx.sort((a, b) => RANK[st(list[b].station.status)] - RANK[st(list[a].station.status)] || String(list[a].station.id).localeCompare(String(list[b].station.id)));
        idx.forEach((i, k) => {
          const r = GAP * 0.56 * Math.sqrt(k + 0.6), a = k * 2.39996;
          const tx = cx + r * Math.cos(a), ty = cy + r * Math.sin(a);
          setOffset(list[i], [Math.round(tx - pts[i].x), Math.round(ty - pts[i].y)]);
          const real = list[i].getLatLng();
          leaders.addLayer(L.polyline([real, map.layerPointToLatLng(L.point(tx, ty))], {color: '#475569', weight: 1, opacity: .5, interactive: false}));
          leaders.addLayer(L.circleMarker(real, {radius: 2.5, color: '#475569', weight: 1, fillColor: '#fff', fillOpacity: 1, interactive: false}));
        });
      }
    }
    function fitAll(maxZoom) {
      if (!group.getLayers().length) return;
      const pad = o.safeArea ? o.safeArea() : {l: 0, r: 0, t: 0, b: 0};
      const opts = {paddingTopLeft: [pad.l + 30, pad.t + 30], paddingBottomRight: [pad.r + 30, pad.b + 30], maxZoom, animate: false};
      map.fitBounds(group.getBounds(), opts);
      spread();
    }

    // มุมมองเริ่มต้นแบบกรอบพื้นที่ (o.home = [[lat, lng], [lat, lng]]) พอดีทุกขนาดจอ เว้นที่ให้แผงที่ลอยทับ
    function goHome() {
      const pad = o.safeArea ? o.safeArea() : {l: 0, r: 0, t: 0, b: 0};
      map.fitBounds(o.home, {paddingTopLeft: [pad.l + 20, pad.t + 20], paddingBottomRight: [pad.r + 20, pad.b + 20], animate: false});
      spread();
    }

    // ---- ตัวกรอง ----
    const f = state.filter;
    function base() {
      const q = f.q.trim().toLocaleLowerCase();
      return state.stations.filter(s => (!q || (s.name + ' ' + s.owner).toLocaleLowerCase().includes(q)) && (!f.city || s.city === f.city) && (!f.type || s.type === f.type));
    }
    function visible() { const b = base(); return f.status.size ? b.filter(s => f.status.has(st(s.status))) : b; }
    const station = id => state.stations.find(s => s.id === id) || null;

    function render() {
      const vis = visible();
      const wanted = new Set();
      vis.forEach(s => {
        if (s.lat === null || s.lng === null) return;
        wanted.add(s.id);
        let m = markers.get(s.id);
        if (!m) {
          m = L.marker([s.lat, s.lng], {icon: markerIcon(s), title: '', keyboard: true, riseOnHover: true, alt: s.name || 'สถานีตรวจวัด'});
          m.station = s; applyIcon(m);
          m.on('click', () => api.select(m.station.id, {from: 'map'}));
          m.on('keypress', e => { if (e.originalEvent.key === 'Enter' || e.originalEvent.key === ' ') api.select(m.station.id, {from: 'map', focus: true}); });
          const tip = el('span', 'tip-name', m.station.name || 'ไม่ระบุชื่อสถานี');
          m.bindTooltip(tip, {direction: 'top', className: 'emcc-tip emcc-tip-name', offset: [0, -(o.markerSize || 24) / 2 - 2], opacity: 1});
          m.on('tooltipopen', () => { tip.textContent = m.station.name || 'ไม่ระบุชื่อสถานี'; });
          markers.set(s.id, m);
        } else { m.station = s; const ll = m.getLatLng(); if (ll.lat !== s.lat || ll.lng !== s.lng) m.setLatLng([s.lat, s.lng]); applyIcon(m); }
        if (!group.hasLayer(m)) group.addLayer(m);
      });
      for (const [id, m] of markers) { if (!wanted.has(id) && group.hasLayer(m)) group.removeLayer(m); if (!state.stations.some(s => s.id === id)) markers.delete(id); }
      group.refreshClusters();
      spread();
      if (state.activeId !== null && !wanted.has(state.activeId)) { /* สถานีถูกกรองออก: คงแผงไว้ได้ แต่ไม่มีหมุด */ }
      o.onRender && o.onRender(api);
    }

    // รับข้อมูลชุดใหม่ (จาก API หรือจากตัวจำลองในหน้า dev) แล้วเทียบกับชุดเดิม
    // ข้อมูลเหมือนเดิมทุกค่า → ไม่ render ใหม่เลย (ไม่มี animation); ต่างกัน → api.diff บอกว่าสถานีไหนเปลี่ยนอะไร
    function ingest(data) {
      state.generatedAt = data.generated_at; state.receivedAt = data.received_at || 0;
      state.stale = !!data.stale; state.error = ''; state.lastFetch = Date.now();
      const json = JSON.stringify(data.stations);
      if (json === state.json) { api.lastChange = {identical: true, at: Date.now()}; return; }
      const prev = new Map(state.stations.map(s => [s.id, s]));
      const status = new Map(), changed = new Set();
      if (prev.size) data.stations.forEach(s => {
        const p = prev.get(s.id); if (!p) return;
        if (st(p.status) !== st(s.status)) status.set(s.id, {from: st(p.status), to: st(s.status)});
        if (JSON.stringify(p) !== JSON.stringify(s)) changed.add(s.id);
      });
      state.stations = data.stations; state.json = json;
      api.diff = prev.size ? {prev, status, changed} : null;
      api.lastChange = {identical: false, at: Date.now(), changed: changed.size, status: status.size};
      o.onData && o.onData(api);
      render();
      if (!api.initialized && group.getLayers().length) { o.home ? goHome() : fitAll(12); api.initialized = true; }
      if (state.activeId !== null) { const s = station(state.activeId); s ? o.onSelect(s, api, {from: 'refresh'}) : api.clear(); }
      api.diff = null;
    }

    async function refresh(manual) {
      state.loading = true; o.onStatus && o.onStatus(api);
      try {
        const res = await fetch(o.url, {cache: 'no-store', headers: {'Accept': 'application/json'}});
        if (!res.ok) throw Error('unavailable');
        const data = await res.json();
        if (!Array.isArray(data.stations)) throw Error('invalid');
        ingest(data);
      } catch (_) {
        state.error = state.stations.length ? 'โหลดข้อมูลใหม่ไม่สำเร็จ กำลังแสดงข้อมูลเดิม' : 'ไม่สามารถโหลดข้อมูลสถานีได้ กรุณาลองใหม่ภายหลัง';
      }
      state.loading = false; o.onStatus && o.onStatus(api, manual);
    }

    const api = {
      map, group, state, markers, initialized: false, diff: null, lastChange: null, base, visible, station, render, refresh, fitAll,
      ingest(data) { ingest(data); o.onStatus && o.onStatus(api); },
      counts: list => countsOf(list || base()),
      setFilter(k, v) { if (k === 'status') f.status = v instanceof Set ? v : new Set(v ? [v] : []); else f[k] = v; render(); },
      toggleStatus(k) { f.status.has(k) ? f.status.delete(k) : f.status.add(k); render(); },
      resetFilters() { f.q = ''; f.city = ''; f.type = ''; f.status = new Set(); render(); },
      activeFilterCount: () => (f.q.trim() ? 1 : 0) + (f.city ? 1 : 0) + (f.type ? 1 : 0) + (f.status.size ? 1 : 0),
      select(id, opt = {}) {
        const s = station(id); if (!s) return;
        const prev = state.activeId; state.activeId = id;
        if (prev !== null && prev !== id) repaint(prev);
        repaint(id);
        o.onSelect(s, api, opt);
        const m = markers.get(id);
        if (m && group.hasLayer(m) && opt.from !== 'map') {
          // มาจากรายการ: ถ้าหมุดอยู่ในกลุ่มให้ซูมพอให้เห็น ไม่งั้นเลื่อนแผนที่อย่างเดียว (คงระดับซูม)
          if (group.getVisibleParent(m) !== m) group.zoomToShowLayer(m, () => { spread(); api.reveal(id); });
          else api.reveal(id);
        } else if (m) api.reveal(id);
      },
      reveal(id) {
        const m = markers.get(id); if (!m || !m.getElement()) return;
        const pad = o.safeArea ? o.safeArea() : {l: 0, r: 0, t: 0, b: 0};
        map.panInside(m.getLatLng(), {paddingTopLeft: [pad.l + 48, pad.t + 48], paddingBottomRight: [pad.r + 48, pad.b + 48]});
      },
      clear() { const prev = state.activeId; if (prev === null) return; state.activeId = null; repaint(prev); o.onSelect(null, api, {}); },
      hover(id) { const prev = state.hoverId; state.hoverId = id; if (prev) repaint(prev); if (id) { repaint(id); const m = markers.get(id); m && m.setZIndexOffset(1000); } },
      setDim(fn) { state.dim = fn; render(); },
      home() { api.clear(); o.home ? goHome() : map.setView(HOME, 9); },
      async fullscreen(target) { try { document.fullscreenElement ? await document.exitFullscreen() : await target.requestFullscreen(); } catch (_) { /* ไม่รองรับ */ } },
    };

    // ขนาดคอนเทนเนอร์เปลี่ยน (แผงเปิด/ปิด, เต็มจอ, หมุนจอ) → ให้ Leaflet คำนวณใหม่
    let raf = 0;
    new ResizeObserver(() => { cancelAnimationFrame(raf); raf = requestAnimationFrame(() => map.invalidateSize({pan: false})); }).observe(o.mapEl);
    map.on('click', () => api.clear());
    map.on('moveend', spread);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && state.activeId !== null && !e.target.closest('input,select')) api.clear(); });
    refresh();
    const every = Math.max(30, Number(o.refreshSeconds) || 300) * 1000;
    if (!o.noAutoRefresh) setInterval(() => refresh(false), every);
    // กลับมาที่แท็บหลังพักไว้นานเกินรอบ (เบราว์เซอร์อาจหน่วง timer ของแท็บที่ซ่อน) → ดึงใหม่ทันที
    document.addEventListener('visibilitychange', () => { if (!o.noAutoRefresh && !document.hidden && !state.loading && Date.now() - state.lastFetch >= every) refresh(false); });
    window.EMCCProto = api; // ใช้กับสคริปต์จับภาพหน้าจอ/ทดสอบ
    return api;
  }

  // ---------- ส่วนประกอบที่ใช้ร่วม ----------
  function fillSelect(select, values, allLabel) {
    const old = select.value;
    select.replaceChildren(new Option(allLabel, ''));
    [...new Set(values.filter(Boolean))].sort((a, b) => a.localeCompare(b, 'th')).forEach(v => select.add(new Option(v, v)));
    select.value = [...select.options].some(x => x.value === old) ? old : '';
  }
  // ความสดของข้อมูลจาก API (เวลาที่ API สร้างข้อมูล + ธง stale จากเซิร์ฟเวอร์)
  function freshness(api) {
    const s = api.state;
    if (s.error && !s.stations.length) return {key: 'error', label: 'โหลดข้อมูลไม่สำเร็จ'};
    if (s.stale || s.error) return {key: 'stale', label: 'ข้อมูลสำรอง อาจไม่เป็นปัจจุบัน'};
    const age = ageMinutes(s.generatedAt);
    if (age === null) return {key: 'unknown', label: 'ไม่ทราบเวลาข้อมูล'};
    if (age > 120) return {key: 'stale', label: 'ข้อมูลไม่ได้อัปเดต ' + timeAgo(s.generatedAt)};
    return {key: 'fresh', label: 'อัปเดต ' + timeAgo(s.generatedAt)};
  }
  // แถบเทียบเกณฑ์: ราง = 0–100% ของเกณฑ์, เกินเกณฑ์เต็มราง
  function thresholdBar(p) {
    const bar = el('span', 'tbar s-' + p.status);
    bar.setAttribute('aria-hidden', 'true');
    const fill = el('i');
    fill.style.width = Math.max(2, Math.min(100, p.pct)) + '%';
    bar.append(fill);
    return bar;
  }
  // เนื้อหาแท็บข้อมูลสถานี (label-value)
  function infoList(s, cls) {
    const dl = el('dl', cls || 'kv');
    const row = (k, v, mono) => { const d = el('div', 'kv-row'); d.append(el('dt', null, k), el('dd', mono ? 'mono' : null, v || 'ไม่มีข้อมูล')); if (!v) d.classList.add('is-empty'); dl.append(d); };
    row('ชื่อสถานี', s.name); row('ผู้ประกอบการ', clean(s.owner)); row('ระบบตรวจวัด', s.type);
    row('พื้นที่', clean(s.location)); row('จังหวัด', clean(s.city)); row('รหัสสถานี', s.id, true);
    row('สถานะ', STATUS[st(s.status)].label); row('ข้อมูลล่าสุด', fmtDate(s.datetime));
    row('พิกัด', s.lat !== null && s.lng !== null ? s.lat.toFixed(5) + ', ' + s.lng.toFixed(5) : '', true);
    return dl;
  }
  function mapsLink(s, cls) {
    if (s.lat === null || s.lng === null) return null;
    const a = el('a', cls || 'btn btn-ghost');
    a.href = 'https://www.google.com/maps/search/?api=1&query=' + s.lat + ',' + s.lng;
    a.target = '_blank'; a.rel = 'noopener noreferrer';
    a.append(icon('external'), el('span', null, 'เปิดพิกัดใน Google Maps'));
    return a;
  }
  // แท็บแบบเข้าถึงได้ (role=tablist) คืน {tabs, panes, select}
  function tabs(defs, current, onChange) {
    const bar = el('div', 'tabs'); bar.setAttribute('role', 'tablist');
    const panes = {};
    defs.forEach(([key, label, count]) => {
      const b = el('button', 'tab'); b.type = 'button'; b.setAttribute('role', 'tab'); b.dataset.tab = key; b.id = 'tab-' + key; b.setAttribute('aria-controls', 'pane-' + key);
      b.append(el('span', null, label)); if (count !== undefined && count !== null) b.append(el('span', 'tab-count', String(count)));
      bar.append(b);
      const p = el('section', 'pane'); p.id = 'pane-' + key; p.setAttribute('role', 'tabpanel'); p.setAttribute('aria-labelledby', b.id); panes[key] = p;
    });
    const select = key => { bar.querySelectorAll('[role=tab]').forEach(b => { const on = b.dataset.tab === key; b.setAttribute('aria-selected', String(on)); b.tabIndex = on ? 0 : -1; }); Object.entries(panes).forEach(([k, p]) => { p.hidden = k !== key; }); onChange && onChange(key); };
    bar.addEventListener('click', e => { const b = e.target.closest('[role=tab]'); if (b) select(b.dataset.tab); });
    bar.addEventListener('keydown', e => { if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return; const keys = defs.map(d => d[0]); const cur = keys.indexOf(bar.querySelector('[aria-selected=true]').dataset.tab); const next = keys[(cur + (e.key === 'ArrowRight' ? 1 : keys.length - 1)) % keys.length]; select(next); bar.querySelector('[data-tab="' + next + '"]').focus(); });
    select(current in panes ? current : defs[0][0]);
    return {bar, panes, select};
  }
  const stopMapEvents = (...els) => els.forEach(x => { if (x) { L.DomEvent.disableScrollPropagation(x); L.DomEvent.disableClickPropagation(x); } });
  const mq = q => window.matchMedia(q).matches;
  // แท็บเล็ต: ซ่อนแผงซ้ายชั่วคราวเมื่อเปิดแผงรายละเอียด เพื่อให้ยังเห็นแผนที่ แล้วคืนเมื่อปิด
  function autoHideSide(app, cls, open) {
    if (open && mq('(min-width: 761px) and (max-width: 1100px)') && !app.classList.contains(cls)) { app.classList.add(cls); app.dataset.autoHid = '1'; }
    else if (!open && app.dataset.autoHid) { app.classList.remove(cls); delete app.dataset.autoHid; }
  }

  window.EMCC = {STATUS, ORDER, RANK, st, clean, fmtDate, fmtTime, fmtNum, timeAgo, ageMinutes, chem, param, stationSummary, el, SVG, glyph, icon, badge, typeIcon,
    countsOf, worstOf, createMap, fillSelect, freshness, thresholdBar, infoList, mapsLink, tabs, stopMapEvents, mq, autoHideSide};
})();
