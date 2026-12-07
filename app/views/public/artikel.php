<?php /** @var array $a */ ?>
<article class="wadah" style="max-width:860px;padding-top:28px;padding-bottom:72px">
  <div style="font-size:14px;color:#52606D"><a href="<?= e(url('/')) ?>" style="color:#52606D">Beranda</a> / <a href="<?= e(url('/blog')) ?>" style="color:#52606D">Blog</a></div>
  <span class="label" style="display:inline-block;margin-top:20px"><?= e($a['label']) ?></span>
  <h1 style="font-size:clamp(28px,4vw,40px);line-height:1.2;margin:12px 0 8px"><?= e($a['judul']) ?></h1>
  <p style="margin:0 0 24px;color:#52606D"><?= e(Site::tanggal($a['tanggal_terbit'])) ?></p>
  <?php if ($a['sampul_lokal'] && is_file(PUBLIC_PATH . '/' . $a['sampul_lokal'])): ?><img src="<?= e(url($a['sampul_lokal'])) ?>" alt="" style="width:100%;border-radius:14px;margin-bottom:28px"><?php endif; ?>
  <div class="prosa" style="max-width:none"><?= Site::prose($a['isi']) ?></div>
  <div style="margin-top:40px;display:flex;flex-wrap:wrap;gap:12px"><a class="btn garis" href="<?= e(url('/blog')) ?>">Artikel lainnya</a><a class="btn" href="<?= e(url('/kirim-naskah')) ?>">Terbitkan naskah Anda</a></div>
</article>
