<?php
/** @var array $book */
view('partials/header', ['title' => $title, 'active' => 'toko', 'metaDesc' => $metaDesc,
    'ogImage' => !empty($book['cover']) ? full_url($book['cover']) : '']);
[$bg, $fg] = cover_palette($book['title']);
$price = (int)$book['price'];
$link = display_url($book['slug']);
$waBuy = wa_link('Halo EduSupport, saya ingin membeli buku "' . $book['title'] . '"'
    . ($price > 0 ? ' (' . rupiah($price) . ')' : '') . '. ' . full_url($book['slug']));
?>
<?php if (empty($book['show_shop'])): ?>
  <div class="wrap"><p class="note-draft">Pratinjau admin: buku ini belum tampil di Toko Buku.</p></div>
<?php endif; ?>
<div class="wrap crumb-line">
  <a href="<?= url() ?>">Beranda</a> / <a href="<?= url('toko-buku') ?>">Toko Buku</a>
  <?php if ($book['category'] !== ''): ?> / <a href="<?= url('toko-buku') ?>?kategori=<?= rawurlencode($book['category']) ?>"><?= e($book['category']) ?></a><?php endif; ?>
  / <span><?= e($book['title']) ?></span>
</div>

<section class="wrap book-detail">
  <div class="bd-cover">
    <?php if (!empty($book['cover'])): ?>
      <img src="<?= url($book['cover']) ?>" alt="Kover buku <?= e($book['title']) ?>">
    <?php else: ?>
      <div class="cover-lg" style="background: <?= e($bg) ?>; color: <?= e($fg) ?>">
        <span class="cover-tag">EDUSUPPORT</span>
        <div><div class="cl-title"><?= e($book['title']) ?></div><div class="cl-author"><?= e($book['authors']) ?></div></div>
      </div>
    <?php endif; ?>
  </div>

  <div class="bd-info">
    <?php if ($book['category'] !== ''): ?><span class="pill"><?= e($book['category']) ?></span><?php endif; ?>
    <h1><?= e($book['title']) ?></h1>
    <?php if ($book['authors'] !== ''): ?><span class="by">oleh <strong><?= e($book['authors']) ?></strong></span><?php endif; ?>
    <div class="bd-price"><?= $price > 0 ? rupiah($price) : 'Hubungi kami' ?></div>
    <div class="bd-actions">
      <?php if ($price > 0): ?>
        <button type="button" class="btn btn-blue btn-lg" data-add-cart="<?= e(json_encode(['id' => $book['id'], 'title' => $book['title'], 'price' => $price])) ?>">Tambah ke keranjang</button>
      <?php endif; ?>
      <?php if ($waBuy !== ''): ?>
        <a href="<?= e($waBuy) ?>" class="btn btn-green btn-lg" target="_blank" rel="noopener">Beli lewat WhatsApp</a>
      <?php endif; ?>
    </div>
    <p class="added" data-added hidden role="status">Buku masuk keranjang. <a href="<?= url('keranjang') ?>">Lihat keranjang</a></p>

    <dl class="specs">
      <?php if ($book['authors'] !== ''): ?><div><dt>Penulis</dt><dd><?= e($book['authors']) ?></dd></div><?php endif; ?>
      <?php if ($book['isbn'] !== ''): ?><div><dt>ISBN</dt><dd><?= e($book['isbn']) ?></dd></div><?php endif; ?>
      <?php if ((int)$book['pages'] > 0): ?><div><dt>Jumlah halaman</dt><dd><?= (int)$book['pages'] ?> halaman</dd></div><?php endif; ?>
      <?php if (!empty($book['size']) && isset(BOOK_SIZES[$book['size']])): ?><div><dt>Ukuran</dt><dd><?= e(BOOK_SIZES[$book['size']]['label']) ?></dd></div><?php endif; ?>
      <?php if ($book['category'] !== ''): ?><div><dt>Kategori</dt><dd><?= e($book['category']) ?></dd></div><?php endif; ?>
      <div><dt>Penerbit</dt><dd>CV EduSupport</dd></div>
    </dl>

    <div class="linkbox">
      <div><span class="lb-label">Link buku ini</span><div class="lb-url"><?= e($link) ?></div></div>
      <button type="button" class="btn btn-outline" data-copy="<?= e(full_url($book['slug'])) ?>">Salin link</button>
    </div>
  </div>
</section>

<?php if (trim($book['synopsis']) !== ''): ?>
<section class="wrap synopsis">
  <h2>Sinopsis</h2>
  <div class="prose"><?= nl2p($book['synopsis']) ?></div>
</section>
<?php endif; ?>

<?php if ($related): ?>
<section class="soft">
  <div class="wrap sec">
    <div class="sec-head"><h2 class="h-sm">Buku lain di kategori ini</h2><a href="<?= url('toko-buku') ?>?kategori=<?= rawurlencode($book['category']) ?>" class="link-b">Lihat semua</a></div>
    <div class="book-grid g4">
      <?php foreach ($related as $b) view('partials/book_card', ['b' => $b]); ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php view('partials/footer'); ?>
