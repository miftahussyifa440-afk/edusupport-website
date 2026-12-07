/* Panel admin: editor footer, editor tanya-jawab, pratinjau link dari judul */
(function () {
  function el(tag, attrs, kids) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') { e.textContent = attrs[k]; } else if (k.slice(0, 2) === 'on') { e.addEventListener(k.slice(2), attrs[k]); } else { e.setAttribute(k, attrs[k]); }
    });
    (kids || []).forEach(function (c) { e.appendChild(c); });
    return e;
  }

  // ---------- link dari judul
  document.querySelectorAll('[data-slug-from]').forEach(function (out) {
    var src = document.getElementById(out.dataset.slugFrom);
    var tetap = out.dataset.slugTetap || '', awal = out.dataset.judulAwal || '';
    function slug(t) {
      return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '') || 'tanpa-judul';
    }
    function upd() { out.textContent = out.dataset.prefix + ((tetap && src.value.trim() === awal.trim()) ? tetap : slug(src.value)); }
    src.addEventListener('input', upd); upd();
  });

  // ---------- editor kolom footer
  var wadah = document.getElementById('kolom-footer');
  if (wadah) {
    var tujuan = window.TUJUAN || {};
    function pilihTujuan(val) {
      var sel = el('select', { 'aria-label': 'Halaman tujuan' });
      var ada = false;
      Object.keys(tujuan).forEach(function (k) { var o = el('option', { value: k, text: tujuan[k] }); if (k === val) { o.selected = true; ada = true; } sel.appendChild(o); });
      var lain = el('option', { value: '__lain', text: 'Link lain (isi sendiri)…' });
      sel.appendChild(lain);
      var url = el('input', { type: 'url', placeholder: 'https://wa.me/62…', 'aria-label': 'Alamat link lain' });
      if (!ada && val) { lain.selected = true; url.value = val; }
      url.hidden = !lain.selected;
      sel.addEventListener('change', function () { url.hidden = sel.value !== '__lain'; });
      return [sel, url];
    }
    function barisTautan(t) {
      var teks = el('input', { type: 'text', value: t.teks || '', 'aria-label': 'Teks tautan', class: 'teks' });
      var p = pilihTujuan(t.tujuan || '/');
      var hapus = el('button', { type: 'button', class: 'btn garis kecil', 'aria-label': 'Hapus tautan', text: '✕', onclick: function () { row.remove(); } });
      var row = el('div', { class: 'tautan' }, [el('div', { class: 'baris-atas' }, [teks, hapus]), el('label', { class: 'tujuan' }, [el('span', { text: '→ Tujuan' }), p[0]]), p[1]]);
      return row;
    }
    function kolom(k) {
      var judul = el('input', { type: 'text', value: k.judul || '', 'aria-label': 'Judul kolom', class: 'judul-kolom' });
      var daftar = el('div', { class: 'daftar-tautan' });
      (k.tautan || []).forEach(function (t) { daftar.appendChild(barisTautan(t)); });
      var box = el('div', { class: 'kolom' }, [
        el('div', { class: 'baris-atas' }, [judul, el('button', { type: 'button', class: 'btn merah kecil', text: 'Hapus kolom', onclick: function () { window.tanya({ judul: 'Hapus kolom ini?', tombol: 'Ya, hapus' }).then(function (ya) { if (ya) { box.remove(); } }); } })]),
        daftar,
        el('button', { type: 'button', class: 'btn garis kecil', text: '+ Tambah tautan', onclick: function () { daftar.appendChild(barisTautan({ teks: 'Tautan baru', tujuan: '/' })); } })
      ]);
      wadah.appendChild(box);
    }
    (window.FOOTER || []).forEach(kolom);
    document.getElementById('tambah-kolom').addEventListener('click', function () { kolom({ judul: 'Kolom baru', tautan: [] }); });
    document.getElementById('form-footer').addEventListener('submit', function () {
      var data = [];
      wadah.querySelectorAll('.kolom').forEach(function (k) {
        var links = [];
        k.querySelectorAll('.tautan').forEach(function (t) {
          var sel = t.querySelector('select'), url = t.querySelector('input[type=url]');
          var dest = sel.value === '__lain' ? url.value.trim() : sel.value;
          var teks = t.querySelector('.teks').value.trim();
          if (teks && dest) { links.push({ teks: teks, tujuan: dest }); }
        });
        data.push({ judul: k.querySelector('.judul-kolom').value.trim(), tautan: links });
      });
      document.getElementById('footer-json').value = JSON.stringify(data);
    });
  }

  // ---------- editor tanya-jawab (halaman)
  var faq = document.getElementById('daftar-faq');
  if (faq) {
    function item(q, a) {
      var box = el('div', { class: 'faq-item' }, [
        el('div', { class: 'baris-atas' }, [
          el('input', { type: 'text', name: 'faq_q[]', value: q || '', placeholder: 'Tulis pertanyaan', 'aria-label': 'Pertanyaan' }),
          el('button', { type: 'button', class: 'btn garis kecil', 'aria-label': 'Hapus pertanyaan', text: '✕', onclick: function () { box.remove(); } })
        ]),
        el('textarea', { name: 'faq_a[]', rows: '2', placeholder: 'Tulis jawaban', 'aria-label': 'Jawaban' })
      ]);
      box.querySelector('textarea').value = a || '';
      faq.appendChild(box);
    }
    (window.FAQ || []).forEach(function (x) { item(x.q, x.a); });
    if (!(window.FAQ || []).length) { item('', ''); }
    document.getElementById('tambah-faq').addEventListener('click', function () { item('', ''); });
    var jenis = document.querySelectorAll('input[name=jenis]');
    function tampil() {
      var v = document.querySelector('input[name=jenis]:checked').value;
      document.getElementById('bagian-faq').hidden = v !== 'tanya-jawab';
    }
    jenis.forEach(function (r) { r.addEventListener('change', tampil); }); tampil();
  }

  // ---------- editor paket terbit
  var dp = document.getElementById('daftar-paket');
  if (dp) {
    function field(label, input) { return el('label', {}, [el('span', { text: label }), input]); }
    function paket(p) {
      var nama = el('input', { type: 'text', class: 'p-nama', maxlength: '60' }); nama.value = p.nama || '';
      var ket = el('input', { type: 'text', class: 'p-ket', maxlength: '120' }); ket.value = p.keterangan || '';
      var harga = el('input', { type: 'text', class: 'p-harga', maxlength: '60', placeholder: '2500000 atau Mulai Rp1,5 juta' }); harga.value = p.harga || '';
      var satuan = el('input', { type: 'text', class: 'p-satuan', maxlength: '30', placeholder: 'contoh: /judul' }); satuan.value = p.satuan || '';
      var fas = el('textarea', { rows: '5', class: 'p-fas', placeholder: 'Satu fasilitas per baris' }); fas.value = (p.fasilitas || []).join('\n');
      var ung = el('input', { type: 'checkbox', class: 'p-ung' }); ung.checked = !!p.unggulan;
      var pita = el('input', { type: 'text', class: 'p-pita', maxlength: '40', placeholder: 'contoh: Paling banyak dipilih' }); pita.value = p.pita || '';
      var tombol = el('input', { type: 'text', class: 'p-tombol', maxlength: '30' }); tombol.value = p.tombol || 'Pilih paket';
      var box = el('div', { class: 'kartu-paket' }, [
        el('div', { class: 'baris-atas' }, [
          el('b', { text: 'Paket' }), el('span', { style: 'flex:1' }),
          el('button', { type: 'button', class: 'btn garis kecil', 'aria-label': 'Geser ke kiri', text: '←', onclick: function () { if (box.previousElementSibling) { dp.insertBefore(box, box.previousElementSibling); } } }),
          el('button', { type: 'button', class: 'btn garis kecil', 'aria-label': 'Geser ke kanan', text: '→', onclick: function () { if (box.nextElementSibling) { dp.insertBefore(box.nextElementSibling, box); } } }),
          el('button', { type: 'button', class: 'btn merah kecil', text: 'Hapus', onclick: function () { window.tanya({ judul: 'Hapus paket ini?', tombol: 'Ya, hapus' }).then(function (ya) { if (ya) { box.remove(); } }); } })
        ]),
        field('Nama paket', nama), field('Keterangan singkat', ket),
        el('div', { class: 'row' }, [field('Harga', harga), field('Satuan (opsional)', satuan)]),
        field('Fasilitas (satu per baris)', fas),
        el('label', { class: 'cek-baris' }, [ung, el('span', { text: 'Tonjolkan paket ini (bingkai biru)' })]),
        el('div', { class: 'row' }, [field('Label pita (opsional)', pita), field('Teks tombol', tombol)])
      ]);
      dp.appendChild(box);
    }
    (window.PAKET || []).forEach(paket);
    document.getElementById('tambah-paket').addEventListener('click', function () { paket({ nama: 'Paket Baru', fasilitas: [], tombol: 'Pilih paket' }); });
    document.getElementById('form-paket').addEventListener('submit', function (ev) {
      var data = [];
      dp.querySelectorAll('.kartu-paket').forEach(function (b) {
        var nama = b.querySelector('.p-nama').value.trim();
        if (!nama) { return; }
        data.push({
          nama: nama, keterangan: b.querySelector('.p-ket').value.trim(), harga: b.querySelector('.p-harga').value.trim(),
          satuan: b.querySelector('.p-satuan').value.trim(),
          fasilitas: b.querySelector('.p-fas').value.split('\n').map(function (x) { return x.trim(); }).filter(Boolean),
          unggulan: b.querySelector('.p-ung').checked, pita: b.querySelector('.p-pita').value.trim(), tombol: b.querySelector('.p-tombol').value.trim()
        });
      });
      if (!data.length) { ev.preventDefault(); (window.notif ? window.notif('error', 'Minimal harus ada satu paket.') : alert('Minimal harus ada satu paket.')); return; }
      document.getElementById('paket-json').value = JSON.stringify(data);
    });
  }
})();
