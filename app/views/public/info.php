<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / <?= e($title) ?></span>
  <h1><?= e($title) ?></h1>
</div></section>
<div class="wadah" style="padding-top:48px;padding-bottom:96px;display:flex;flex-direction:column;gap:20px;align-items:flex-start">
  <p style="margin:0;font-size:18px;color:#3B4954;max-width:640px"><?= e($message) ?></p>
  <div style="display:flex;flex-wrap:wrap;gap:12px">
    <a class="btn" href="<?= e(url('/')) ?>">Ke beranda</a>
    <?php if ($wa = Site::waLink('Halo EduSupport, saya ingin bertanya.')): ?><a class="btn hijau" href="<?= e($wa) ?>" target="_blank" rel="noopener">Tanya lewat WhatsApp</a><?php endif; ?>
  </div>
</div>
