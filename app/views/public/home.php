<?php
$terbaru = Site::newest();
$kats = array_values(array_unique(array_column($terbaru, 'kategori')));
$artikel = Site::homeArticles();
$jumlahBuku = count(Site::books());
?>
<section class="hero"><div class="wadah">
  <div class="teks">
    <h1>Wujudkan Buku Impianmu Bersama <span>EduSupport</span>.</h1>
    <p>Layanan penerbitan lengkap dari naskah mentah hingga buku cetak di tangan pembaca. Kami urus editing, layout, hingga ISBN.</p>
    <div style="display:flex;flex-wrap:wrap;gap:12px">
      <a class="btn besar" href="<?= e(url('/kirim-naskah')) ?>">Mulai Submit Naskah</a>
      <a class="btn besar putih" href="<?= e(url('/lacak-resi')) ?>">Cek Status Buku</a>
    </div>
    <ul class="cek"><li>ISBN resmi Perpusnas</li><li>Anggota resmi IKAPI</li><li>Terindeks Google Scholar</li><li>Pantau lewat nomor resi</li><li>Konsultasi gratis</li></ul>
  </div>
  <div class="gambar">
    <?php require __DIR__ . '/_maskot.php'; ?>
    <div class="chip" aria-hidden="true" style="margin:150px 0 0 -250px"><span style="width:34px;height:34px;border-radius:17px;background:#DCFCE7;color:#15803D;display:flex;align-items:center;justify-content:center;font-weight:800">✓</span><span><small style="display:block;color:#52606D">Status Naskah</small><b>Siap Terbit</b></span></div>
    <div class="chip" aria-hidden="true" style="margin:-200px 0 0 -250px"><b style="background:#1D6FA3;color:#fff;padding:3px 8px;border-radius:6px;font-size:11px">ISBN</b><b>Terdaftar di Perpusnas</b></div>
  </div>
</div></section>

<section class="bagian abu" style="padding:0"><div class="wadah angka">
  <?php foreach (Site::stats() as $st): $angka = (string) ($st['angka'] ?? ''); preg_match('/^(\D*)([\d.]+)(.*)$/u', $angka, $m); ?>
    <div><b <?= $m ? 'data-hitung="' . e(str_replace('.', '', $m[2])) . '" data-awal="' . e($m[1]) . '" data-akhir="' . e($m[3]) . '"' : '' ?>><?= e($angka) ?></b><span><?= e($st['teks'] ?? '') ?></span></div>
  <?php endforeach; ?>
</div></section>

<section class="bagian"><div class="wadah">
  <div class="kepala">
    <div><span class="alis">Toko Buku</span><h2 class="judul">Buku terbaru</h2></div>
    <a class="btn garis" href="<?= e(url('/toko-buku')) ?>">Lihat katalog</a>
  </div>
  <?php if (!$terbaru): ?>
    <div class="kosong">Belum ada buku yang ditampilkan di sini. Admin bisa memilihnya di menu Buku → "Buku terbaru".</div>
  <?php else: ?>
    <?php if (count($kats) > 1): ?>
    <div class="chips" role="group" aria-label="Saring kategori">
      <button type="button" class="aktif" data-filter="">Semua</button>
      <?php foreach ($kats as $k): ?><button type="button" data-filter="<?= e($k) ?>"><?= e($k) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="geser" data-geser>
      <div class="geser-jendela"><div class="geser-trek trek-buku" id="terbaru">
        <?php foreach ($terbaru as $b) { require __DIR__ . '/_buku.php'; } ?>
      </div></div>
      <div class="geser-nav"><button type="button" class="geser-tombol" data-geser-mundur aria-label="Sebelumnya">&#8249;</button><button type="button" class="geser-tombol" data-geser-maju aria-label="Berikutnya">&#8250;</button></div>
    </div>
  <?php endif; ?>
</div></section>

<section class="bagian abu" id="paket"><div class="wadah">
  <div style="text-align:center"><span class="alis">Paket Terbit</span><h2 class="judul"><?= e(Site::setting('paket_judul', 'Harga jelas sejak awal')) ?></h2><p style="color:#52606D;margin:8px 0 0"><?= e(Site::setting('paket_subjudul', 'Semua paket sudah termasuk nomor resi untuk memantau proses.')) ?></p></div>
  <div class="geser geser-paket" data-geser data-jeda="4200">
  <div class="geser-jendela"><div class="geser-trek paket">
    <?php foreach (Site::packages() as $pk): $utama = !empty($pk['unggulan']); ?>
      <div class="kartu <?= $utama ? 'utama' : '' ?>">
        <?php if (!empty($pk['pita'])): ?><span class="pita"><?= e($pk['pita']) ?></span><?php endif; ?>
        <div><h3><?= e($pk['nama'] ?? '') ?></h3><?php if (!empty($pk['keterangan'])): ?><span style="color:#52606D;font-size:14px"><?= e($pk['keterangan']) ?></span><?php endif; ?></div>
        <div class="harga" <?= $utama ? 'style="color:#1D6FA3"' : '' ?>><?= e(Site::priceLabel((string) ($pk['harga'] ?? ''))) ?><?php if (!empty($pk['satuan']) && trim((string) ($pk['harga'] ?? '')) !== ''): ?><small style="font-size:15px;font-weight:600;color:#52606D"> <?= e($pk['satuan']) ?></small><?php endif; ?></div>
        <ul><?php foreach ((array) ($pk['fasilitas'] ?? []) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
        <a class="btn <?= $utama ? '' : 'garis' ?>" <?= $utama ? 'style="background:#1D6FA3"' : '' ?> href="<?= e(url('/kirim-naskah?paket=' . rawurlencode($pk['nama'] ?? ''))) ?>"><?= e(($pk['tombol'] ?? '') ?: 'Pilih paket') ?></a>
      </div>
    <?php endforeach; ?>
  </div></div>
  <div class="geser-nav"><button type="button" class="geser-tombol" data-geser-mundur aria-label="Sebelumnya">&#8249;</button><button type="button" class="geser-tombol" data-geser-maju aria-label="Berikutnya">&#8250;</button></div>
  </div>
</div></section>

<?php if ($artikel): ?>
<section class="bagian"><div class="wadah">
  <div class="kepala"><div><span class="alis">Berita &amp; Blog</span><h2 class="judul">Kiat menulis dan menerbitkan</h2></div><a class="btn garis" href="<?= e(url('/blog')) ?>">Semua artikel</a></div>
  <div class="grid-artikel">
    <?php foreach ($artikel as $a): ?>
      <a class="artikel" href="<?= e(url('/blog/' . $a['slug'])) ?>">
        <div class="smp"><?php if ($a['sampul_lokal'] && is_file(PUBLIC_PATH . '/' . $a['sampul_lokal'])): ?><img src="<?= e(url($a['sampul_lokal'])) ?>" alt="" loading="lazy"><?php endif; ?></div>
        <div class="isi"><span class="label"><?= e($a['label']) ?></span><b><?= e($a['judul']) ?></b><span style="font-size:13px;color:#52606D"><?= e(Site::tanggal($a['tanggal_terbit'])) ?></span></div>
      </a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<script>
(function () {
  var els = document.querySelectorAll('[data-hitung]');
  if (!els.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  var fmt = function (n) { return n.toLocaleString('id-ID'); };
  var jalan = function (el) {
    var target = parseInt(el.dataset.hitung, 10), t0 = null, dur = 1600;
    var step = function (t) {
      if (!t0) { t0 = t; }
      var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = el.dataset.awal + fmt(Math.round(target * e)) + el.dataset.akhir;
      if (p < 1) { requestAnimationFrame(step); }
    };
    requestAnimationFrame(step);
  };
  els.forEach(function (el) { el.textContent = el.dataset.awal + '0' + el.dataset.akhir; });
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { jalan(en.target); io.unobserve(en.target); } });
  }, { threshold: 0.4 });
  els.forEach(function (el) { io.observe(el); });
})();
document.querySelectorAll('[data-filter]').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('aktif', x === b); });
    document.querySelectorAll('#terbaru .buku:not([data-salinan])').forEach(function (k) {
      k.style.display = (!b.dataset.filter || k.dataset.kat === b.dataset.filter) ? '' : 'none';
    });
    var g = document.querySelector('#terbaru').closest('[data-geser]');
    if (g && g.geserUlang) { g.geserUlang(); }
  });
});
</script>
