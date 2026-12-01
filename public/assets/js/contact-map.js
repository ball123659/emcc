/* แผนที่หน้าติดต่อเรา (Leaflet + OpenStreetMap) */
(function () {
  'use strict';
  var el = document.getElementById('contactMap');
  if (!el || !window.L) return;

  var lat = parseFloat(el.getAttribute('data-lat'));
  var lng = parseFloat(el.getAttribute('data-lng'));
  var map = L.map(el, { scrollWheelZoom: false, zoomControl: false, attributionControl: true }).setView([lat, lng], 15);
  L.control.zoom({ position: 'bottomright' }).addTo(map);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
  }).addTo(map);

  var icon = L.divIcon({
    className: 'emcc-marker',
    html: '<span class="emcc-marker-pulse"></span><span class="emcc-marker-pin"></span>',
    iconSize: [44, 54],
    iconAnchor: [22, 50],
    popupAnchor: [0, -46]
  });
  var title = document.createElement('strong');
  title.textContent = el.getAttribute('data-title');
  L.marker([lat, lng], { icon: icon, title: el.getAttribute('data-title') }).addTo(map).bindPopup(title);

  // หมุดอยู่ตรงกลางพื้นที่ที่มองเห็น (เว้นการ์ดด้านซ้ายบน)
  map.panBy([-60, -30], { animate: false });

  // คลิกแผนที่ก่อนจึงเลื่อนลูกกลิ้งซูมได้ (กันเลื่อนหน้าแล้วติดแผนที่)
  map.once('focus click', function () { map.scrollWheelZoom.enable(); });

  // คำแนะนำเล็ก ๆ
  var hint = document.createElement('div');
  hint.className = 'contact-map-hint';
  hint.textContent = el.getAttribute('data-hint');
  el.appendChild(hint);
  map.once('click movestart', function () { hint.classList.add('hide'); });

  window.addEventListener('resize', function () { map.invalidateSize(); });
})();
