<?php
view('partials/header', ['title' => $title, 'bodyClass' => 'bg-soft']);
$g = settings()['general'];
$o = function ($k, $d = '') use ($old) {
    return e($old[$k] ?? $d);
};
$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : '';
};
$authors = array_values(array_filter((array)($old['authors'] ?? []), 'strlen')) ?: [''];
$selPkg = $old['paket'] ?? (string)input('paket', 'Paket Standar');
$waHelp = wa_link('Halo EduSupport, saya ingin konsultasi naskah sebelum memilih paket.');
$upIcon = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1D6FA3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>';
?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / Kirim Naskah</span>
    <h1>Form kirim naskah</h1>
    <p class="band-p">Lengkapi data di bawah ini untuk memulai proses penerbitan. Nomor resi langsung muncul setelah naskah terkirim.</p>
  </div>
</section>

<div class="wrap two-col">
  <?php if ($sent !== ''): ?>
    <div class="card sent-box">
      <span class="ok-big"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
      <h2>Naskah berhasil dikirim</h2>
      <p class="muted">Simpan nomor resi ini untuk memantau proses naskah Anda.</p>
      <div class="resi-big" data-copy-text><?= e($sent) ?></div>
      <div class="row-c">
        <a href="<?= url('lacak-resi') ?>?resi=<?= rawurlencode($sent) ?>" class="btn btn-orange">Lacak naskah</a>
        <?php $waSent = wa_link('Halo EduSupport, saya baru saja mengirim naskah. Nomor resi: ' . $sent);
        if ($waSent !== ''): ?><a href="<?= e($waSent) ?>" class="btn btn-green" target="_blank" rel="noopener">Konfirmasi ke WhatsApp admin</a><?php endif; ?>
        <a href="<?= url() ?>" class="btn btn-outline">Kembali ke beranda</a>
      </div>
    </div>
  <?php else: ?>
  <form class="card form-card" method="post" action="<?= url('kirim-naskah') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><strong>Naskah belum terkirim.</strong> Periksa isian yang ditandai merah di bawah.<?php if (isset($errors['naskah']) || isset($errors['kover']) || isset($errors['surat'])): ?> File perlu dipilih ulang.<?php endif; ?></div>
    <?php endif; ?>
    <h2>1. Data pengirim</h2>
    <div class="fgrid">
      <div class="field"><label for="f-nama">Nama pengirim</label><input id="f-nama" name="nama" type="text" value="<?= $o('nama') ?>" placeholder="Contoh: Budi Santoso" required><?= $err('nama') ?></div>
      <div class="field"><label for="f-email">Email aktif</label><input id="f-email" name="email" type="email" value="<?= $o('email') ?>" placeholder="budi@email.com" required><?= $err('email') ?></div>
      <div class="field"><label for="f-wa">No. telepon / WhatsApp</label><input id="f-wa" name="wa" type="tel" value="<?= $o('wa') ?>" placeholder="08123456789" required><?= $err('wa') ?></div>
      <div class="field"><label for="f-tgl">Tanggal kirim</label><input id="f-tgl" name="tanggal" type="date" value="<?= $o('tanggal', date('Y-m-d')) ?>"></div>
    </div>
    <div class="field"><label for="f-alamat">Alamat lengkap (untuk pengiriman buku)</label><textarea id="f-alamat" name="alamat" rows="3" placeholder="Alamat lengkap beserta kode pos" required><?= $o('alamat') ?></textarea><?= $err('alamat') ?></div>
    <div class="hr"></div>
    <h2>2. Data naskah</h2>
    <div class="field"><label for="f-judul">Judul buku</label><input id="f-judul" name="judul" type="text" value="<?= $o('judul') ?>" placeholder="Judul naskah Anda" required><?= $err('judul') ?></div>
    <div class="field">
      <span class="label">Nama penulis (nama pena)</span>
      <div class="authors" data-authors>
        <?php foreach ($authors as $i => $a): ?>
          <input type="text" name="authors[]" value="<?= e($a) ?>" aria-label="Nama penulis <?= $i + 1 ?>" placeholder="<?= $i === 0 ? 'Boleh sama dengan nama pengirim' : 'Nama penulis ' . ($i + 1) ?>">
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn-soft-orange" data-add-author>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah penulis</button>
      <?= $err('authors') ?>
    </div>
    <div class="field"><label for="f-paket">Paket terbit</label>
      <select id="f-paket" name="paket">
        <?php foreach ($packages as $p): ?><option<?= $selPkg === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
      </select><?= $err('paket') ?></div>
    <div class="fgrid">
      <div class="field"><span class="label">Unggah naskah (PDF/DOCX)</span>
        <label class="drop"><?= $upIcon ?><span data-file-label>Klik atau seret file naskah ke sini</span><span class="muted-xs">Maksimal <?= (int)$maxMb ?> MB</span><input type="file" name="naskah" accept=".pdf,.docx" required></label><?= $err('naskah') ?></div>
      <div class="field"><span class="label">Ide kover (opsional)</span>
        <label class="drop"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1D6FA3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span data-file-label>Unggah referensi gambar kover</span><span class="muted-xs">JPG, PNG, atau WEBP</span><input type="file" name="kover" accept="image/jpeg,image/png,image/webp"></label><?= $err('kover') ?></div>
    </div>
    <div class="surat">
      <div class="surat-head">
        <span class="surat-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg></span>
        <div><h3>Surat pernyataan penulis</h3><p>Unduh template, isi dan tanda tangani di atas meterai, lalu unggah kembali (PDF/JPG). Bila belum siap, surat bisa dikirim menyusul ke admin.</p></div>
      </div>
      <?php if (trim($g['template_surat']) !== ''): ?>
        <a href="<?= e($g['template_surat']) ?>" class="btn btn-outline-orange btn-sm" target="_blank" rel="noopener">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12M7 11l5 5 5-5M5 20h14"/></svg>Unduh template</a>
      <?php endif; ?>
      <label class="drop drop-orange"><span data-file-label>Klik atau seret surat pernyataan yang sudah ditandatangani</span><span class="muted-xs">Format: PDF, JPG, atau PNG</span><input type="file" name="surat" accept=".pdf,image/jpeg,image/png"></label><?= $err('surat') ?>
    </div>
    <label class="check"><input type="checkbox" name="setuju" value="1"<?= !empty($old['setuju']) ? ' checked' : '' ?> required> <span>Saya menyatakan naskah ini karya asli dan menyetujui syarat dan ketentuan penerbitan.</span></label>
    <?= $err('setuju') ?>
    <button type="submit" class="btn btn-orange btn-xl" data-busy-text="Mengirim naskah…">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7z"/></svg>Kirim naskah sekarang</button>
  </form>
  <?php endif; ?>

  <aside class="side">
    <div class="card side-card">
      <h2>Setelah naskah dikirim</h2>
      <ol class="numlist">
        <li><span>1</span>Nomor resi langsung tampil di layar. Simpan nomor itu.</li>
        <li><span>2</span>Tim editor memeriksa naskah dan mengonfirmasi paket.</li>
        <li><span>3</span>Pantau setiap tahap, dari editing sampai pengiriman, di halaman Lacak Resi.</li>
      </ol>
    </div>
    <?php if ($waHelp !== ''): ?>
    <div class="blue-card">
      <h2>Masih ragu memilih paket?</h2>
      <p>Konsultasikan naskah Anda dulu, gratis.</p>
      <a href="<?= e($waHelp) ?>" class="btn btn-green btn-sm" target="_blank" rel="noopener">Chat WhatsApp</a>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php view('partials/footer'); ?>
