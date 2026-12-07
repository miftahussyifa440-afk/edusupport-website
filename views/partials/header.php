<?php
/** @var string $title */
$s = settings();
$active = $active ?? '';
$navPages = menu_pages();
$siteName = 'EduSupport';
$pageTitle = ($title ?? '') !== '' ? $title . ' · ' . $siteName : $siteName;
$desc = $metaDesc ?? 'Penerbit EduSupport: layanan penerbitan buku ber-ISBN dari naskah hingga buku cetak, toko buku, dan lacak resi naskah.';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#isi">Langsung ke isi</a>
<?php if (!empty($topbar)): ?>
<div class="topbar">
  <div class="wrap topbar-in">
    <span><?= e($s['general']['topbar']) ?></span>
    <span class="topbar-links"><a href="<?= url('lacak-resi') ?>">Lacak resi</a><?php
      $faq = find_by('pages', 'id', 'p-faq');
      if ($faq && $faq['status'] === 'terbit'): ?><a href="<?= page_url($faq) ?>">Bantuan</a><?php endif; ?></span>
  </div>
</div>
<?php endif; ?>
<header class="site-head">
  <div class="wrap head-in">
    <a href="<?= url() ?>" class="brand"><img src="<?= logo_url() ?>" alt="EduSupport, ke beranda" width="203" height="40"></a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu-utama" data-menu-btn>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      <span class="sr">Menu</span>
    </button>
    <nav id="menu-utama" class="nav" aria-label="Menu utama">
      <a href="<?= url('toko-buku') ?>" class="<?= $active === 'toko' ? 'on' : '' ?>">Toko Buku</a>
      <?php foreach ($navPages as $np): ?>
        <a href="<?= page_url($np) ?>" class="<?= $active === 'page:' . $np['id'] ? 'on' : '' ?>"><?= e($np['title']) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('lacak-resi') ?>" class="<?= $active === 'lacak' ? 'on' : '' ?>">Lacak Resi</a>
      <a href="<?= url('blog') ?>" class="<?= $active === 'blog' ? 'on' : '' ?>">Blog</a>
    </nav>
    <div class="head-actions">
      <a class="icon-btn" href="<?= url('toko-buku') ?>#cari" aria-label="Cari buku">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </a>
      <a class="icon-btn" href="<?= url('keranjang') ?>" aria-label="Keranjang" data-cart-link>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L21 8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/></svg>
        <span class="badge" data-cart-count hidden>0</span>
      </a>
      <a href="<?= url('kirim-naskah') ?>" class="btn btn-orange btn-head">Terbitkan Naskah</a>
    </div>
  </div>
</header>
<main id="isi">
