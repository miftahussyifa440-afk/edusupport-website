<?php /** @var array $b */ $src = Site::coverUrl($b); [$bg, $fg] = Site::placeholderColor($b['judul']); ?>
<a class="buku" href="<?= e(url('/' . $b['slug'])) ?>" data-kat="<?= e($b['kategori']) ?>">
  <div class="kover">
    <?php if ($src): ?><img src="<?= e($src) ?>" alt="Kover buku <?= e($b['judul']) ?>" loading="lazy">
    <?php else: ?><div class="ganti" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>"><small>EDUSUPPORT</small><span><?= e($b['judul']) ?></span></div><?php endif; ?>
  </div>
  <?php if (!empty($showKat)): ?><span class="kat"><?= e($b['kategori']) ?></span><?php endif; ?>
  <span class="jdl" <?= empty($showKat) ? 'style="margin-top:8px"' : '' ?>><?= e($b['judul']) ?></span>
  <span class="pns"><?= e($b['penulis']) ?></span>
  <span class="hrg"><?= e(Site::rupiah($b['harga'])) ?></span>
</a>
