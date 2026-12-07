<?php /** @var string $resi @var array $n */ $wa = Site::waLink('Halo EduSupport, saya sudah mengirim naskah "' . $n['judul'] . '" dengan nomor resi ' . $resi . '.'); ?>
<div class="wadah" style="padding-top:56px;padding-bottom:88px">
  <div class="sukses">
    <span class="centang" aria-hidden="true">✓</span>
    <h1>Naskah berhasil dikirim</h1>
    <p>Simpan nomor resi ini untuk memantau proses naskah <b>"<?= e($n['judul']) ?>"</b>. Salinannya juga kami kirim ke <?= e($n['email']) ?>.</p>
    <div class="resi-besar"><?= e($resi) ?></div>
    <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center">
      <a class="btn besar" href="<?= e(url('/lacak-resi?resi=' . rawurlencode($resi))) ?>">Lacak naskah</a>
      <?php if ($wa): ?><a class="btn besar hijau" href="<?= e($wa) ?>" target="_blank" rel="noopener">Kabari admin lewat WhatsApp</a><?php endif; ?>
      <a class="btn besar putih" href="<?= e(url('/')) ?>">Kembali ke beranda</a>
    </div>
  </div>
</div>
