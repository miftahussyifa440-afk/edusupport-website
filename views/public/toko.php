<?php
view('partials/header', ['title' => $title, 'active' => 'toko']);
$qs = function (array $over) use ($q, $cat, $sort) {
    $p = array_filter(array_merge(['q' => $q, 'kategori' => $cat, 'urut' => $sort === 'terbaru' ? '' : $sort], $over), 'strlen');
    return url('toko-buku') . ($p ? '?' . http_build_query($p) : '');
};
?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / Toko Buku</span>
    <h1>Toko Buku EduSupport</h1>
    <form class="search" action="<?= url('toko-buku') ?>" method="get" role="search" id="cari">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="<?= e($q) ?>" aria-label="Cari judul buku" placeholder="Cari judul, penulis, atau ISBN">
      <?php if ($cat !== ''): ?><input type="hidden" name="kategori" value="<?= e($cat) ?>"><?php endif; ?>
      <button type="submit" class="btn btn-orange">Cari</button>
    </form>
  </div>
</section>

<div class="wrap shop">
  <aside class="shop-cats">
    <h2>Kategori</h2>
    <a href="<?= e($qs(['kategori' => '', 'hal' => ''])) ?>" class="<?= $cat === '' ? 'on' : '' ?>"><span>Semua</span><span><?= $counts[''] ?></span></a>
    <?php foreach ($cats as $c): ?>
      <a href="<?= e($qs(['kategori' => $c, 'hal' => ''])) ?>" class="<?= $cat === $c ? 'on' : '' ?>"><span><?= e($c) ?></span><span><?= (int)($counts[$c] ?? 0) ?></span></a>
    <?php endforeach; ?>
  </aside>

  <div class="shop-main">
    <div class="shop-bar">
      <span class="muted">Menampilkan <strong><?= $total ?></strong> buku<?= $q !== '' ? ' untuk “' . e($q) . '”' : '' ?></span>
      <form method="get" action="<?= url('toko-buku') ?>" class="sort">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <?php if ($cat !== ''): ?><input type="hidden" name="kategori" value="<?= e($cat) ?>"><?php endif; ?>
        <label for="urut">Urutkan</label>
        <select id="urut" name="urut" data-autosubmit>
          <?php foreach (['terbaru' => 'Terbaru', 'murah' => 'Harga terendah', 'mahal' => 'Harga tertinggi', 'judul' => 'Judul A–Z'] as $k => $v): ?>
            <option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-outline btn-sm">Terapkan</button></noscript>
      </form>
    </div>

    <?php if ($books): ?>
      <div class="book-grid g4">
        <?php foreach ($books as $b) view('partials/book_card', ['b' => $b, 'showCat' => true]); ?>
      </div>
    <?php else: ?>
      <div class="empty-box"><?= $counts[''] === 0 ? 'Katalog buku sedang disiapkan. Silakan kembali lagi nanti.' : 'Belum ada buku yang cocok. Coba kata kunci atau kategori lain.' ?></div>
    <?php endif; ?>

    <?php if ($pagesN > 1): ?>
      <nav class="pager" aria-label="Halaman katalog">
        <?php for ($i = 1; $i <= $pagesN; $i++): ?>
          <a href="<?= e($qs(['hal' => $i > 1 ? (string)$i : ''])) ?>" class="<?= $i === $hal ? 'on' : '' ?>"<?= $i === $hal ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($hal < $pagesN): ?><a class="next" href="<?= e($qs(['hal' => (string)($hal + 1)])) ?>">Berikutnya</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div>
</div>
<?php view('partials/footer'); ?>
