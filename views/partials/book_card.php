<?php
/** @var array $b */
[$bg, $fg] = cover_palette($b['title']);
$label = $label ?? 'EDUSUPPORT';
?>
<a href="<?= book_url($b) ?>" class="book-card">
  <?php if (!empty($b['cover'])): ?>
    <img class="cover cover-img" src="<?= url($b['cover']) ?>" alt="Kover buku <?= e($b['title']) ?>" loading="lazy">
  <?php else: ?>
    <div class="cover" style="background: <?= e($bg) ?>; color: <?= e($fg) ?>">
      <span class="cover-tag"><?= e($label) ?></span>
      <span class="cover-title"><?= e($b['title']) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($showCat) && $b['category'] !== ''): ?><span class="book-cat"><?= e($b['category']) ?></span><?php endif; ?>
  <span class="book-title"><?= e($b['title']) ?></span>
  <span class="book-author"><?= e($b['authors']) ?></span>
  <span class="book-price"><?= (int)$b['price'] > 0 ? rupiah($b['price']) : 'Hubungi kami' ?></span>
</a>
