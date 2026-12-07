<?php
/** @var array $books @var array $kats @var string $kat @var string $q @var int $page @var int $pages @var int $total */
$qs = fn(array $over) => '?' . http_build_query(array_filter(array_merge(['kategori' => $kat, 'q' => $q], $over), fn($v) => $v !== '' && $v !== null && $v !== 1));
?>
<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / Toko Buku</span>
  <h1>Toko Buku EduSupport</h1>
  <form class="cari" method="get" action="<?= e(url('/toko-buku')) ?>" role="search">
    <?php if ($kat !== ''): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, atau ISBN" aria-label="Cari buku">
    <button class="btn" type="submit">Cari</button>
  </form>
</div></section>
<div class="wadah toko">
  <aside aria-label="Kategori">
    <b style="margin:0 0 8px 14px">Kategori</b>
    <a href="<?= e(url('/toko-buku') . $qs(['kategori' => ''])) ?>" class="<?= $kat === '' ? 'aktif' : '' ?>">Semua</a>
    <?php foreach ($kats as $k): ?>
      <a href="<?= e(url('/toko-buku') . $qs(['kategori' => $k])) ?>" class="<?= $kat === $k ? 'aktif' : '' ?>"><?= e($k) ?></a>
    <?php endforeach; ?>
  </aside>
  <div class="isi">
    <p style="margin:0 0 24px;color:#52606D">Menampilkan <b style="color:#0F1F2A"><?= $total ?></b> buku<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?><?= $kat !== '' ? ' di kategori ' . e($kat) : '' ?>.</p>
    <?php if (!$books): ?>
      <div class="kosong">Belum ada buku yang cocok. Coba kata kunci atau kategori lain.</div>
    <?php else: ?>
      <div class="grid-buku"><?php $showKat = true; foreach ($books as $b) { require __DIR__ . '/_buku.php'; } ?></div>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
      <nav class="halaman-nav" aria-label="Halaman katalog">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php if ($i === $page): ?><span aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e(url('/toko-buku') . $qs(['hal' => $i])) ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </div>
</div>
