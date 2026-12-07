/* Notifikasi panel admin EduSupport:
   - pesan berhasil/gagal tampil sebagai kartu melayang di pojok kanan atas
   - konfirmasi (hapus, putus koneksi, dll.) memakai jendela sendiri, bukan kotak bawaan browser
   - tombol simpan menampilkan "Menyimpan…" selama data dikirim ke Google Drive */
(function () {
  var IKON = {
    ok: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    error: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7.5v6M12 17h.01" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>',
    hapus: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    tanya: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.2 9a3 3 0 115 2.2c-.9.7-2.2 1.3-2.2 2.8M12 17.5h.01" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>'
  };
  var buat = function (tag, cls, html) { var el = document.createElement(tag); if (cls) { el.className = cls; } if (html != null) { el.innerHTML = html; } return el; };
  var teks = function (el, t) { el.textContent = t; return el; };

  /* ---------- kartu pesan (toast) ---------- */
  var rak = null;
  var toast = function (jenis, pesan) {
    if (!rak) { rak = buat('div', 'notif-rak'); rak.setAttribute('aria-live', 'polite'); document.body.appendChild(rak); }
    var gagal = jenis === 'error';
    var k = buat('div', 'notif ' + (gagal ? 'gagal' : 'berhasil'));
    k.setAttribute('role', gagal ? 'alert' : 'status');
    var isi = buat('div', 'notif-isi');
    isi.appendChild(teks(buat('b'), gagal ? 'Gagal' : 'Berhasil'));
    isi.appendChild(teks(buat('p'), pesan));
    var tutup = buat('button', 'notif-tutup', '&times;'); tutup.type = 'button'; tutup.setAttribute('aria-label', 'Tutup pesan');
    k.appendChild(buat('span', 'notif-ikon', gagal ? IKON.error : IKON.ok));
    k.appendChild(isi); k.appendChild(tutup);
    var lama = gagal ? 0 : 6000;
    if (lama) { var bar = buat('span', 'notif-waktu'); bar.style.animationDuration = lama + 'ms'; k.appendChild(bar); }
    rak.appendChild(k);
    var hilang = function () { if (k.classList.contains('pergi')) { return; } k.classList.add('pergi'); setTimeout(function () { k.remove(); }, 350); };
    tutup.addEventListener('click', hilang);
    if (lama) {
      var t = setTimeout(hilang, lama);
      k.addEventListener('mouseenter', function () { clearTimeout(t); k.classList.add('tahan'); });
      k.addEventListener('mouseleave', function () { k.classList.remove('tahan'); t = setTimeout(hilang, 2500); });
    }
  };
  window.notif = toast;
  document.querySelectorAll('.main > .alert').forEach(function (a, i) {
    var jenis = a.classList.contains('error') ? 'error' : 'ok', pesan = a.textContent.trim();
    a.remove();
    setTimeout(function () { toast(jenis, pesan); }, 120 + i * 150);
  });

  /* ---------- jendela konfirmasi ---------- */
  window.tanya = function (o) {
    return new Promise(function (selesai) {
      var bahaya = o.bahaya !== false;
      var latar = buat('div', 'tanya-latar');
      var kotak = buat('div', 'tanya' + (bahaya ? ' bahaya' : ''));
      kotak.setAttribute('role', 'alertdialog'); kotak.setAttribute('aria-modal', 'true');
      kotak.appendChild(buat('span', 'tanya-ikon', bahaya ? IKON.hapus : IKON.tanya));
      var j = teks(buat('h2'), o.judul || 'Yakin?'); j.id = 'tanya-judul'; kotak.setAttribute('aria-labelledby', 'tanya-judul');
      kotak.appendChild(j);
      if (o.pesan) { kotak.appendChild(teks(buat('p'), o.pesan)); }
      var baris = buat('div', 'tanya-tombol');
      var batal = teks(buat('button', 'btn garis'), o.batal || 'Batal'); batal.type = 'button';
      var ya = teks(buat('button', 'btn ' + (bahaya ? 'merah-penuh' : '')), o.tombol || 'Ya, lanjutkan'); ya.type = 'button';
      baris.appendChild(batal); baris.appendChild(ya); kotak.appendChild(baris);
      latar.appendChild(kotak); document.body.appendChild(latar);
      document.body.classList.add('ada-tanya');
      var asal = document.activeElement;
      requestAnimationFrame(function () { latar.classList.add('buka'); batal.focus(); });
      var akhiri = function (hasil) {
        latar.classList.remove('buka'); latar.classList.add('tutup');
        document.removeEventListener('keydown', tombol, true);
        setTimeout(function () { latar.remove(); document.body.classList.remove('ada-tanya'); if (!hasil && asal && asal.focus) { asal.focus(); } }, 220);
        selesai(hasil);
      };
      var tombol = function (e) {
        if (e.key === 'Escape') { e.preventDefault(); akhiri(false); }
        if (e.key === 'Tab') { var f = [batal, ya], i = f.indexOf(document.activeElement); e.preventDefault(); f[(i + (e.shiftKey ? 1 : 1)) % 2].focus(); }
      };
      document.addEventListener('keydown', tombol, true);
      batal.addEventListener('click', function () { akhiri(false); });
      ya.addEventListener('click', function () { akhiri(true); });
      latar.addEventListener('click', function (e) { if (e.target === latar) { akhiri(false); } });
    });
  };

  /* ---------- tombol sedang memproses ---------- */
  var sibuk = function (form, label) {
    var btns = Array.prototype.slice.call(form.querySelectorAll('button[type=submit], button:not([type])'));
    if (form.id) { btns = btns.concat(Array.prototype.slice.call(document.querySelectorAll('button[form="' + form.id + '"]'))); }
    btns = btns.filter(function (b) { return !b.disabled; });
    btns.forEach(function (b) {
      b.disabled = true; b.classList.add('memuat');
      if (b === (form._pengirim || btns[0])) { b.dataset.asli = b.innerHTML; b.innerHTML = '<span class="putar" aria-hidden="true"></span>' + (label || 'Menyimpan…'); }
    });
  };
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('button');
    if (b && b.form) { b.form._pengirim = b; }
  }, true);

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if ((form.method || '').toLowerCase() !== 'post' || form.target === '_blank') { return; }
    if (form.dataset.konfirmasi !== undefined && !form._sudahYakin) {
      e.preventDefault();
      window.tanya({ judul: form.dataset.judul, pesan: form.dataset.konfirmasi, tombol: form.dataset.tombol, bahaya: form.dataset.bahaya !== 'tidak' }).then(function (ok) {
        if (!ok) { return; }
        form._sudahYakin = true;
        sibuk(form, form.dataset.proses || 'Memproses…');
        form.submit();
      });
      return;
    }
    if (e.defaultPrevented) { return; }
    setTimeout(function () { if (!e.defaultPrevented) { sibuk(form, form.dataset.proses); } }, 0);
  });
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) { return; }
    document.querySelectorAll('button.memuat').forEach(function (b) { b.disabled = false; b.classList.remove('memuat'); if (b.dataset.asli) { b.innerHTML = b.dataset.asli; } });
  });
})();
