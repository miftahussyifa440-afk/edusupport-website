<?php
/** @var string $tab */
$s = Site::settings();
$g = fn($k) => $s[$k] ?? '';
$sosial = Site::json('sosial') + ['Instagram' => '', 'Facebook' => '', 'YouTube' => '', 'LinkedIn' => '', 'TikTok' => ''];
$template = $g('link_template_surat');
?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px">
  <div><h1>Pengaturan</h1><p class="muted" style="margin:4px 0 0">Tersimpan di tab <b>Pengaturan</b> Google Sheet dan langsung berlaku di semua halaman.</p></div>
</div>
<nav class="tab-admin" aria-label="Bagian pengaturan">
  <a href="<?= e(url('/admin/pengaturan')) ?>" <?= $tab === 'umum' ? 'aria-current="page"' : '' ?>>Umum &amp; kontak</a>
  <a href="<?= e(url('/admin/pengaturan?tab=paket')) ?>" <?= $tab === 'paket' ? 'aria-current="page"' : '' ?>>Paket terbit</a>
  <a href="<?= e(url('/admin/pengaturan?tab=footer')) ?>" <?= $tab === 'footer' ? 'aria-current="page"' : '' ?>>Footer</a>
</nav>

<?php if ($tab === 'umum'): ?>
<form method="post" action="<?= e(url('/admin/pengaturan')) ?>" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
  <?= csrf_field() ?><input type="hidden" name="bagian" value="umum">
  <section class="card" style="flex:1 1 380px">
    <h2>Kontak</h2>
    <label>Nomor WhatsApp admin<input type="tel" name="whatsapp" value="<?= e($g('whatsapp')) ?>" placeholder="6281234567890"><small class="muted">Dipakai untuk tombol "Konsultasi gratis" dan bantuan.</small></label>
    <label>Nomor WhatsApp order buku<input type="tel" name="whatsapp_order" value="<?= e($g('whatsapp_order')) ?>" placeholder="6285393211727"><small class="muted">Tujuan tombol "Order" di halaman buku. Kosongkan untuk memakai nomor admin.</small></label>
    <label>Email admin<input type="email" name="email" value="<?= e($g('email')) ?>" placeholder="admin@cvedusupport.com"><small class="muted">Menerima pemberitahuan naskah baru dan ditampilkan di footer.</small></label>
    <label>Alamat kantor<textarea name="alamat" rows="3"><?= e($g('alamat')) ?></textarea></label>
    <label>Teks di garis atas website<input type="text" name="info_promo" value="<?= e($g('info_promo')) ?>" maxlength="120"></label>
  </section>
  <section class="card" style="flex:1 1 380px">
    <h2>Angka di beranda</h2>
    <p class="muted" style="margin:0">Tiga angka di bawah bagian atas beranda. Angkanya beranimasi menghitung naik, contoh isian: <code>250+</code>, <code>1.200</code>, <code>98%</code>.</p>
    <?php foreach (Site::stats() as $i => $st): ?>
      <div class="row">
        <label style="flex:0 1 120px">Angka <?= $i + 1 ?><input type="text" name="stat_angka[]" value="<?= e($st['angka'] ?? '') ?>" maxlength="12"></label>
        <label>Keterangan<input type="text" name="stat_teks[]" value="<?= e($st['teks'] ?? '') ?>" maxlength="60"></label>
      </div>
    <?php endforeach; ?>
    <h2 style="margin-top:8px">Template surat pernyataan</h2>
    <?php if ($template): ?><p style="margin:0">Template saat ini: <a href="<?= e(str_starts_with($template, 'http') ? $template : url($template)) ?>" target="_blank" rel="noopener"><?= e(basename($template)) ?></a></p><?php else: ?><p class="muted" style="margin:0">Belum ada. Penulis akan diarahkan minta template lewat WhatsApp.</p><?php endif; ?>
    <label>Unggah template baru (DOCX/DOC/PDF)<input type="file" name="template" accept=".docx,.doc,.pdf"></label>
  </section>
  <div class="btns" style="flex-basis:100%"><button class="btn" type="submit">Simpan pengaturan</button></div>
</form>
<?php elseif ($tab === 'paket'): ?>
<form method="post" action="<?= e(url('/admin/pengaturan?tab=paket')) ?>" id="form-paket" style="display:flex;flex-direction:column;gap:24px">
  <?= csrf_field() ?><input type="hidden" name="bagian" value="paket"><input type="hidden" name="paket" id="paket-json">
  <section class="card">
    <h2>Judul bagian di beranda</h2>
    <div class="row">
      <label>Judul<input type="text" name="paket_judul" value="<?= e(Site::setting('paket_judul', 'Harga jelas sejak awal')) ?>" maxlength="80"></label>
      <label>Kalimat di bawah judul<input type="text" name="paket_subjudul" value="<?= e(Site::setting('paket_subjudul', 'Semua paket sudah termasuk nomor resi untuk memantau proses.')) ?>" maxlength="160"></label>
    </div>
  </section>
  <section class="card">
    <h2>Daftar paket</h2>
    <p class="muted" style="margin:0">Harga boleh angka saja (contoh <code>2500000</code> → Rp2.500.000), teks bebas (contoh <code>Mulai Rp1,5 juta</code>), atau dikosongkan agar tampil "Hubungi kami". Nama paket juga menjadi pilihan di form Kirim Naskah.</p>
    <div id="daftar-paket" class="daftar-paket"></div>
    <button type="button" class="btn garis" id="tambah-paket" style="align-self:flex-start">+ Tambah paket</button>
  </section>
  <div class="btns"><button class="btn" type="submit">Simpan paket</button><a class="btn garis" href="<?= e(url('/#paket')) ?>" target="_blank" rel="noopener">Lihat di beranda</a></div>
</form>
<script>window.PAKET = <?= json_encode(Site::packages(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= e(url('assets/admin-form.js')) ?>?v=3"></script>
<?php else: ?>
<form method="post" action="<?= e(url('/admin/pengaturan?tab=footer')) ?>" id="form-footer" style="display:flex;flex-direction:column;gap:24px">
  <?= csrf_field() ?><input type="hidden" name="bagian" value="footer"><input type="hidden" name="footer_kolom" id="footer-json">
  <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
    <section class="card" style="flex:1 1 320px">
      <h2>Media sosial &amp; hak cipta</h2>
      <?php foreach ($sosial as $nama => $link): ?>
        <label><?= e($nama) ?><input type="url" name="sosial[<?= e($nama) ?>]" value="<?= e($link) ?>" placeholder="Kosongkan bila tidak dipakai"></label>
      <?php endforeach; ?>
      <label>Teks hak cipta<input type="text" name="hak_cipta" value="<?= e($g('hak_cipta')) ?>"></label>
      <p class="muted" style="margin:0">Alamat, WhatsApp, dan email di footer diambil dari tab <a href="<?= e(url('/admin/pengaturan')) ?>">Umum &amp; kontak</a>.</p>
    </section>
    <section class="card" style="flex:999 1 520px;min-width:0">
      <h2>Kolom tautan footer</h2>
      <p class="muted" style="margin:0">Ubah judul kolom, teks tautan, dan halaman tujuannya. Halaman baru dari menu <a href="<?= e(url('/admin/halaman')) ?>">Halaman</a> otomatis muncul di pilihan tujuan.</p>
      <div id="kolom-footer" class="kolom-footer"></div>
      <button type="button" class="btn garis" id="tambah-kolom" style="align-self:flex-start">+ Tambah kolom</button>
    </section>
  </div>
  <div class="btns"><button class="btn" type="submit">Simpan footer</button></div>
</form>
<script>
window.FOOTER = <?= json_encode(Site::json('footer_kolom'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
window.TUJUAN = <?= json_encode(Site::linkTargets(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
</script>
<script src="<?= e(url('assets/admin-form.js')) ?>?v=3"></script>
<?php endif; ?>
