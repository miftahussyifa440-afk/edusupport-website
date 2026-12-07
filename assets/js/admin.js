/* Panel admin EduSupport */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  function slugify(t, fb) {
    var s = (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
    return s || fb;
  }

  // Menu admin di HP
  var mb = $('[data-adm-menu]');
  if (mb) mb.addEventListener('click', function () {
    var side = mb.closest('.adm-side'); var open = !side.classList.contains('open');
    side.classList.toggle('open', open); mb.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Pratinjau link dari judul
  var src = $('[data-slug-src]'); var out = $('[data-slug-out]');
  if (src && out) {
    var fb = out.textContent || 'judul';
    var orig = src.value; var origSlug = out.textContent;
    src.addEventListener('input', function () {
      out.textContent = src.value === orig ? origSlug : slugify(src.value, fb.indexOf('judul') === 0 ? fb : 'judul');
      var t = $('[data-cv-title]'); if (t) t.textContent = src.value || 'Judul buku';
    });
  }
  var asrc = $('[data-author-src]');
  if (asrc) asrc.addEventListener('input', function () { var a = $('[data-cv-author]'); if (a) a.textContent = asrc.value || 'Nama penulis'; });

  // Format harga 85000 → 85.000
  $$('[data-money]').forEach(function (m) {
    m.addEventListener('input', function () {
      var d = m.value.replace(/\D+/g, '');
      m.value = d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    });
  });

  // Nama file pada kotak unggah
  $$('.drop input[type=file], .file-btn input[type=file]').forEach(function (inp) {
    if (inp.hasAttribute('data-cv-file')) return;
    inp.addEventListener('change', function () {
      var box = inp.closest('.drop, .file-btn'); var lbl = box.querySelector('[data-file-label]');
      if (!lbl) return;
      if (inp.files && inp.files[0]) { lbl.textContent = inp.files[0].name; box.classList.add('has-file'); }
    });
  });

  // Sakelar Toko Buku ↔ Buku terbaru
  var shop = $('[data-show-shop]'), nw = $('[data-show-new]'), saveL = $('[data-save-label]');
  function syncSave() { if (saveL && shop) saveL.textContent = shop.checked ? 'Simpan & terbitkan' : 'Simpan draf'; }
  if (shop && nw) {
    shop.addEventListener('change', function () { if (!shop.checked) nw.checked = false; syncSave(); });
    nw.addEventListener('change', function () { if (nw.checked) shop.checked = true; syncSave(); });
  }

  // ---------------------------------------------------------------- Editor kover
  var frame = $('[data-cv-frame]');
  if (frame) {
    var canvas = $('[data-cv-canvas]'), ctx = canvas.getContext('2d');
    var fileIn = $('[data-cv-file]'), zoom = $('[data-cv-zoom]'), pos = $('[data-cv-pos]'), posx = $('[data-cv-posx]');
    var img = null;
    var size = function () {
      var r = $('[data-cv-size]:checked') || $('[data-cv-size]');
      return { w: +r.getAttribute('data-w'), h: +r.getAttribute('data-h'), k: r.value };
    };
    var draw = function () {
      var s = size();
      frame.setAttribute('data-size', s.k);
      $('[data-cv-out]').textContent = 'Disimpan sebagai ' + s.w + ' × ' + s.h + ' px';
      if (!img) return;
      canvas.width = s.w; canvas.height = s.h;
      var z = (+zoom.value) / 100;
      var sc = Math.max(s.w / img.naturalWidth, s.h / img.naturalHeight) * z;
      var dw = img.naturalWidth * sc, dh = img.naturalHeight * sc;
      var dx = (s.w - dw) / 2 + (+posx.value) / 100 * s.w;
      var dy = (s.h - dh) / 2 + (+pos.value) / 100 * s.h;
      ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, s.w, s.h);
      ctx.drawImage(img, dx, dy, dw, dh);
      $('[data-cv-zoom-l]').textContent = zoom.value + '%';
    };
    $$('[data-cv-size]').forEach(function (r) { r.addEventListener('change', draw); });
    [zoom, pos, posx].forEach(function (r) { r.addEventListener('input', draw); });
    $('[data-cv-reset]').addEventListener('click', function () { zoom.value = 100; pos.value = 0; posx.value = 0; draw(); });
    fileIn.addEventListener('change', function () {
      var f = fileIn.files && fileIn.files[0]; if (!f) return;
      var url = URL.createObjectURL(f); var im = new Image();
      im.onload = function () {
        img = im; canvas.hidden = false;
        var cur = $('[data-cv-current]'); if (cur) cur.hidden = true;
        $('[data-cv-ph]').hidden = true; $('[data-cv-tools]').hidden = false; $('[data-cv-reset]').hidden = false;
        $('[data-cv-note]').textContent = im.naturalWidth < 1000
          ? 'Pratinjau unggahan — lebar gambar ' + im.naturalWidth + ' px, kurang dari 1000 px, hasil bisa kurang tajam'
          : 'Pratinjau unggahan';
        zoom.value = 100; pos.value = 0; posx.value = 0; draw();
      };
      im.onerror = function () { alertBox('Gambar tidak bisa dibuka. Pilih file JPG atau PNG.'); };
      im.src = url;
    });
    var form = frame.closest('form');
    form.addEventListener('submit', function (ev) {
      var sub = ev.submitter;
      if (img && !(sub && sub.value === 'hapus')) {
        draw();
        $('[data-cover-data]').value = canvas.toDataURL('image/jpeg', 0.88);
      }
    });
  }

  function alertBox(msg) {
    var d = document.createElement('div'); d.className = 'alert alert-error'; d.setAttribute('role', 'alert'); d.textContent = msg;
    var main = $('.adm-main'); main.insertBefore(d, main.firstChild); window.scrollTo(0, 0);
  }

  // ---------------------------------------------------------------- Editor teks
  $$('[data-md]').forEach(function (box) {
    var ta = box.querySelector('textarea');
    var wrap = function (before, after, ph) {
      var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value, sel = v.slice(s, e) || ph;
      ta.value = v.slice(0, s) + before + sel + after + v.slice(e);
      ta.focus(); ta.setSelectionRange(s + before.length, s + before.length + sel.length);
    };
    var prefixLines = function (fn) {
      var v = ta.value, s = ta.selectionStart, e = ta.selectionEnd;
      var ls = v.lastIndexOf('\n', s - 1) + 1, le = v.indexOf('\n', e); if (le < 0) le = v.length;
      var lines = v.slice(ls, le).split('\n').map(fn);
      var rep = lines.join('\n');
      ta.value = v.slice(0, ls) + rep + v.slice(le); ta.focus(); ta.setSelectionRange(ls, ls + rep.length);
    };
    var insertBlock = function (text) {
      var s = ta.selectionStart, v = ta.value;
      var pre = s > 0 && v[s - 1] !== '\n' ? '\n\n' : (s > 1 && v[s - 2] !== '\n' ? '\n' : '');
      ta.value = v.slice(0, s) + pre + text + '\n' + v.slice(s);
      ta.focus(); var p = s + pre.length + text.length + 1; ta.setSelectionRange(p, p);
    };
    box.querySelectorAll('[data-md-act]').forEach(function (b) {
      b.addEventListener('click', function () {
        var a = b.getAttribute('data-md-act');
        if (a === 'bold') wrap('**', '**', 'teks tebal');
        else if (a === 'italic') wrap('*', '*', 'teks miring');
        else if (a === 'h2') prefixLines(function (l) { return '## ' + l.replace(/^#+\s*/, ''); });
        else if (a === 'ul') prefixLines(function (l) { return '- ' + l.replace(/^[-*]\s+/, ''); });
        else if (a === 'ol') { var n = 0; prefixLines(function (l) { n++; return n + '. ' + l.replace(/^\d+[.)]\s+/, ''); }); }
        else if (a === 'link') {
          var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value, sel = v.slice(s, e) || 'teks tautan';
          var ins = '[' + sel + '](https://)';
          ta.value = v.slice(0, s) + ins + v.slice(e); ta.focus();
          var u = s + sel.length + 3; ta.setSelectionRange(u, u + 8);
        }
      });
    });
    var imgIn = box.querySelector('[data-md-img]');
    if (imgIn) imgIn.addEventListener('change', function () {
      var f = imgIn.files && imgIn.files[0]; if (!f) return;
      var fd = new FormData(); fd.append('gambar', f); fd.append('_token', window.ES_TOKEN);
      var lbl = imgIn.closest('.md-img'); lbl.style.opacity = '.4';
      fetch((window.ES_BASE || '') + '/admin/unggah-gambar', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          lbl.style.opacity = '';
          if (j.url) insertBlock('![Keterangan gambar](' + j.url + ')');
          else alertBox(j.error || 'Gambar gagal diunggah.');
        })
        .catch(function () { lbl.style.opacity = ''; alertBox('Gambar gagal diunggah. Periksa koneksi.'); });
      imgIn.value = '';
    });
  });

  // ---------------------------------------------------------------- Halaman: jenis isi & tanya-jawab
  $$('[data-type-pick]').forEach(function (r) {
    r.addEventListener('change', function () {
      $$('[data-type-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-type-panel') !== r.value; });
    });
  });
  var faqList = $('[data-faq-list]');
  if (faqList) {
    var renum = function () { $$('[data-faq-row] .fq-n', faqList).forEach(function (n, i) { n.textContent = i + 1; }); };
    faqList.addEventListener('click', function (ev) {
      var del = ev.target.closest('[data-faq-del]'); if (!del) return;
      var rows = $$('[data-faq-row]', faqList); var row = del.closest('[data-faq-row]');
      if (rows.length > 1) row.remove(); else { row.querySelector('input').value = ''; row.querySelector('textarea').value = ''; }
      renum();
    });
    $('[data-faq-add]').addEventListener('click', function () {
      var row = $('[data-faq-row]', faqList).cloneNode(true);
      row.querySelector('input').value = ''; row.querySelector('textarea').value = '';
      faqList.appendChild(row); renum(); row.querySelector('input').focus();
    });
  }

  // ---------------------------------------------------------------- Pengaturan footer: tautan
  var seq = Date.now();
  $$('.col-edit').forEach(function (col) {
    var listEl = col.querySelector('[data-link-list]'), tpl = col.querySelector('[data-link-tpl]');
    col.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-link-del]')) ev.target.closest('[data-link-row]').remove();
      if (ev.target.closest('[data-link-add]')) {
        var html = tpl.innerHTML.replace(/__i__/g, String(seq++));
        var d = document.createElement('div'); d.innerHTML = html.trim();
        var row = d.firstElementChild; listEl.appendChild(row); row.querySelector('input').select();
      }
    });
    col.addEventListener('change', function (ev) {
      var sel = ev.target.closest('[data-link-to]'); if (!sel) return;
      var url = sel.closest('[data-link-row]').querySelector('[data-link-url]');
      url.hidden = sel.value !== 'lain'; if (!url.hidden) url.focus();
    });
  });
})();
