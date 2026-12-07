<?php
/** @var array $old @var array $errors */
$o = fn($k, $d = '') => $old[$k] ?? $d;
$opsiPaket = Naskah::paketOptions();
$paketPilih = $o('paket', (function () use ($opsiPaket) {
    $p = trim((string) ($_GET['paket'] ?? ''));
    foreach ($opsiPaket as $n) {
        if ($p !== '' && (strcasecmp($n, $p) === 0 || strcasecmp($n, 'Paket ' . $p) === 0)) {
            return $n;
        }
    }
    foreach (Site::packages() as $pk) {
        if (!empty($pk['unggulan'])) {
            return $pk['nama'];
        }
    }
    return $opsiPaket[0];
})());
$penulisList = array_values(array_filter((array) ($old['penulis_list'] ?? [])));
if (!$penulisList) { $penulisList = ['']; }
$template = Site::setting('link_template_surat');
if ($template !== '' && !str_starts_with($template, 'http')) { $template = url($template); }
$maxMb = round(Naskah::maxBytes() / 1048576);
$wa = Site::waLink('Halo EduSupport, saya ingin konsultasi paket terbit.');
?>
<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / Kirim Naskah</span>
  <h1>Form kirim naskah</h1>
  <p style="margin:0;color:#E8F3FA">Lengkapi data di bawah ini untuk memulai proses penerbitan. Nomor resi langsung muncul setelah naskah terkirim.</p>
</div></section>
<div class="wadah" style="display:flex;flex-wrap:wrap;gap:28px;align-items:flex-start;padding-top:32px;padding-bottom:72px">
  <form class="formulir" method="post" action="<?= e(url('/kirim-naskah')) ?>" enctype="multipart/form-data" style="flex:999 1 560px;min-width:0" id="form-naskah">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Situs web<input type="text" name="situs" tabindex="-1" autocomplete="off"></label></div>
    <?php if ($errors): ?>
      <div class="galat" role="alert"><b>Periksa lagi isian berikut:</b><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <h2>1. Data pengirim</h2>
    <div class="baris">
      <label>Nama pengirim<input type="text" name="nama" value="<?= e($o('nama')) ?>" required maxlength="200" autocomplete="name" placeholder="Contoh: Budi Santoso"></label>
      <label>Email aktif<input type="email" name="email" value="<?= e($o('email')) ?>" required autocomplete="email" placeholder="budi@email.com"></label>
    </div>
    <div class="baris">
      <label>No. telepon / WhatsApp<input type="tel" name="whatsapp" value="<?= e($o('whatsapp')) ?>" required autocomplete="tel" placeholder="08123456789"></label>
      <label>Tanggal kirim<input type="text" value="<?= e(date('d/m/Y')) ?>" readonly aria-readonly="true"></label>
    </div>
    <label>Alamat lengkap (untuk pengiriman buku)<textarea name="alamat" rows="3" required placeholder="Alamat lengkap beserta kode pos"><?= e($o('alamat')) ?></textarea></label>

    <hr>
    <h2>2. Data naskah</h2>
    <label>Judul buku<input type="text" name="judul" value="<?= e($o('judul')) ?>" required maxlength="200" placeholder="Judul naskah Anda"></label>
    <fieldset class="penulis">
      <legend>Nama penulis (nama pena)</legend>
      <div id="daftar-penulis">
        <?php foreach ($penulisList as $i => $p): ?>
          <input type="text" name="penulis[]" value="<?= e($p) ?>" aria-label="Nama penulis <?= $i + 1 ?>" placeholder="<?= $i === 0 ? 'Boleh sama dengan nama pengirim' : 'Nama penulis ' . ($i + 1) ?>">
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn garis kecil" id="tambah-penulis">+ Tambah penulis</button>
    </fieldset>
    <label>Paket terbit
      <select name="paket"><?php foreach ($opsiPaket as $p): ?><option <?= $paketPilih === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?></select>
    </label>

    <div class="baris">
      <label class="unggah">Unggah naskah (PDF/DOC/DOCX)<input type="file" name="naskah" accept=".pdf,.doc,.docx" required><small>Maksimal <?= $maxMb ?> MB</small></label>
      <label class="unggah">Ide kover (opsional)<input type="file" name="ide_kover" accept=".jpg,.jpeg,.png,.pdf"><small>Gambar referensi kover, JPG/PNG/PDF</small></label>
    </div>
    <div class="kotak-surat">
      <b>Surat pernyataan penulis</b>
      <span>Unduh template, isi dan tanda tangani di atas meterai, lalu unggah kembali (PDF/JPG/PNG).</span>
      <?php if ($template): ?><a class="btn garis kecil" href="<?= e($template) ?>" download style="align-self:flex-start;border-color:#CF4A08;color:#CF4A08">Unduh template</a>
      <?php elseif ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" style="font-weight:700">Minta template lewat WhatsApp</a><?php endif; ?>
      <label class="unggah">File surat pernyataan yang sudah ditandatangani<input type="file" name="surat" accept=".pdf,.jpg,.jpeg,.png" required></label>
    </div>

    <label class="setuju"><input type="checkbox" name="setuju" value="1" <?= !empty($old['setuju']) ? 'checked' : '' ?> required> Saya menyatakan naskah ini karya asli dan menyetujui <a href="<?= e(url('/syarat-ketentuan')) ?>" target="_blank">syarat dan ketentuan</a> penerbitan.</label>
    <button class="btn besar" type="submit" id="tombol-kirim">Kirim naskah sekarang</button>
    <p class="muted-kecil">Mengunggah file ke Google Drive bisa memakan waktu sampai satu menit untuk file besar. Jangan tutup halaman ini.</p>
  </form>

  <aside style="flex:1 1 280px;display:flex;flex-direction:column;gap:20px">
    <div class="kartu-samping">
      <b>Setelah naskah dikirim</b>
      <ol><li>Nomor resi langsung tampil dan dikirim ke email Anda.</li><li>Tim editor memeriksa naskah dan mengonfirmasi paket.</li><li>Pantau setiap tahap di halaman <a href="<?= e(url('/lacak-resi')) ?>">Lacak Resi</a>.</li></ol>
    </div>
    <?php if ($wa): ?>
    <div class="kartu-samping biru">
      <b>Masih ragu memilih paket?</b>
      <span>Konsultasikan naskah Anda dulu, gratis.</span>
      <a class="btn hijau" href="<?= e($wa) ?>" target="_blank" rel="noopener" style="align-self:flex-start">Chat WhatsApp</a>
    </div>
    <?php endif; ?>
  </aside>
</div>
<script>
document.getElementById('tambah-penulis').addEventListener('click', function () {
  var box = document.getElementById('daftar-penulis');
  var n = box.querySelectorAll('input').length;
  if (n >= 8) { return; }
  var i = document.createElement('input');
  i.type = 'text'; i.name = 'penulis[]'; i.placeholder = 'Nama penulis ' + (n + 1); i.setAttribute('aria-label', 'Nama penulis ' + (n + 1));
  box.appendChild(i); i.focus();
});
document.getElementById('form-naskah').addEventListener('submit', function () {
  var b = document.getElementById('tombol-kirim'); b.disabled = true; b.textContent = 'Mengunggah naskah… mohon tunggu';
});
</script>
