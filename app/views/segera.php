<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'EduSupport') ?></title>
<link rel="stylesheet" href="<?= e(url('assets/admin.css')) ?>?v=2">
</head>
<body>
<div class="login">
  <div class="card" style="max-width:520px;text-align:center;align-items:center">
    <img src="<?= e(url('assets/logo.png')) ?>" alt="EduSupport" style="height:48px">
    <?php if (!empty($notFound)): ?>
      <h1 style="font-size:24px">Halaman tidak ditemukan</h1>
      <p class="muted" style="margin:0">Alamat yang Anda buka tidak ada.</p>
      <a class="btn" href="<?= e(url('/')) ?>">Kembali ke beranda</a>
    <?php else: ?>
      <h1 style="font-size:26px">Website sedang disiapkan</h1>
      <p class="muted" style="margin:0">Layanan penerbitan buku ber-ISBN dari CV EduSupport. Segera hadir di sini.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
