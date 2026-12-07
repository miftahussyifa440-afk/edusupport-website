<?php
/** @var array $steps */
$done = count(array_filter($steps));
$num = fn(bool $ok, int $n) => '<span class="num' . ($ok ? ' ok' : '') . '" aria-hidden="true">' . ($ok ? '✓' : $n) . '</span>';
$badge = fn(bool $ok) => '<span class="status' . ($ok ? ' ok' : '') . '">' . ($ok ? 'Selesai' : 'Belum') . '</span>';
?>
<div>
  <h1>Setup website</h1>
  <p class="muted" style="margin:4px 0 0">Lima langkah menghubungkan website dengan Google Drive EduSupport. Sudah selesai: <?= $done ?> dari 5.</p>
</div>

<section class="card step">
  <?= $num($steps['akun'], 1) ?>
  <div class="body">
    <h2>Akun admin</h2>
    <?= $badge($steps['akun']) ?>
    <?php if ($steps['akun']): ?>
      <p class="muted" style="margin:0">Akun admin <strong><?= e(Store::get('admin_user')) ?></strong> sudah dibuat.</p>
    <?php else: ?>
      <p class="muted" style="margin:0">Kode setup ada di file <strong>app/config.php</strong> (baris <code>kode_setup</code>). Buka lewat cPanel → File Manager.</p>
      <form method="post" action="<?= e(url('/admin/setup/akun')) ?>" style="display:flex;flex-direction:column;gap:14px">
        <?= csrf_field() ?>
        <label>Kode setup<input type="text" name="kode_setup" required autocomplete="off"></label>
        <div class="row">
          <label>Nama pengguna<input type="text" name="username" required pattern="[A-Za-z0-9_.\-]{4,30}" autocomplete="username"></label>
          <label>Kata sandi (min. 10 karakter)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
          <label>Ulangi kata sandi<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
        </div>
        <div class="btns"><button class="btn" type="submit">Buat akun admin</button></div>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php if ($steps['akun']): ?>
<section class="card step">
  <?= $num($steps['google_client'], 2) ?>
  <div class="body">
    <h2>Kunci aplikasi dari Google Cloud</h2>
    <?= $badge($steps['google_client']) ?>
    <p class="muted" style="margin:0">Saat membuat <em>OAuth Client</em> (jenis <em>Web application</em>) di Google Cloud, tempel alamat ini di <strong>Authorized redirect URIs</strong>:</p>
    <div class="copy"><?= e(Google::redirectUri()) ?></div>
    <form method="post" action="<?= e(url('/admin/setup/google')) ?>" style="display:flex;flex-direction:column;gap:14px">
      <?= csrf_field() ?>
      <div class="row">
        <label>Client ID<input type="text" name="client_id" value="<?= e(Store::get('google_client_id', '')) ?>" placeholder="xxxx.apps.googleusercontent.com" required autocomplete="off"></label>
        <label>Client Secret<input type="password" name="client_secret" placeholder="<?= Store::get('google_client_secret') ? 'Tersimpan — isi lagi untuk mengganti' : 'GOCSPX-...' ?>" required autocomplete="off"></label>
      </div>
      <div class="btns"><button class="btn biru" type="submit">Simpan kunci</button></div>
    </form>
  </div>
</section>

<section class="card step">
  <?= $num($steps['google_connect'], 3) ?>
  <div class="body">
    <h2>Hubungkan Google Drive</h2>
    <?= $badge($steps['google_connect']) ?>
    <?php if ($steps['google_connect']): ?>
      <p class="muted" style="margin:0">Terhubung<?= Store::get('google_email') ? ' dengan akun <strong>' . e(Store::get('google_email')) . '</strong>' : '' ?>. Website hanya bisa membuka file dan folder yang dibuatnya sendiri, bukan seluruh isi Drive.</p>
      <div class="btns">
        <a class="btn garis" href="<?= e(url('/admin/google/connect')) ?>">Hubungkan ulang</a>
        <form method="post" action="<?= e(url('/admin/google/putus')) ?>" data-konfirmasi="Website tidak bisa membaca data buku, blog, dan naskah sampai Google Drive dihubungkan lagi." data-judul="Putus koneksi Google Drive?" data-tombol="Ya, putuskan" data-proses="Memutus koneksi…"><?= csrf_field() ?><button class="btn merah" type="submit">Putus koneksi</button></form>
      </div>
    <?php elseif ($steps['google_client']): ?>
      <p class="muted" style="margin:0">Masuk dengan akun Google milik EduSupport. Jika muncul peringatan "Google hasn't verified this app", pilih <strong>Advanced → Go to … (unsafe)</strong>. Itu wajar untuk aplikasi milik sendiri.</p>
      <div class="btns"><a class="btn" href="<?= e(url('/admin/google/connect')) ?>">Hubungkan Google Drive</a></div>
    <?php else: ?>
      <p class="muted" style="margin:0">Selesaikan langkah 2 dulu.</p>
    <?php endif; ?>
  </div>
</section>

<section class="card step">
  <?= $num($steps['database'], 4) ?>
  <div class="body">
    <h2>Buat database di Google Drive</h2>
    <?= $badge($steps['database']) ?>
    <p class="muted" style="margin:0">Membuat folder <strong>Website EduSupport</strong> (berisi Kover Buku, Naskah Masuk, Gambar Blog, Gambar Halaman) dan Google Sheet <strong>Database Website EduSupport</strong> dengan tab: <?= e(implode(', ', array_keys(Db::schema()))) ?>.</p>
    <?php if ($steps['database']): ?>
      <div class="btns">
        <a class="btn garis" target="_blank" rel="noopener" href="https://docs.google.com/spreadsheets/d/<?= e(Store::get('db_spreadsheet_id')) ?>/edit">Buka Google Sheet</a>
        <a class="btn garis" target="_blank" rel="noopener" href="<?= e(Drive::folderUrl((string) Store::get('drive_root'))) ?>">Buka folder Drive</a>
        <form method="post" action="<?= e(url('/admin/setup/database')) ?>"><?= csrf_field() ?><button class="btn biru" type="submit">Periksa &amp; lengkapi database</button></form>
      </div>
    <?php elseif ($steps['google_connect']): ?>
      <form method="post" action="<?= e(url('/admin/setup/database')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Buat database sekarang</button></form>
    <?php else: ?>
      <p class="muted" style="margin:0">Selesaikan langkah 3 dulu.</p>
    <?php endif; ?>
  </div>
</section>

<section class="card step">
  <?= $num($steps['uji'], 5) ?>
  <div class="body">
    <h2>Uji koneksi</h2>
    <?= $badge($steps['uji']) ?>
    <p class="muted" style="margin:0">Menulis satu baris ke tab Log, membacanya kembali, lalu mengunggah file kecil ke Drive dan membuangnya lagi.<?= Store::get('setup_tested_at') ? ' Terakhir berhasil: ' . e(Store::get('setup_tested_at')) . '.' : '' ?></p>
    <?php if ($steps['database']): ?>
      <form method="post" action="<?= e(url('/admin/setup/uji')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Jalankan uji koneksi</button></form>
    <?php else: ?>
      <p class="muted" style="margin:0">Selesaikan langkah 4 dulu.</p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
