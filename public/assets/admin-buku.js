/* Admin → Buku: link otomatis dari judul + potong/atur kover sebelum diunggah */
(function () {
  var judul = document.getElementById('judul');
  function slugify(t) {
    var s = (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
      .replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
    return s || 'judul-buku';
  }
  var slugEl = document.getElementById('slug');
  var slugManual = !!(slugEl && slugEl.value.trim() !== '');
  function updateLink() {
    // Buku baru: link mengikuti judul sampai diubah manual. Buku lama: link tetap.
    if (!slugEl || slugManual || window.SLUG_TETAP) { return; }
    slugEl.value = slugify(judul.value);
  }
  if (slugEl) {
    slugEl.addEventListener('input', function () { slugManual = slugEl.value.trim() !== ''; });
    slugEl.addEventListener('blur', function () { if (slugEl.value.trim() !== '') { slugEl.value = slugify(slugEl.value); } });
  }
  judul.addEventListener('input', updateLink);

  var canvas = document.getElementById('kanvas');
  var ctx = canvas.getContext('2d');
  var fileIn = document.getElementById('kover-file');
  var zoom = document.getElementById('zoom');
  var atur = document.getElementById('atur');
  var lama = document.getElementById('kover-lama');
  var kosong = document.getElementById('kover-kosong');
  var img = null, ox = 0, oy = 0;
  var W = 440;

  function ratio() {
    var r = document.querySelector('input[name="ukuran_buku"]:checked');
    return r ? parseFloat(r.dataset.h) / parseFloat(r.dataset.w) : 21 / 14.8;
  }
  function baseScale(cw, ch) { return Math.max(cw / img.width, ch / img.height); }
  function clamp(cw, ch, s) {
    var iw = img.width * s, ih = img.height * s;
    ox = Math.min(0, Math.max(cw - iw, ox));
    oy = Math.min(0, Math.max(ch - ih, oy));
  }
  function draw(target, tw, th) {
    var t = target.getContext('2d');
    var f = tw / W;
    var s = baseScale(W, W * ratio()) * (zoom.value / 100);
    t.fillStyle = '#fff';
    t.fillRect(0, 0, tw, th);
    t.drawImage(img, ox * f, oy * f, img.width * s * f, img.height * s * f);
  }
  function render() {
    canvas.height = Math.round(W * ratio());
    if (!img) { return; }
    var s = baseScale(W, canvas.height) * (zoom.value / 100);
    clamp(W, canvas.height, s);
    draw(canvas, W, canvas.height);
  }
  function center() {
    var ch = Math.round(W * ratio());
    var s = baseScale(W, ch) * (zoom.value / 100);
    ox = (W - img.width * s) / 2;
    oy = (ch - img.height * s) / 2;
  }

  fileIn.addEventListener('change', function () {
    var f = fileIn.files[0];
    if (!f) { return; }
    if (f.size > 15 * 1024 * 1024) { (window.notif ? window.notif('error', 'Ukuran file maksimal 15 MB.') : alert('Ukuran file maksimal 15 MB.')); return; }
    var r = new FileReader();
    r.onload = function () {
      var i = new Image();
      i.onload = function () {
        if (i.width < 300) { (window.notif ? window.notif('error', 'Gambar terlalu kecil. Lebar minimal 300 piksel, disarankan 1000 piksel.') : alert('Gambar terlalu kecil.')); return; }
        img = i; zoom.value = 100; center();
        if (lama) { lama.hidden = true; }
        kosong.hidden = true; canvas.hidden = false; atur.hidden = false;
        render();
      };
      i.src = r.result;
    };
    r.readAsDataURL(f);
  });
  zoom.addEventListener('input', function () {
    if (!img) { return; }
    var ch = canvas.height, before = baseScale(W, ch) * (parseFloat(zoom.dataset.prev || 100) / 100);
    var after = baseScale(W, ch) * (zoom.value / 100);
    ox = W / 2 - (W / 2 - ox) * after / before;
    oy = ch / 2 - (ch / 2 - oy) * after / before;
    zoom.dataset.prev = zoom.value;
    render();
  });
  document.getElementById('reset').addEventListener('click', function () { zoom.value = 100; zoom.dataset.prev = 100; center(); render(); });
  document.querySelectorAll('input[name="ukuran_buku"]').forEach(function (r) { r.addEventListener('change', function () { if (img) { center(); } render(); }); });

  var drag = null;
  canvas.addEventListener('pointerdown', function (e) { if (!img) { return; } drag = { x: e.clientX, y: e.clientY, ox: ox, oy: oy }; canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', function (e) {
    if (!drag) { return; }
    var k = W / canvas.getBoundingClientRect().width;
    ox = drag.ox + (e.clientX - drag.x) * k;
    oy = drag.oy + (e.clientY - drag.y) * k;
    render();
  });
  canvas.addEventListener('pointerup', function () { drag = null; });

  canvas.hidden = !img;
  document.getElementById('form-buku').addEventListener('submit', function () {
    if (img) {
      var out = document.createElement('canvas');
      out.width = 1200;
      out.height = Math.round(1200 * ratio());
      draw(out, out.width, out.height);
      document.getElementById('kover-data').value = out.toDataURL('image/jpeg', 0.88);
    }
    var b = document.getElementById('simpan');
    b.disabled = true;
    b.textContent = 'Menyimpan ke Google Drive…';
  });
})();
