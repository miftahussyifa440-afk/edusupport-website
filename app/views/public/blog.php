<?php /** @var array $rows */ ?>
<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / Blog</span>
  <h1>Kiat menulis dan menerbitkan</h1>
</div></section>
<div class="wadah" style="padding-top:40px;padding-bottom:72px">
  <?php if (!$rows): ?><div class="kosong">Belum ada artikel.</div><?php endif; ?>
  <div class="grid-artikel">
    <?php foreach ($rows as $a): ?>
      <a class="artikel" href="<?= e(url('/blog/' . $a['slug'])) ?>">
        <div class="smp"><?php if ($a['sampul_lokal'] && is_file(PUBLIC_PATH . '/' . $a['sampul_lokal'])): ?><img src="<?= e(url($a['sampul_lokal'])) ?>" alt="" loading="lazy"><?php endif; ?></div>
        <div class="isi"><span class="label"><?= e($a['label']) ?></span><b><?= e($a['judul']) ?></b><?php if ($a['ringkasan']): ?><span style="font-size:14px;color:#3B4954"><?= e($a['ringkasan']) ?></span><?php endif; ?><span style="font-size:13px;color:#52606D"><?= e(Site::tanggal($a['tanggal_terbit'])) ?></span></div>
      </a>
    <?php endforeach; ?>
  </div>
</div>
