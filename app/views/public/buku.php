<?php
/** @var array $b */
$src = Site::coverUrl($b);
[$bg, $fg] = Site::placeholderColor($b['judul']);
$link = url('/' . $b['slug']);
$wa = Site::waLink("Halo min Edu! \nSaya berminat untuk order '" . $b['judul'] . "' .", 'whatsapp_order');
$lain = array_slice(array_values(array_filter(Site::books(), fn($x) => $x['kategori'] === $b['kategori'] && $x['slug'] !== $b['slug'])), 0, 4);
?>
<div class="wadah" style="padding-top:20px;font-size:14px;color:#52606D">
  <a href="<?= e(url('/')) ?>" style="color:#52606D">Beranda</a> / <a href="<?= e(url('/toko-buku')) ?>" style="color:#52606D">Toko Buku</a>
  <?php if ($b['kategori']): ?> / <a href="<?= e(url('/toko-buku?kategori=' . rawurlencode($b['kategori']))) ?>" style="color:#52606D"><?= e($b['kategori']) ?></a><?php endif; ?>
  / <span style="color:#0F1F2A"><?= e($b['judul']) ?></span>
</div>
<div class="wadah detail">
  <div class="kiri">
    <div class="kover" style="box-shadow:0 20px 40px rgba(15,31,42,.14)">
      <?php if ($src): ?><img src="<?= e($src) ?>" alt="Kover buku <?= e($b['judul']) ?>">
      <?php else: ?><div class="ganti" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>;font-size:26px;padding:28px"><small>EDUSUPPORT</small><span><?= e($b['judul']) ?></span></div><?php endif; ?>
    </div>
  </div>
  <div class="kanan">
    <?php if ($b['kategori']): ?><span class="label" style="font-size:13px;padding:5px 12px;border-radius:999px"><?= e($b['kategori']) ?></span><?php endif; ?>
    <h1><?= e($b['judul']) ?></h1>
    <span style="color:#52606D">oleh <b style="color:#0F1F2A"><?= e($b['penulis']) ?></b></span>
    <div class="harga"><?= e(Site::rupiah($b['harga'])) ?></div>
    <?php if ($wa): ?><div><a class="btn besar hijau" href="<?= e($wa) ?>" target="_blank" rel="noopener"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L21 8H6"></path><circle cx="9" cy="20" r="1.3"></circle><circle cx="18" cy="20" r="1.3"></circle></svg>Order</a></div><?php endif; ?>
    <dl class="spesifikasi">
      <div><dt>Penulis</dt><dd><?= e($b['penulis']) ?></dd></div>
      <?php if ($b['isbn']): ?><div><dt>ISBN</dt><dd><?= e($b['isbn']) ?></dd></div><?php endif; ?>
      <?php if ($b['jumlah_halaman']): ?><div><dt>Jumlah halaman</dt><dd><?= e($b['jumlah_halaman']) ?> halaman</dd></div><?php endif; ?>
      <?php if ($b['ukuran_buku'] && isset(Site::UKURAN[$b['ukuran_buku']])): ?><div><dt>Ukuran</dt><dd><?= e(Site::UKURAN[$b['ukuran_buku']]['label']) ?></dd></div><?php endif; ?>
      <div><dt>Penerbit</dt><dd>CV EduSupport</dd></div>
    </dl>
    <div class="salin">
      <div><small style="color:#52606D;display:block">Link buku ini</small><b id="link-buku"><?= e(preg_replace('#^https?://#', '', $link)) ?></b></div>
      <button class="btn garis" type="button" onclick="navigator.clipboard.writeText('<?= e($link) ?>').then(()=>{this.textContent='Link tersalin'})">Salin link</button>
    </div>
  </div>
</div>
<?php if (trim($b['sinopsis']) !== ''): ?>
<section class="wadah" style="padding-bottom:56px">
  <h2 style="font-size:24px;margin:0 0 12px">Sinopsis</h2>
  <div class="prosa"><?= Site::prose($b['sinopsis']) ?></div>
</section>
<?php endif; ?>
<?php if ($lain): ?>
<section class="bagian abu"><div class="wadah">
  <div class="kepala"><h2 class="judul" style="font-size:24px">Buku lain di kategori ini</h2><a href="<?= e(url('/toko-buku?kategori=' . rawurlencode($b['kategori']))) ?>">Lihat semua</a></div>
  <div class="grid-buku"><?php foreach ($lain as $b) { require __DIR__ . '/_buku.php'; } ?></div>
</div></section>
<?php endif; ?>
