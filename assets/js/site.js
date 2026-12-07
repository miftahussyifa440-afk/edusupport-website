/* Website Penerbit EduSupport — interaksi halaman pengunjung */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var CART_KEY = 'edusupport_keranjang';

  function rupiah(n) { return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function getCart() {
    try { var c = JSON.parse(localStorage.getItem(CART_KEY) || '[]'); return Array.isArray(c) ? c : []; } catch (e) { return []; }
  }
  function setCart(c) { try { localStorage.setItem(CART_KEY, JSON.stringify(c)); } catch (e) {} updateBadge(); }
  function updateBadge() {
    var n = getCart().reduce(function (s, i) { return s + (i.qty || 1); }, 0);
    $$('[data-cart-count]').forEach(function (b) { b.textContent = n; b.hidden = n === 0; });
    $$('[data-cart-link]').forEach(function (a) { a.setAttribute('aria-label', 'Keranjang, ' + n + ' buku'); });
  }

  // Menu HP
  var mb = $('[data-menu-btn]');
  if (mb) mb.addEventListener('click', function () {
    var nav = $('#menu-utama'); var open = !nav.classList.contains('open');
    nav.classList.toggle('open', open); mb.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Saring kategori di "Buku terbaru" beranda
  $$('[data-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cat = btn.getAttribute('data-filter'); var shown = 0;
      $$('[data-filter]').forEach(function (b) { b.classList.toggle('on', b === btn); });
      $$('[data-filter-list] [data-cat]').forEach(function (cell) {
        var ok = !cat || cell.getAttribute('data-cat') === cat; cell.hidden = !ok; if (ok) shown++;
      });
      var em = $('[data-filter-empty]'); if (em) em.hidden = shown > 0;
    });
  });

  // Urutkan otomatis
  $$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  // Salin link
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () { var t = btn.textContent; btn.textContent = 'Link tersalin'; setTimeout(function () { btn.textContent = t; }, 2000); };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { window.prompt('Salin link ini:', text); });
      else window.prompt('Salin link ini:', text);
    });
  });

  // Tambah ke keranjang
  $$('[data-add-cart]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var b; try { b = JSON.parse(btn.getAttribute('data-add-cart')); } catch (e) { return; }
      var c = getCart(); var found = c.filter(function (i) { return i.id === b.id; })[0];
      if (found) found.qty = Math.min(99, (found.qty || 1) + 1); else c.push({ id: b.id, qty: 1 });
      setCart(c);
      var note = $('[data-added]'); if (note) note.hidden = false;
    });
  });

  // Halaman keranjang
  var list = $('[data-cart-list]');
  if ($('[data-clear-cart]')) setCart([]);
  if (list && window.ES_BOOKS) {
    var render = function () {
      var c = getCart().filter(function (i) { return window.ES_BOOKS[i.id]; });
      list.innerHTML = '';
      var total = 0;
      c.forEach(function (i) {
        var b = window.ES_BOOKS[i.id]; total += b.price * i.qty;
        var row = document.createElement('div'); row.className = 'cart-item';
        var cover = b.cover ? '<img class="ci-cover" src="' + b.cover + '" alt="">' : '<span class="ci-cover" style="background:' + b.bg + '"></span>';
        row.innerHTML = cover + '<div class="ci-main"><a></a><span class="muted-sm"></span><span class="b"></span></div>'
          + '<div class="qty"><button type="button" aria-label="Kurangi">−</button><span></span><button type="button" aria-label="Tambah">+</button></div>'
          + '<button type="button" class="ci-del">Hapus</button>';
        var a = row.querySelector('.ci-main a'); a.textContent = b.title; a.href = b.url;
        row.querySelector('.ci-main .muted-sm').textContent = b.authors || '';
        row.querySelector('.ci-main .b').textContent = rupiah(b.price);
        row.querySelector('.qty span').textContent = i.qty;
        var btns = row.querySelectorAll('.qty button');
        btns[0].addEventListener('click', function () { change(i.id, -1); });
        btns[1].addEventListener('click', function () { change(i.id, 1); });
        row.querySelector('.ci-del').addEventListener('click', function () { setCart(getCart().filter(function (x) { return x.id !== i.id; })); render(); });
        list.appendChild(row);
      });
      $('[data-cart-empty]').hidden = c.length > 0;
      $('[data-cart-total-row]').hidden = c.length === 0;
      $('[data-cart-total]').textContent = rupiah(total);
      var inp = $('[data-cart-input]'); if (inp) inp.value = JSON.stringify(c);
      var cb = $('[data-checkout-btn]'); if (cb) cb.disabled = c.length === 0;
    };
    var change = function (id, d) {
      var c = getCart(); c.forEach(function (i) { if (i.id === id) i.qty = Math.max(1, Math.min(99, (i.qty || 1) + d)); });
      setCart(c); render();
    };
    render();
  }

  // Kirim naskah: tambah penulis, nama file, cegah klik ganda
  var addA = $('[data-add-author]');
  if (addA) addA.addEventListener('click', function () {
    var box = $('[data-authors]'); var n = box.querySelectorAll('input').length;
    if (n >= 6) { addA.hidden = true; return; }
    var inp = document.createElement('input'); inp.type = 'text'; inp.name = 'authors[]';
    inp.placeholder = 'Nama penulis ' + (n + 1); inp.setAttribute('aria-label', 'Nama penulis ' + (n + 1));
    box.appendChild(inp); inp.focus(); if (n + 1 >= 6) addA.hidden = true;
  });
  $$('.drop input[type=file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var drop = inp.closest('.drop'); var lbl = drop.querySelector('[data-file-label]');
      if (!lbl.getAttribute('data-orig')) lbl.setAttribute('data-orig', lbl.textContent);
      if (inp.files && inp.files[0]) { lbl.textContent = inp.files[0].name; drop.classList.add('has-file'); }
      else { lbl.textContent = lbl.getAttribute('data-orig'); drop.classList.remove('has-file'); }
    });
  });
  $$('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('[data-busy-text]');
      if (b) { setTimeout(function () { b.disabled = true; b.lastChild.textContent = b.getAttribute('data-busy-text'); }, 0); }
    });
  });

  updateBadge();
})();
