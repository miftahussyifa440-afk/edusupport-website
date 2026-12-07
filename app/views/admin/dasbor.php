<?php
$naskah = [];
$books = [];
try {
    $naskah = Db::all('Naskah');
    usort($naskah, fn($a, $b) => strcmp($b['tanggal_kirim'], $a['tanggal_kirim']));
    $books = Site::books(false);
} catch (Throwable $e) {
    echo '<div class="alert error">' . e($e->getMessage()) . '</div>';
}
$bulanIni = count(array_filter($naskah, fn($n) => str_starts_with($n['tanggal_kirim'], date('Y-m'))));
$proses = count(array_filter($naskah, fn($n) => $n['tahap'] !== 'Selesai'));
$baru = count(array_filter($naskah, fn($n) => $n['tahap'] === 'Submit Naskah'));
?>
<div>
  <h1>Dasbor</h1>
  <p class="muted" style="margin:4px 0 0">Halo, <?= e(Auth::user()) ?>.</p>
</div>
<div class="angka-admin">
  <a href="<?= e(url('/admin/naskah?tahap=' . rawurlencode('Submit Naskah'))) ?>"><b><?= $baru ?></b><span>naskah baru perlu diperiksa</span></a>
  <a href="<?= e(url('/admin/naskah')) ?>"><b><?= $proses ?></b><span>naskah sedang diproses</span></a>
  <div><b><?= $bulanIni ?></b><span>naskah masuk bulan ini</span></div>
  <a href="<?= e(url('/admin/buku')) ?>"><b><?= count($books) ?></b><span>buku di toko</span></a>
</div>
<section class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px"><h2>Naskah terbaru</h2><a href="<?= e(url('/admin/naskah')) ?>">Lihat semua</a></div>
  <?php if (!$naskah): ?><p class="muted" style="margin:0">Belum ada naskah masuk.</p><?php endif; ?>
  <table class="info">
    <?php foreach (array_slice($naskah, 0, 6) as $n): ?>
      <tr><td><a href="<?= e(url('/admin/naskah/lihat?resi=' . rawurlencode($n['resi']))) ?>" style="font-weight:700"><?= e($n['resi']) ?></a></td><td><?= e($n['judul']) ?> <span class="muted">· <?= e($n['tahap']) ?></span></td></tr>
    <?php endforeach; ?>
  </table>
</section>
<section class="card">
  <h2>Status sistem</h2>
  <table class="info">
    <tr><td>Akun Google</td><td><?= e(Store::get('google_email') ?: 'Terhubung') ?></td></tr>
    <tr><td>Database</td><td><a target="_blank" rel="noopener" href="https://docs.google.com/spreadsheets/d/<?= e(Store::get('db_spreadsheet_id')) ?>/edit">Database Website EduSupport</a></td></tr>
    <tr><td>Folder Drive</td><td><a target="_blank" rel="noopener" href="<?= e(Drive::folderUrl((string) Store::get('drive_root'))) ?>">Website EduSupport</a></td></tr>
    <tr><td>Batas unggah naskah</td><td><?= round(Naskah::maxBytes() / 1048576) ?> MB</td></tr>
  </table>
</section>
