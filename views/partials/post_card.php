<?php
/** @var array $p */
$tints = ['#E3F2FB', '#FBEADF', '#E4EFE6', '#EDE9FE'];
$tint = $tints[($i ?? 0) % count($tints)];
?>
<a href="<?= post_url($p) ?>" class="post-card">
  <?php if (!empty($p['cover'])): ?>
    <img class="post-img" src="<?= url($p['cover']) ?>" alt="" loading="lazy">
  <?php else: ?>
    <div class="post-img" style="background: <?= $tint ?>"></div>
  <?php endif; ?>
  <div class="post-body">
    <span class="tag"><?= e($p['label']) ?></span>
    <h3><?= e($p['title']) ?></h3>
    <?php if (!empty($p['excerpt'])): ?><p><?= e($p['excerpt']) ?></p><?php endif; ?>
    <span class="muted-sm"><?= e(tgl($p['date'])) ?></span>
  </div>
</a>
