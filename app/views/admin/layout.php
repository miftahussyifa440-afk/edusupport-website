<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Admin') ?> · Admin EduSupport</title>
<link rel="stylesheet" href="<?= e(url('assets/admin.css')) ?>?v=6">
<link rel="icon" href="<?= e(url('assets/favicon.ico')) ?>?v=2" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/favicon-32.png')) ?>?v=2">
</head>
<body>
<div class="wrap">
<aside class="side">
  <a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(url('assets/logo.png')) ?>" alt="EduSupport, buka website"><span class="badge-admin">PANEL ADMIN</span></a>
  <?php $cur = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH); ?>
  <?php if (Auth::check()): ?>
    <a class="menu <?= $cur === '/admin' ? 'aktif' : '' ?>" href="<?= e(url('/admin')) ?>">Dasbor</a>
    <a class="menu <?= str_starts_with((string) $cur, '/admin/naskah') ? 'aktif' : '' ?>" href="<?= e(url('/admin/naskah')) ?>">Naskah &amp; resi</a>
    <a class="menu <?= str_starts_with((string) $cur, '/admin/buku') ? 'aktif' : '' ?>" href="<?= e(url('/admin/buku')) ?>">Buku</a>
    <a class="menu <?= str_starts_with((string) $cur, '/admin/blog') ? 'aktif' : '' ?>" href="<?= e(url('/admin/blog')) ?>">Blog &amp; berita</a>
    <a class="menu <?= str_starts_with((string) $cur, '/admin/halaman') ? 'aktif' : '' ?>" href="<?= e(url('/admin/halaman')) ?>">Halaman</a>
    <a class="menu <?= str_starts_with((string) $cur, '/admin/pengaturan') ? 'aktif' : '' ?>" href="<?= e(url('/admin/pengaturan')) ?>">Pengaturan</a>
    <a class="menu <?= $cur === '/admin/setup' ? 'aktif' : '' ?>" href="<?= e(url('/admin/setup')) ?>">Setup &amp; koneksi</a>
    <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button class="btn garis" style="width:100%">Keluar (<?= e(Auth::user()) ?>)</button></form>
  <?php endif; ?>
</aside>
<main class="main">
<?php foreach (flash() as [$type, $msg]): ?>
  <div class="alert <?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
<?php endforeach; ?>
<?= $content ?>
</main>
</div>
<script src="<?= e(url('assets/admin-notif.js')) ?>?v=1"></script>
</body>
</html>
