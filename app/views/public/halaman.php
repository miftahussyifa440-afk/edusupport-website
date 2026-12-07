<?php
/** @var array $p */
$faq = $p['jenis'] === 'tanya-jawab' ? (json_decode($p['tanya_jawab'] ?: '[]', true) ?: []) : [];
?>
<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / <?= e($p['judul']) ?></span>
  <h1><?= e($p['judul']) ?></h1>
  <?php if ($p['diubah']): ?><span style="font-size:14px;color:#E8F3FA">Terakhir diperbarui: <?= e(substr($p['diubah'], 0, 10)) ?></span><?php endif; ?>
</div></section>
<div class="wadah" style="padding-top:40px;padding-bottom:72px">
  <?php if (trim($p['isi']) !== ''): ?><div class="prosa" style="margin-bottom:24px"><?= Site::prose($p['isi']) ?></div><?php endif; ?>
  <?php if ($faq): ?>
    <div class="faq">
      <?php foreach ($faq as $i => $item): ?>
        <details <?= $i === 0 ? 'open' : '' ?>><summary><?= e($item['q'] ?? '') ?></summary><p><?= nl2br(e($item['a'] ?? '')) ?></p></details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
