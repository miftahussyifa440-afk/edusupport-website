/* Efek gerak situs EduSupport: muncul saat digulir, header saat menggulir, bilah progres. */
(function () {
  var diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var header = document.querySelector('.header');
  if (header) {
    var cek = function () { header.classList.toggle('tergulir', window.scrollY > 8); };
    cek(); window.addEventListener('scroll', cek, { passive: true });
  }

  if (diam || !('IntersectionObserver' in window)) { return; }

  var kelompok = [
    '.kepala', 'h2.judul', '.geser', '.grid-buku > *', '.grid-artikel > *', '.paket > *', '.angka > div',
    '.faq > *', '.detail .kiri', '.detail .kanan', '.prosa', '.kartu-samping', '.formulir',
    '.kartu-lacak', '.tahapan li', '.footer .kolom > div', '.sukses', '.toko aside', '.kosong'
  ];
  var els = [];
  kelompok.forEach(function (sel) {
    document.querySelectorAll(sel).forEach(function (el) {
      if (el.closest('.hero') || (el.parentElement.closest('.geser')) || el.classList.contains('tampil') || el.parentElement.closest('.tampil')) { return; }
      el.classList.add('tampil');
      var saudara = Array.prototype.indexOf.call(el.parentElement.children, el);
      el.style.setProperty('--tunda', Math.min(saudara, 8) * 0.07 + 's');
      els.push(el);
    });
  });

  var io = new IntersectionObserver(function (es) {
    es.forEach(function (en) {
      if (!en.isIntersecting) { return; }
      var el = en.target;
      el.classList.add('terlihat'); io.unobserve(el);
      /* setelah muncul, lepas kelasnya agar efek hover kartu tetap berjalan */
      setTimeout(function () { el.classList.remove('tampil', 'terlihat'); el.style.removeProperty('--tunda'); }, 1400);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  els.forEach(function (el) { io.observe(el); });

  /* bilah progres lacak resi mengisi dari nol */
  document.querySelectorAll('.bar span').forEach(function (b) {
    var w = b.style.width; b.style.width = '0';
    requestAnimationFrame(function () { setTimeout(function () { b.style.width = w; }, 150); });
  });
})();

/* Panel bergeser otomatis: [data-geser] > .geser-jendela > .geser-trek > kartu.
   Berputar tanpa ujung, berhenti saat disentuh/diarahkan kursor, bisa digeser jari. */
(function () {
  var diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('[data-geser]').forEach(function (g) {
    var jendela = g.querySelector('.geser-jendela'), trek = g.querySelector('.geser-trek');
    var jeda = parseInt(g.dataset.jeda || '3200', 10);
    var asli = [], n = 0, langkah = 0, i = 0, timer = null, berhenti = false, sibuk = false;

    var pasang = function (x, animasi) {
      trek.style.transition = animasi ? 'transform .65s cubic-bezier(.45,.05,.25,1)' : 'none';
      trek.style.transform = 'translateX(' + (-x) + 'px)';
    };
    var hentikan = function () { clearInterval(timer); timer = null; };
    var mulai = function () {
      hentikan();
      if (!diam && !g.classList.contains('diam')) { timer = setInterval(function () { if (!berhenti && !document.hidden) { pindah(1); } }, jeda); }
    };
    var pindah = function (arah) {
      if (sibuk || g.classList.contains('diam')) { return; }
      if (arah < 0 && i === 0) { i = n; pasang(i * langkah, false); trek.offsetWidth; }
      i += arah; sibuk = true; pasang(i * langkah, true);
    };
    trek.addEventListener('transitionend', function (ev) {
      if (ev.target !== trek) { return; }
      sibuk = false;
      if (i >= n) { i -= n; pasang(i * langkah, false); }
    });

    var bangun = function () {
      hentikan();
      trek.querySelectorAll('[data-salinan]').forEach(function (c) { c.remove(); });
      asli = Array.prototype.filter.call(trek.children, function (c) { return c.style.display !== 'none'; });
      n = asli.length; i = 0; sibuk = false; pasang(0, false);
      if (!n) { g.classList.add('diam'); return; }
      var gap = parseFloat(getComputedStyle(trek).columnGap) || 0;
      langkah = asli[0].getBoundingClientRect().width + gap;
      var lebarSet = langkah * n;
      /* satu kartu saja tidak perlu bergeser */
      if (diam || n < 2) { g.classList.add('diam'); return; }
      g.classList.remove('diam');
      var salin = Math.ceil((jendela.clientWidth + lebarSet) / lebarSet);
      for (var k = 0; k < salin; k++) {
        asli.forEach(function (c) {
          var s = c.cloneNode(true);
          s.setAttribute('data-salinan', ''); s.setAttribute('aria-hidden', 'true');
          s.querySelectorAll('a,button').forEach(function (a) { a.tabIndex = -1; });
          if (s.matches('a')) { s.tabIndex = -1; }
          trek.appendChild(s);
        });
      }
      mulai();
    };
    g.geserUlang = bangun;

    g.querySelector('[data-geser-maju]').addEventListener('click', function () { pindah(1); mulai(); });
    g.querySelector('[data-geser-mundur]').addEventListener('click', function () { pindah(-1); mulai(); });
    g.addEventListener('mouseenter', function () { berhenti = true; });
    g.addEventListener('mouseleave', function () { berhenti = false; });
    g.addEventListener('focusin', function () { berhenti = true; });
    g.addEventListener('focusout', function () { berhenti = false; });

    /* geser dengan jari */
    var x0 = null;
    trek.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; berhenti = true; }, { passive: true });
    trek.addEventListener('touchend', function (e) {
      if (x0 !== null) { var d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 40) { pindah(d < 0 ? 1 : -1); } }
      x0 = null; berhenti = false; mulai();
    });

    var lebarLama = window.innerWidth;
    window.addEventListener('resize', function () { if (window.innerWidth !== lebarLama) { lebarLama = window.innerWidth; bangun(); } });
    if (document.readyState === 'complete') { bangun(); } else { window.addEventListener('load', bangun); }
  });
})();

/* Efek tambahan: judul hero muncul per kata, maskot & label mengikuti kursor, maskot melompat,
   kartu paket miring 3D, riak saat tombol ditekan, bilah kemajuan gulir, tombol kembali ke atas,
   garis bawah judul bagian, gambar memudar masuk setelah dimuat. */
(function () {
  var diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var kursor = window.matchMedia('(pointer: fine)').matches;

  /* gambar sampul & artikel memudar masuk setelah selesai dimuat */
  var tandai = function (img) { img.classList.add('dimuat'); };
  var semuaGambar = function () { return document.querySelectorAll('.kover img, .artikel .smp img'); };
  semuaGambar().forEach(function (img) {
    if (img.complete) { tandai(img); }
    else { img.addEventListener('load', function () { tandai(img); }); img.addEventListener('error', function () { tandai(img); }); }
  });
  document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IMG') { tandai(e.target); } }, true);
  setTimeout(function () { semuaGambar().forEach(tandai); }, 4000);

  /* judul hero muncul kata demi kata */
  var h1 = document.querySelector('.hero h1');
  if (h1) {
    if (!diam) {
      var potongan = [];
      Array.prototype.slice.call(h1.childNodes).forEach(function (n) {
        if (n.nodeType === 3) {
          n.textContent.split(/(\s+)/).forEach(function (t) { if (t) { potongan.push(/^\s+$/.test(t) ? ' ' : t); } });
        } else { potongan.push(n); }
      });
      h1.textContent = '';
      var kata = null, urut = 0;
      potongan.forEach(function (t) {
        if (t === ' ') { h1.appendChild(document.createTextNode(' ')); kata = null; return; }
        if (!kata) { kata = document.createElement('i'); kata.className = 'kata'; kata.style.setProperty('--k', urut++); h1.appendChild(kata); }
        kata.appendChild(typeof t === 'string' ? document.createTextNode(t) : t);
      });
    }
    h1.classList.add('dipecah');
  }

  /* bilah kemajuan gulir & tombol kembali ke atas */
  var bilah = document.createElement('div');
  bilah.className = 'progres-gulir'; bilah.setAttribute('aria-hidden', 'true');
  var keAtas = document.createElement('button');
  keAtas.type = 'button'; keAtas.className = 'ke-atas'; keAtas.setAttribute('aria-label', 'Kembali ke atas');
  keAtas.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
  document.body.appendChild(bilah); document.body.appendChild(keAtas);
  keAtas.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: diam ? 'auto' : 'smooth' }); });
  var jadwal = 0;
  var perbarui = function () {
    jadwal = 0;
    var tinggi = document.documentElement.scrollHeight - window.innerHeight;
    var p = tinggi > 0 ? Math.min(1, Math.max(0, window.scrollY / tinggi)) : 0;
    bilah.style.transform = 'scaleX(' + p.toFixed(4) + ')';
    keAtas.classList.toggle('tampak', window.scrollY > 600);
  };
  window.addEventListener('scroll', function () { if (!jadwal) { jadwal = requestAnimationFrame(perbarui); } }, { passive: true });
  window.addEventListener('resize', perbarui);
  perbarui();

  /* garis bawah judul bagian memanjang saat terlihat */
  var judul = document.querySelectorAll('h2.judul');
  if (diam || !('IntersectionObserver' in window)) {
    judul.forEach(function (j) { j.classList.add('sudah'); });
  } else {
    var ioJudul = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('sudah'); ioJudul.unobserve(en.target); } });
    }, { threshold: 0.6 });
    judul.forEach(function (j) { ioJudul.observe(j); });
  }

  if (diam) { return; }

  /* riak air saat tombol ditekan */
  document.addEventListener('pointerdown', function (e) {
    var t = e.target.closest ? e.target.closest('.btn, .geser-tombol, .chips button, .ke-atas') : null;
    if (!t) { return; }
    var r = t.getBoundingClientRect(), d = Math.max(r.width, r.height) * 2.2;
    var s = document.createElement('span');
    s.className = 'riak';
    s.style.width = s.style.height = d + 'px';
    s.style.left = (e.clientX - r.left - d / 2) + 'px';
    s.style.top = (e.clientY - r.top - d / 2) + 'px';
    t.appendChild(s);
    setTimeout(function () { s.remove(); }, 700);
  });

  /* maskot melompat saat disentuh atau diarahkan kursor */
  var maskot = document.querySelector('.hero .maskot');
  if (maskot) {
    var lompat = function () {
      if (maskot.classList.contains('lompat')) { return; }
      maskot.classList.add('lompat');
      setTimeout(function () { maskot.classList.remove('lompat'); }, 800);
    };
    maskot.addEventListener('click', lompat);
    maskot.addEventListener('mouseenter', lompat);
  }

  if (!kursor) { return; }

  /* maskot & label hero bergeser halus mengikuti kursor */
  var hero = document.querySelector('.hero');
  if (hero) {
    var px = 0, py = 0, rafHero = 0;
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      px = ((e.clientX - r.left) / r.width - 0.5) * 2;
      py = ((e.clientY - r.top) / r.height - 0.5) * 2;
      if (!rafHero) {
        rafHero = requestAnimationFrame(function () {
          rafHero = 0;
          hero.style.setProperty('--px', px.toFixed(3));
          hero.style.setProperty('--py', py.toFixed(3));
        });
      }
    });
    hero.addEventListener('pointerleave', function () { hero.style.setProperty('--px', '0'); hero.style.setProperty('--py', '0'); });
  }

  /* kartu paket miring 3D mengikuti kursor, dengan sorot cahaya */
  var aktif = null;
  var lepas = function (k) { ['--rx', '--ry', '--mx', '--my'].forEach(function (v) { k.style.removeProperty(v); }); };
  document.addEventListener('pointermove', function (e) {
    if (e.pointerType && e.pointerType !== 'mouse') { return; }
    var k = e.target.closest ? e.target.closest('.paket .kartu') : null;
    if (aktif && aktif !== k) { lepas(aktif); }
    aktif = k;
    if (!k) { return; }
    var r = k.getBoundingClientRect();
    var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
    k.style.setProperty('--ry', ((x - 0.5) * 10).toFixed(2) + 'deg');
    k.style.setProperty('--rx', ((0.5 - y) * 8).toFixed(2) + 'deg');
    k.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
    k.style.setProperty('--my', (y * 100).toFixed(1) + '%');
  }, { passive: true });
})();
