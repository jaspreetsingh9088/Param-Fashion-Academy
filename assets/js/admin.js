/* Param Admin: rich editor, media picker, repeaters, live SEO analysis */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var P = window.PFA || {};

  /* ---------- resize photos in the browser before upload ---------- */
  // Phone photos are often 3-8 MB; Vercel accepts ~4.5 MB per request and its PHP has no image library.
  function shrink(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
      var max = 1600, w = bmp.width, h = bmp.height;
      if (w <= max && file.size < 1200000) return file;
      if (w > max) { h = Math.round(h * max / w); w = max; }
      var c = document.createElement('canvas'); c.width = w; c.height = h;
      var ctx = c.getContext('2d');
      if (file.type !== 'image/jpeg') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); }
      ctx.drawImage(bmp, 0, 0, w, h);
      return new Promise(function (res) {
        c.toBlob(function (b) { res(b ? new File([b], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
      });
    }).catch(function () { return file; });
  }
  $$('input[type=file][accept^="image"]').forEach(function (inp) {
    if (inp.hasAttribute('data-modal-upload')) return;
    inp.addEventListener('change', function () {
      var files = Array.prototype.slice.call(inp.files || []);
      if (!files.length || !window.DataTransfer) return;
      var form = inp.form, btns = form ? $$('button', form) : [];
      btns.forEach(function (b) { b.disabled = true; });
      var note = inp.parentNode.querySelector('.shrinknote') || document.createElement('small');
      note.className = 'help shrinknote'; note.textContent = 'Preparing ' + files.length + ' photo(s)…'; inp.parentNode.appendChild(note);
      Promise.all(files.map(shrink)).then(function (out) {
        var dt = new DataTransfer(); var total = 0;
        out.forEach(function (f) { dt.items.add(f); total += f.size; });
        inp.files = dt.files;
        note.textContent = out.length + ' photo(s) ready, ' + Math.round(total / 1024) + ' KB' + (total > 4000000 ? ' – too large for one upload, please select fewer photos' : '');
        btns.forEach(function (b) { b.disabled = total > 4000000 && b.type !== 'button'; });
      });
    });
  });

  /* ---------- media modal ---------- */
  var modal = $('#mediaModal'), onPick = null;
  function openPicker(cb) {
    onPick = cb;
    var grid = $('[data-mgrid]', modal);
    grid.innerHTML = '<p class="muted">Loading…</p>';
    fetch(P.media, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
      grid.innerHTML = '';
      if (!list.length) grid.innerHTML = '<p class="muted">No images yet. Upload one above.</p>';
      list.forEach(function (it) {
        var b = document.createElement('button'); b.type = 'button'; b.title = it.file;
        var im = document.createElement('img'); im.src = it.url; im.alt = it.file; im.loading = 'lazy';
        b.appendChild(im);
        b.addEventListener('click', function () { modal.close(); if (onPick) onPick(it); });
        grid.appendChild(b);
      });
    });
    if (modal.showModal) modal.showModal(); else modal.setAttribute('open', '');
  }
  var up = modal && $('[data-modal-upload]', modal);
  if (up) up.addEventListener('change', function () {
    if (!up.files[0]) return;
    var st = $('[data-up-status]', modal); st.textContent = 'Uploading…';
    shrink(up.files[0]).then(function (file) {
    var fd = new FormData(); fd.append('file', file); fd.append('_csrf', P.csrf); fd.append('ajax', '1');
    return fetch(P.upload, { method: 'POST', body: fd, credentials: 'same-origin' }); }).then(function (r) { return r.json(); }).then(function (res) {
      up.value = '';
      if (!res.ok) { st.textContent = res.error || 'Upload failed'; return; }
      st.textContent = 'Uploaded.'; modal.close(); if (onPick) onPick({ file: res.file, url: res.url });
    }).catch(function () { st.textContent = 'Upload failed. Try a smaller image.'; });
  });

  $$('[data-pick]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.pick), wrap = btn.closest('[data-imgfield]');
      openPicker(function (it) {
        input.value = it.file;
        $('.thumb', wrap).innerHTML = '<img src="' + it.url + '" alt="">';
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });
  $$('[data-clear]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.clear);
      input.value = ''; $('.thumb', btn.closest('[data-imgfield]')).innerHTML = '<span>No image</span>';
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });

  /* ---------- rich text editor ---------- */
  var editors = [];
  $$('[data-editor]').forEach(function (el) {
    var src = document.getElementById(el.dataset.editor);
    if (!window.Quill) { el.hidden = true; src.hidden = false; return; }
    var q = new Quill(el, {
      theme: 'snow',
      modules: { toolbar: { container: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'link', 'image'], ['clean']],
        handlers: { image: function () { var range = q.getSelection(true); openPicker(function (it) { q.insertEmbed(range ? range.index : q.getLength(), 'image', it.url, 'user'); }); } } } }
    });
    var sync = function () {
      var html = q.root.innerHTML;
      src.value = (html === '<p><br></p>') ? '' : html;
      src.dispatchEvent(new Event('input', { bubbles: true }));
    };
    q.on('text-change', sync);
    editors.push({ q: q, el: el, src: src, sync: sync });
  });
  $$('[data-htmltoggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var ed = editors.find(function (x) { return x.src.id === b.dataset.htmltoggle; });
      if (!ed) return;
      var box = ed.el.parentNode, tb = $('.ql-toolbar', box);
      if (ed.src.hidden) { ed.sync(); ed.src.hidden = false; ed.el.hidden = true; if (tb) tb.hidden = true; b.textContent = 'Visual editor'; }
      else { ed.q.setContents([]); ed.q.clipboard.dangerouslyPasteHTML(0, ed.src.value); ed.src.hidden = true; ed.el.hidden = false; if (tb) tb.hidden = false; b.textContent = 'Edit HTML'; }
    });
  });
  $$('form').forEach(function (f) {
    f.addEventListener('submit', function () { editors.forEach(function (ed) { if (ed.src.hidden) ed.sync(); }); });
  });

  /* ---------- repeaters, tabs, counters, copy ---------- */
  $$('[data-repeater]').forEach(function (r) {
    var reps = $('.reps', r), tpl = $('template', r);
    $('[data-add]', r).addEventListener('click', function () { reps.appendChild(tpl.content.cloneNode(true)); var i = reps.lastElementChild.querySelector('input'); if (i) i.focus(); });
    r.addEventListener('click', function (e) { if (e.target.matches('[data-remove]')) e.target.closest('.rep').remove(); });
  });
  $$('.tabs').forEach(function (t) {
    var box = t.parentNode;
    $$('button', t).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('button', t).forEach(function (x) { x.classList.toggle('on', x === b); });
        $$('.tab', box).forEach(function (p) { p.hidden = p.id !== b.dataset.tab; });
      });
    });
  });
  $$('.count').forEach(function (c) {
    var f = document.getElementById(c.dataset.for), max = +((f && f.dataset.count) || 0);
    var upd = function () { var n = f.value.length; c.textContent = n + ' / ' + max; c.className = 'count ' + (n > max ? 'over' : n >= max * 0.6 ? 'good' : ''); };
    if (f) { f.addEventListener('input', upd); upd(); }
  });
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () { navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy).then(function () { b.textContent = 'Copied!'; setTimeout(function () { b.textContent = 'Copy URL'; }, 1500); }); });
  });

  /* ---------- live SEO analysis (same rules as app/seo.php) ---------- */
  var box = $('[data-seobox]');
  if (!box) return;
  var form = box.closest('form');
  var get = function (k) { var el = $('[data-seo="' + k + '"]', form); return el ? el.value.trim() : ''; };
  var slugify = function (s) { return s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); };
  var strip = function (h) { var d = document.createElement('div'); d.innerHTML = h; return (d.textContent || '').replace(/\s+/g, ' ').trim(); };
  var esc = function (s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var isHome = box.dataset.home === '1', minWords = +box.dataset.minwords || 300, path = box.dataset.path;

  function defaultTitle() {
    var name = get('name');
    var tpl = isHome ? '%site% %sep% %tagline%' : P.tpl;
    return tpl.replace('%title%', name).replace('%site%', P.site).replace('%sep%', P.sep).replace('%tagline%', P.tagline).replace('%city%', 'Dera Bassi').trim();
  }
  function run() {
    var kw = get('focus').toLowerCase();
    var title = get('title') || defaultTitle();
    var desc = get('description') || get('intro');
    var slug = get('slug');
    var cEl = $('[data-seo-content]', form);
    var html = '<p>' + esc(get('h1')) + ' ' + esc(get('intro')) + '</p>' + (cEl ? cEl.value : '') + (get('learn') ? '<p>' + esc(get('learn')) + '</p>' : '');
    var text = strip(html).toLowerCase();
    var words = text ? text.split(/\s+/).length : 0;
    var hasImg = $$('[data-seo-image]', form).some(function (i) { return i.value; });
    var inS = function (s) { return kw !== '' && s.toLowerCase().indexOf(kw) !== -1; };
    var kwSlug = slugify(kw), kwParts = kwSlug.split('-'), sParts = slug.split('/').pop().split('-');
    var fixed = !!get('fixedpath');
    var slugOk = kw !== '' && ((slug.indexOf(kwSlug) !== -1 || kwParts.filter(function (p) { return sParts.indexOf(p) !== -1; }).length >= Math.max(1, Math.ceil(kwParts.length / 2))));
    var first = text.split(/\s+/).slice(0, 120).join(' ');
    var heads = (html.match(/<h[23][^>]*>([\s\S]*?)<\/h[23]>/gi) || []).map(strip);
    var count = kw ? text.split(kw).length - 1 : 0;
    var dens = words ? Math.round(count / words * 1000) / 10 : 0;
    var imgs = html.match(/<img\b[^>]*>/gi) || [];
    var noAlt = imgs.filter(function (t) { return !/alt="[^"]+"/i.test(t); }).length;
    var internal = /<a\s[^>]*href="\//i.test(html) || html.indexOf('href="' + P.base) !== -1 || ['/contact', '/gallery', '/blog', '/courses', '/admissions'].indexOf(path) !== -1;
    var tl = title.length, dl = desc.length;
    var checks = [
      [kw !== '', 'Focus keyword is set'],
      [inS(title), 'Focus keyword appears in the SEO title'],
      [inS(desc), 'Focus keyword appears in the meta description'],
      fixed ? null : [slugOk, 'Focus keyword is in the URL'],
      [inS(first) || inS(get('intro')), 'Focus keyword is in the opening text'],
      [kw !== '' && heads.some(inS), 'Focus keyword is in a subheading (H2/H3)'],
      [tl >= 30 && tl <= 65, 'SEO title length is 30–65 characters (now ' + tl + ')'],
      [dl >= 120 && dl <= 160, 'Meta description is 120–160 characters (now ' + dl + ')'],
      [words >= minWords, 'Content has at least ' + minWords + ' words (now ' + words + ')'],
      [dens >= 0.5 && dens <= 3, 'Keyword density 0.5–3% (now ' + dens + '%, used ' + count + ' times)'],
      [noAlt === 0, 'All images in the content have alt text'],
      [internal, 'Content links to another page on the site'],
      [hasImg, 'Featured / social image is set']
    ].filter(Boolean);
    var ok = checks.filter(function (c) { return c[0]; }).length, score = Math.round(ok / checks.length * 100);
    var sc = $('[data-score]', box);
    sc.textContent = score + ' / 100'; sc.className = 'score ' + (score >= 80 ? 'good' : score >= 50 ? 'ok' : 'bad');
    $('[data-checks]', box).innerHTML = checks.map(function (c) { return '<li class="' + (c[0] ? 'ok' : 'no') + '">' + esc(c[1]) + '</li>'; }).join('');
    var url = P.base.replace(/\/$/, '') + (slug && path !== '/' ? (get('fixedpath') ? path : path.replace(/\/$/, '') + '/' + slug) : path);
    $('[data-serp-url]', box).textContent = url.replace(/^https?:\/\//, '').replace(/\//g, ' › ');
    $('[data-serp-title]', box).textContent = tl > 65 ? title.slice(0, 63) + '…' : title;
    $('[data-serp-desc]', box).textContent = desc ? (dl > 160 ? desc.slice(0, 157) + '…' : desc) : 'Add a meta description to control what Google shows here.';
  }
  form.addEventListener('input', run);
  form.addEventListener('change', run);
  var nameEl = $('[data-seo="name"]', form), slugEl = $('#f_slug', form);
  if (nameEl && slugEl && !slugEl.value) {
    nameEl.addEventListener('input', function () { if (!slugEl.dataset.touched) slugEl.value = slugify(nameEl.value); run(); });
    slugEl.addEventListener('input', function () { slugEl.dataset.touched = '1'; });
  }
  run();
})();
