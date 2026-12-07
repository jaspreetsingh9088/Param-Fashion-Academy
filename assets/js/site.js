/* Param Fashion Academy – small site script: mobile menu, hero rotation, gallery filter */
(function () {
  'use strict';
  // Mobile menu
  var btn = document.querySelector('.menu-btn'), menu = document.getElementById('menu');
  if (btn && menu) {
    btn.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.classList.contains('open')) { menu.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
    });
  }

  // Hero: cycle real photos through the three slots
  var stage = document.querySelector('[data-rotate]');
  var pool = document.getElementById('hero-pool');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (stage && pool && !reduce) {
    var slots = stage.querySelectorAll('.slot');
    var extra = Array.prototype.slice.call(pool.content.querySelectorAll('img'));
    var shown = Array.prototype.map.call(slots, function (s) { var i = s.querySelector('img'); return { src: i.currentSrc || i.src, alt: i.alt, cap: s.querySelector('span').textContent }; });
    var all = shown.concat(extra.map(function (i) { return { src: i.getAttribute('src'), alt: i.alt, cap: i.dataset.cap }; }));
    var idx = [0, 1, 2], turn = 0;
    all.forEach(function (p) { var im = new Image(); im.src = p.src; });
    if (all.length > 3) setInterval(function () {
      if (document.hidden) return;
      var s = turn % 3, next = (Math.max.apply(null, idx) + 1) % all.length;
      while (idx.indexOf(next) !== -1) next = (next + 1) % all.length;
      idx[s] = next; turn++;
      var slot = slots[s], old = slot.querySelector('img.on'), p = all[next];
      var im = document.createElement('img'); im.src = p.src; im.alt = p.alt;
      slot.insertBefore(im, slot.querySelector('span'));
      requestAnimationFrame(function () { requestAnimationFrame(function () { im.classList.add('on'); }); });
      slot.querySelector('span').textContent = p.cap;
      if (old) { old.classList.remove('on'); setTimeout(function () { var pic = old.closest('picture'); (pic || old).remove(); }, 1300); }
    }, 3200);
  }

  // Gallery filter
  var chips = document.querySelectorAll('.chip[data-filter]');
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      var f = c.dataset.filter;
      chips.forEach(function (o) { o.setAttribute('aria-pressed', o === c ? 'true' : 'false'); });
      document.querySelectorAll('#gal .gtile').forEach(function (t) { t.hidden = !!f && t.dataset.cat !== f; });
    });
  });
})();
