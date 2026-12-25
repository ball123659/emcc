/* EMCC — หน้าบ้าน (JavaScript ล้วน ไม่ต้อง build) */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ===== ความยินยอมคุกกี้ =====
     emcc.consent = { v: 1, prefs: true|false, at: 'YYYY-MM-DD' }
     prefs = อนุญาตให้จำโหมดสี / การปิดป๊อปอัป (คุกกี้การตั้งค่า) */
  var CONSENT_KEY = 'emcc.consent';
  var PREF_KEYS = ['emcc.site.theme', 'emcc.popup.skip'];
  function readConsent() {
    try { var c = JSON.parse(localStorage.getItem(CONSENT_KEY) || 'null'); return c && c.v === 1 ? c : null; } catch (e) { return null; }
  }
  function prefsAllowed() { var c = readConsent(); return !!(c && c.prefs); }
  function saveConsent(prefs) {
    try {
      localStorage.setItem(CONSENT_KEY, JSON.stringify({ v: 1, prefs: !!prefs, at: new Date().toISOString().slice(0, 10) }));
      if (!prefs) PREF_KEYS.forEach(function (k) { localStorage.removeItem(k); });
    } catch (e) { /* เบราว์เซอร์ปิด storage */ }
  }

  (function () {
    var banner = $('[data-cookie-banner]');
    var modal = $('[data-cookie-modal]');
    if (!banner || !modal) return;
    var pref = $('[data-cookie-pref]', modal);
    var opener = null;

    function hideBanner() { banner.classList.remove('show'); setTimeout(function () { banner.hidden = true; }, 300); }
    function openModal() {
      opener = document.activeElement;
      pref.checked = readConsent() ? prefsAllowed() : true;
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      pref.focus();
    }
    function closeModal() {
      if (modal.hidden) return;
      modal.hidden = true;
      document.body.style.overflow = '';
      if (opener && opener.focus) opener.focus();
    }
    function decide(prefs) {
      var first = !readConsent();
      saveConsent(prefs); hideBanner(); closeModal();
      if (first) document.dispatchEvent(new CustomEvent('emcc:consent'));
    }

    if (!readConsent()) {
      banner.hidden = false;
      requestAnimationFrame(function () { banner.classList.add('show'); });
    }
    $('[data-cookie-accept]', banner).addEventListener('click', function () { decide(true); });
    $('[data-cookie-necessary]', banner).addEventListener('click', function () { decide(false); });
    $('[data-cookie-open]', banner).addEventListener('click', openModal);
    $$('[data-cookie-settings]').forEach(function (b) { b.addEventListener('click', openModal); });
    $$('[data-cookie-close]', modal).forEach(function (b) { b.addEventListener('click', closeModal); });
    $('[data-cookie-save]', modal).addEventListener('click', function () { decide(pref.checked); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
  })();

  /* ===== เมนูมือถือ ===== */
  (function () {
    var drawer = $('#drawer');
    var toggle = $('[data-drawer-toggle]');
    var backdrop = $('.drawer-backdrop');
    if (!drawer || !toggle) return;

    function open() {
      drawer.removeAttribute('inert');
      drawer.classList.add('open');
      backdrop.classList.add('open');
      toggle.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      var first = $('a, button', drawer);
      if (first) first.focus();
    }
    function close() {
      if (!drawer.classList.contains('open')) return;
      drawer.classList.remove('open');
      backdrop.classList.remove('open');
      drawer.setAttribute('inert', '');
      toggle.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      toggle.focus();
    }

    toggle.addEventListener('click', function () { drawer.classList.contains('open') ? close() : open(); });
    $$('[data-drawer-close]').forEach(function (el) { el.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.addEventListener('resize', function () { if (window.innerWidth > 1060) close(); });
  })();

  /* ===== เมนูลอยบนสไลด์ (หน้าแรก): เลื่อนลงแล้วเปลี่ยนเป็นพื้นขาว ===== */
  (function () {
    var header = $('[data-header]');
    if (!header || !document.body.classList.contains('has-hero')) return;
    var onScroll = function () { header.classList.toggle('scrolled', window.scrollY > 40); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  })();

  /* ===== สไลด์โชว์: crossfade + ซูมช้า, สไลด์แรกเป็นตัวอักษรเคลื่อนไหว ===== */
  (function () {
    var root = $('[data-slideshow]');
    if (!root) return;
    var slides = $$('.slide', $('[data-track]', root));
    var dots = $$('.slide-dot', root);
    var bar = $('[data-progress]', root);
    if (slides.length < 2) return;

    var DEFAULT_DELAY = 6000;
    var current = 0;
    var timer = null;
    var started = 0;
    var raf = null;
    var delay = DEFAULT_DELAY;

    function goTo(i) {
      var prev = slides[current];
      current = (i + slides.length) % slides.length;
      var next = slides[current];
      if (prev !== next) {
        slides.forEach(function (s) { s.classList.remove('is-leaving'); });
        prev.classList.remove('is-active');
        prev.classList.add('is-leaving');
        setTimeout(function () { prev.classList.remove('is-leaving'); }, 1200);
        // เริ่ม animation ใหม่ทุกครั้งที่กลับมาที่สไลด์นี้
        next.classList.remove('is-active');
        void next.offsetWidth;
        next.classList.add('is-active');
      }
      slides.forEach(function (s, idx) {
        var on = idx === current;
        s.setAttribute('aria-hidden', on ? 'false' : 'true');
        if (s.tagName === 'A') s.tabIndex = on ? 0 : -1;
        var img = s.querySelector('img[loading="lazy"]');
        if (img && Math.abs(idx - current) <= 1) img.loading = 'eager';
      });
      dots.forEach(function (d, idx) {
        d.classList.toggle('active', idx === current);
        if (idx === current) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
      });
      delay = parseInt(next.getAttribute('data-duration'), 10) || DEFAULT_DELAY;
      restart();
    }
    function tick() {
      if (!bar) return;
      bar.style.width = Math.min(100, (Date.now() - started) / delay * 100) + '%';
      raf = window.requestAnimationFrame(tick);
    }
    function stop() {
      clearTimeout(timer); timer = null;
      if (raf) window.cancelAnimationFrame(raf);
      raf = null;
    }
    function restart() {
      stop();
      if (reduceMotion || document.hidden) { if (bar) bar.style.width = '0%'; return; }
      started = Date.now();
      timer = setTimeout(function () { goTo(current + 1); }, delay);
      tick();
    }

    $('[data-next]', root).addEventListener('click', function () { goTo(current + 1); });
    $('[data-prev]', root).addEventListener('click', function () { goTo(current - 1); });
    dots.forEach(function (d, i) { d.addEventListener('click', function () { goTo(i); }); });

    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', restart);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', restart);
    document.addEventListener('visibilitychange', restart);
    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') goTo(current + 1);
      if (e.key === 'ArrowLeft') goTo(current - 1);
    });

    var startX = 0;
    root.addEventListener('touchstart', function (e) { startX = e.changedTouches[0].screenX; stop(); }, { passive: true });
    root.addEventListener('touchend', function (e) {
      var dx = e.changedTouches[0].screenX - startX;
      if (Math.abs(dx) > 50) goTo(dx < 0 ? current + 1 : current - 1); else restart();
    }, { passive: true });

    delay = parseInt(slides[0].getAttribute('data-duration'), 10) || DEFAULT_DELAY;
    restart();
  })();

  /* ===== Popup: แสดงทีละอันตามลำดับ, "ไม่ต้องแสดงอีกวันนี้" เก็บใน localStorage ===== */
  (function () {
    var layer = $('[data-popups]');
    if (!layer) return;
    var KEY = 'emcc.popup.skip';
    var today = new Date();
    today = today.getFullYear() + '-' + (today.getMonth() + 1) + '-' + today.getDate();
    var popups = $$('[data-popup]', layer);
    var skipped = [];

    try {
      var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (saved && saved.date === today && Array.isArray(saved.ids)) skipped = saved.ids.map(String);
    } catch (e) { /* localStorage ใช้ไม่ได้ — แสดงตามปกติ */ }

    var queue = popups.filter(function (p) { return skipped.indexOf(p.getAttribute('data-popup')) === -1; });
    if (!queue.length) return;

    var index = -1;
    var lastFocus = document.activeElement;

    function remember() {
      try {
        var ids = skipped.concat(popups.map(function (p) { return p.getAttribute('data-popup'); }));
        if (!prefsAllowed()) return; // ไม่ได้อนุญาตคุกกี้การตั้งค่า: ไม่จำ (ปิดได้เฉพาะครั้งนี้)
        localStorage.setItem(KEY, JSON.stringify({ date: today, ids: ids.filter(function (v, i) { return ids.indexOf(v) === i; }) }));
      } catch (e) { /* ignore */ }
    }
    function show(i) {
      queue.forEach(function (p) { p.hidden = true; });
      index = i;
      if (index >= queue.length) {
        layer.hidden = true;
        document.body.style.overflow = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
        return;
      }
      layer.hidden = false;
      document.body.style.overflow = 'hidden';
      queue[index].hidden = false;
      var btn = $('.popup-close', queue[index]);
      if (btn) btn.focus();
    }
    function next() {
      var skip = $('[data-popup-skip]', queue[index]);
      if (skip && skip.checked) { remember(); show(queue.length); return; }
      show(index + 1);
    }

    $$('[data-popup-close]', layer).forEach(function (el) { el.addEventListener('click', next); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !layer.hidden) next(); });
    // ติ๊กอันใดอันหนึ่ง = ติ๊กทุกอัน (ข้อความเดียวกัน "ไม่ต้องแสดงอีกวันนี้")
    $$('[data-popup-skip]', layer).forEach(function (cb) {
      cb.addEventListener('change', function () {
        $$('[data-popup-skip]', layer).forEach(function (o) { o.checked = cb.checked; });
      });
    });

    // หน่วงให้ผู้เข้าชมเห็นสไลด์แรกก่อน แล้วจึงแสดง popup
    // ถ้ายังไม่ได้ตอบแถบคุกกี้ รอให้ตอบก่อน (ไม่ให้ขึ้นซ้อนกัน 2 อย่าง) แล้วค่อยแสดง popup
    var start = function (delay) { setTimeout(function () { show(0); }, reduceMotion ? 0 : delay); };
    if (readConsent()) start(2500);
    else document.addEventListener('emcc:consent', function () { start(600); }, { once: true });
  })();

  /* ===== ดาวน์โหลด: กรองตามหมวดและค้นหา ===== */
  (function () {
    var rows = $$('.dl-row[data-cat]');
    var tabs = $$('.dl-tabs button');
    var search = $('[data-dl-search]');
    var count = $('[data-dl-count]');
    var empty = $('[data-dl-empty]');
    if (!rows.length) return;
    var cat = 'all';

    function apply() {
      var q = (search ? search.value : '').trim().toLowerCase();
      var shown = 0;
      rows.forEach(function (r) {
        var ok = (cat === 'all' || r.getAttribute('data-cat') === cat) && (!q || r.getAttribute('data-name').indexOf(q) !== -1);
        r.hidden = !ok;
        if (ok) shown++;
      });
      if (count) count.textContent = count.getAttribute('data-template').replace('{n}', shown.toLocaleString());
      if (empty) empty.hidden = shown !== 0;
    }

    tabs.forEach(function (b) {
      b.addEventListener('click', function () {
        cat = b.getAttribute('data-cat');
        tabs.forEach(function (x) {
          x.classList.toggle('active', x === b);
          x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
        });
        apply();
      });
    });
    if (search) search.addEventListener('input', apply);
  })();

  /* ===== คัดลอกลิงก์ ===== */
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () {
        btn.classList.add('copied');
        btn.setAttribute('title', btn.getAttribute('data-copied'));
        setTimeout(function () { btn.classList.remove('copied'); }, 2000);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, function () { window.prompt('', text); });
      } else {
        window.prompt('', text);
      }
    });
  });

  /* ===== Lightbox รูป gallery ===== */
  (function () {
    var links = $$('[data-lightbox]');
    if (!links.length) return;
    var box = null;
    var opener = null;

    function close() {
      if (!box) return;
      box.remove();
      box = null;
      document.body.style.overflow = '';
      if (opener) opener.focus();
    }

    links.forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        opener = a;
        box = document.createElement('div');
        box.className = 'lightbox';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        var fig = document.createElement('figure');
        fig.style.margin = '0';
        var img = document.createElement('img');
        img.src = a.getAttribute('href');
        img.alt = (a.querySelector('img') || {}).alt || '';
        fig.appendChild(img);
        if (a.getAttribute('data-caption')) {
          var p = document.createElement('p');
          p.textContent = a.getAttribute('data-caption');
          fig.appendChild(p);
        }
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = '✕';
        btn.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Close' : 'ปิด');
        btn.addEventListener('click', close);
        box.addEventListener('click', function (ev) { if (ev.target === box) close(); });
        box.appendChild(fig);
        box.appendChild(btn);
        document.body.appendChild(box);
        document.body.style.overflow = 'hidden';
        btn.focus();
      });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  })();

  /* ===== ค่อย ๆ โผล่ขึ้นตอนเลื่อนถึง (เฉพาะเมื่อมี JS และไม่ได้ปิด animation) ===== */
  (function () {
    var sel = '.section-title, .section-head, .quick-card, .news-lead, .news-card, .article-card, .featured, .list-item, .dl-row:not(.dl-head), .ab-point, .ab-orbit, .ab-sys, .stat, .contact-card, .aside-card, .gallery figure, .attach-item, .contact-block, .contact-map-wrap, .nf-latest';
    var items = $$(sel);
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) return;
    items.forEach(function (el) {
      var siblings = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
      el.classList.add('reveal');
      el.style.setProperty('--d', Math.min(siblings, 8) * 70 + 'ms');
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  })();

  /* ===== ตัวเลขวิ่งขึ้น (ใช้กับ [data-count]) ===== */
  (function () {
    var nums = $$('[data-count]');
    if (!nums.length) return;
    var fmt = function (n) { return Math.round(n).toLocaleString(); };
    if (reduceMotion || !('IntersectionObserver' in window)) return;
    nums.forEach(function (el) { el.textContent = '0'; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        io.unobserve(e.target);
        var el = e.target, target = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 1600;
        (function step(ts) {
          if (t0 === null) t0 = ts;
          var p = Math.min(1, (ts - t0) / dur);
          el.textContent = fmt(target * (1 - Math.pow(1 - p, 3)));
          if (p < 1) window.requestAnimationFrame(step);
        })(performance.now());
      });
    }, { threshold: 0.4 });
    nums.forEach(function (el) { io.observe(el); });
  })();

  /* ===== รูปค่อย ๆ ชัดขึ้นเมื่อโหลดเสร็จ ===== */
  $$('main img').forEach(function (img) {
    if (img.complete && img.naturalWidth) return;
    img.classList.add('fade-img');
    var done = function () { img.classList.add('loaded'); };
    img.addEventListener('load', done);
    img.addEventListener('error', done);
  });

  /* ===== ช่องค้นหาทั้งเว็บ ===== */
  (function () {
    var box = $('[data-search]');
    if (!box) return;
    var input = $('input', box);
    var opener = null;
    function open() {
      opener = document.activeElement;
      box.hidden = false;
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(function () { box.classList.add('open'); input.focus(); });
    }
    function close() {
      if (box.hidden) return;
      box.classList.remove('open');
      box.hidden = true;
      document.body.style.overflow = '';
      if (opener && opener.focus) opener.focus();
    }
    $$('[data-search-open]').forEach(function (b) { b.addEventListener('click', open); });
    $$('[data-search-close]', box).forEach(function (b) { b.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
      if (e.key === '/' && box.hidden && !/input|textarea|select/i.test((document.activeElement || {}).tagName || '')) { e.preventDefault(); open(); }
    });
  })();

  /* ===== ปุ่มกลับขึ้นด้านบน + แถบความคืบหน้าการอ่าน ===== */
  (function () {
    var btn = $('[data-to-top]');
    var ring = $('[data-to-top-ring]');
    var bar = $('[data-read-progress]');
    var article = $('[data-article]');
    var C = 2 * Math.PI * 21;
    if (ring) { ring.style.strokeDasharray = C; ring.style.strokeDashoffset = C; }
    var ticking = false;
    function update() {
      ticking = false;
      var doc = document.documentElement;
      var max = doc.scrollHeight - window.innerHeight;
      var p = max > 0 ? Math.min(1, window.scrollY / max) : 0;
      if (btn) btn.classList.toggle('show', window.scrollY > 500);
      if (ring) ring.style.strokeDashoffset = C * (1 - p);
      if (bar && article) {
        var r = article.getBoundingClientRect();
        var total = r.height - window.innerHeight * 0.6;
        var q = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 1;
        bar.style.transform = 'scaleX(' + q + ')';
      }
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', update);
    update();
    if (btn) btn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }); });
  })();

  /* ===== ดาวน์โหลด: เรียงลำดับ ===== */
  (function () {
    var select = $('[data-dl-sort]');
    var table = $('.dl-table');
    if (!select || !table) return;
    var rows = $$('.dl-row[data-cat]', table);
    var original = rows.slice();
    var empty = $('[data-dl-empty]', table);
    select.addEventListener('change', function () {
      var v = select.value;
      var sorted = v === 'default' ? original.slice() : rows.slice().sort(function (a, b) {
        if (v === 'date') return (b.getAttribute('data-date') || '').localeCompare(a.getAttribute('data-date') || '');
        if (v === 'count') return (parseInt(b.getAttribute('data-hits'), 10) || 0) - (parseInt(a.getAttribute('data-hits'), 10) || 0);
        return (a.getAttribute('data-title') || '').localeCompare(b.getAttribute('data-title') || '', document.documentElement.lang);
      });
      sorted.forEach(function (r) { table.insertBefore(r, empty); });
    });
  })();

  /* ===== โหมดสี: สว่าง → มืด → ตามเครื่อง (จำไว้ใน localStorage) ===== */
  (function () {
    var root = document.documentElement;
    var btn = $('[data-theme-toggle]');
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var labels = {};
    try { labels = JSON.parse(btn ? btn.getAttribute('data-labels') : '{}'); } catch (e) { /* ignore */ }

    function pref() { return root.getAttribute('data-theme-pref') || 'system'; }
    function apply(p) {
      root.setAttribute('data-theme-pref', p);
      root.classList.toggle('dark', p === 'dark' || (p === 'system' && !!mq && mq.matches));
      if (btn) {
        var text = labels[p] || p;
        btn.setAttribute('title', text);
        btn.setAttribute('aria-label', text);
        var label = btn.querySelector('[data-theme-label]');
        if (label) label.textContent = text;
      }
    }
    function syncMap() {
      var frame = document.querySelector('.map-frame');
      if (frame && frame.contentWindow) frame.contentWindow.postMessage({ type: 'emcc-theme', dark: root.classList.contains('dark'), pref: pref() }, location.origin);

    }
    new MutationObserver(syncMap).observe(root, { attributes: true, attributeFilter: ['class', 'data-theme-pref'] });
    var frame = document.querySelector('.map-frame');
    if (frame) frame.addEventListener('load', syncMap);
    window.addEventListener('message', function (event) {
      if (event.origin !== location.origin || !frame || event.source !== frame.contentWindow || !event.data || event.data.type !== 'emcc-set-theme') return;
      var next = event.data.pref;
      if (['light', 'dark', 'system'].indexOf(next) === -1) return;
      try { if (prefsAllowed()) localStorage.setItem('emcc.site.theme', next); } catch (e) { /* session only */ }
      apply(next);
    });
    apply(pref());
    syncMap();
    if (btn) {
      btn.addEventListener('click', function () {
        // จาก "ตามเครื่อง" → สลับไปโหมดตรงข้ามกับที่เห็นอยู่ จะได้เห็นผลทันที
        var cur = pref();
        var next = cur === 'system' ? (root.classList.contains('dark') ? 'light' : 'dark') : (cur === 'light' ? 'dark' : 'system');
        // จำโหมดสีเฉพาะเมื่ออนุญาตคุกกี้การตั้งค่า (ไม่อนุญาต = ใช้ได้เฉพาะหน้านี้)
        try { if (prefsAllowed()) localStorage.setItem('emcc.site.theme', next); } catch (e) { /* ใช้ได้เฉพาะหน้านี้ */ }
        apply(next);
      });
    }
    if (mq) {
      var onChange = function () { if (pref() === 'system') apply('system'); };
      if (mq.addEventListener) mq.addEventListener('change', onChange); else if (mq.addListener) mq.addListener(onChange);
    }
  })();

  /* ===== เปลี่ยนหน้าแบบนุ่มนวล: กดลิงก์ในเว็บ → เนื้อหาจางออก → ไปหน้าใหม่ (หน้าใหม่ค่อย ๆ จางเข้า) ===== */
  (function () {
    if (reduceMotion) return;
    var LEAVE_MS = 150;

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-lightbox')) return;
      var url;
      try { url = new URL(a.href, location.href); } catch (err) { return; }
      if (url.origin !== location.origin) return;
      // ข้ามลิงก์ในหน้าเดียวกัน (#...), ไฟล์ดาวน์โหลด, รูปและหลังบ้าน
      if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
      if (/\/(downloads|news\/attachments|media|backend)\//.test(url.pathname) || /\/backend$/.test(url.pathname)) return;
      e.preventDefault();
      document.body.classList.add('page-leaving');
      setTimeout(function () { location.href = url.href; }, LEAVE_MS);
    });

    // กดย้อนกลับแล้วเบราว์เซอร์ดึงหน้าเดิมจาก cache → เอาสถานะจางออกออก
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) document.body.classList.remove('page-leaving');
    });
  })();

  /* ===== หน้าเกี่ยวกับ: เส้นการเดินทางของข้อมูลค่อย ๆ เติมเมื่อเลื่อนถึง ===== */
  (function () {
    var flow = $('[data-flow]');
    if (!flow) return;
    if (reduceMotion || !('IntersectionObserver' in window)) { flow.classList.add('in'); flow.style.setProperty('--p', 1); return; }
    var io = new IntersectionObserver(function (entries) {
      if (!entries[0].isIntersecting) return;
      io.disconnect();
      flow.classList.add('in');
      requestAnimationFrame(function () { flow.style.setProperty('--p', 1); });
    }, { threshold: 0.35 });
    io.observe(flow);
  })();
})();
