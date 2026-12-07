<?php
$nav = $nav ?? '';
$msNew = count(array_filter(db_all('manuscripts'), function ($m) { return empty($m['seen']); }));
$ordNew = count(array_filter(db_all('orders'), function ($o) { return ($o['status'] ?? '') === 'Baru'; }));
$gs = google_status();
if (!google_ready()) {
    $gChip = ['off', 'Google Sheet belum tersambung'];
} elseif ($gs['last_error'] !== '') {
    $gChip = ['warn', 'Salinan ke Google Sheet gagal'];
} else {
    $gChip = ['on', 'Google Sheet tersambung'];
}
$items = [
    'dasbor' => ['admin', 'Dasbor', 0],
    'naskah' => ['admin/naskah', 'Naskah masuk', $msNew],
    'resi' => ['admin/resi', 'Update status resi', 0],
    'buku' => ['admin/buku', 'Buku', 0],
    'blog' => ['admin/blog', 'Blog & berita', 0],
    'halaman' => ['admin/halaman', 'Halaman', 0],
    'pesanan' => ['admin/pesanan', 'Pesanan', $ordNew],
    'pengaturan' => ['admin/pengaturan', 'Pengaturan', 0],
];
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($title ?? 'Panel Admin') . ' · Admin EduSupport') ?></title>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin">
<div class="adm">
  <aside class="adm-side">
    <a href="<?= url() ?>" class="adm-brand" target="_blank" rel="noopener"><img src="<?= logo_url() ?>" alt="EduSupport, buka website"><span>PANEL ADMIN</span></a>
    <button type="button" class="adm-menu-btn" data-adm-menu aria-expanded="false">Menu</button>
    <nav class="adm-nav" aria-label="Menu admin">
      <?php foreach ($items as $k => $it): ?>
        <a href="<?= url($it[0]) ?>" class="<?= $nav === $k ? 'on' : '' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><span><?= e($it[1]) ?></span><?php if ($it[2] > 0): ?><span class="cnt"><?= $it[2] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <a href="<?= url('admin/pengaturan?tab=google') ?>" class="g-chip g-<?= $gChip[0] ?>"><span></span><?= e($gChip[1]) ?></a>
    <form method="post" action="<?= url('admin/keluar') ?>" class="adm-out"><?= csrf_field() ?><span>Masuk sebagai <b><?= e($_SESSION['admin'] ?? '') ?></b></span><button type="submit">Keluar</button></form>
  </aside>
  <main class="adm-main">
    <?php foreach ($flash ?? [] as $f): ?>
      <div class="alert alert-<?= $f['type'] === 'ok' ? 'ok' : 'error' ?>" role="status"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
