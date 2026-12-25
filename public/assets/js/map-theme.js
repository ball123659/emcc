(function () {
  'use strict';
  var root = document.documentElement;
  var settings = document.querySelector('[data-map-settings]');
  var media = window.matchMedia('(prefers-color-scheme: dark)');
  var preference = 'system';

  function apply(pref) {
    if (['light', 'dark', 'system'].indexOf(pref) === -1) return;
    preference = pref;
    root.classList.toggle('dark', pref === 'dark' || (pref === 'system' && media.matches));
    document.querySelectorAll('[data-map-theme]').forEach(function (button) {
      button.setAttribute('aria-pressed', String(button.getAttribute('data-map-theme') === pref));
    });
  }
  try { apply(localStorage.getItem('emcc.site.theme') || 'system'); } catch (e) { apply('system'); }
  window.addEventListener('message', function (event) {
    if (event.origin !== location.origin || event.source !== window.parent || !event.data || event.data.type !== 'emcc-theme') return;
    apply(event.data.pref);
  });
  document.addEventListener('click', function (event) { if (settings && !settings.contains(event.target)) settings.open = false; });
  document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && settings && settings.open) { settings.open = false; settings.querySelector('summary').focus(); } });
  document.querySelectorAll('[data-map-theme]').forEach(function (button) {
    button.addEventListener('click', function () {
      var pref = button.getAttribute('data-map-theme');
      apply(pref);
      if (window.parent !== window) window.parent.postMessage({ type: 'emcc-set-theme', pref: pref }, location.origin);
    });
  });
  if (media.addEventListener) media.addEventListener('change', function () { if (preference === 'system') apply('system'); });
  else if (media.addListener) media.addListener(function () { if (preference === 'system') apply('system'); });
})();
