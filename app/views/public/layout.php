<?php
$cur = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$nav = [
    ['/toko-buku', 'Toko Buku'],
    ['/layanan', 'Layanan Penerbitan'],
    ['/lacak-resi', 'Lacak Resi'],
    ['/blog', 'Blog'],
];
foreach (Site::menuPages() as $p) {
    if (!in_array('/' . $p['slug'], array_column($nav, 0), true)) {
        $nav[] = ['/' . $p['slug'], $p['judul']];
    }
}
$wa = Site::waLink('Halo EduSupport, saya ingin konsultasi naskah.');
$sosial = array_filter(Site::json('sosial'));
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') !== '' ? $title . ' · EduSupport' : 'EduSupport — Penerbit Buku Ber-ISBN') ?></title>
<meta name="description" content="<?= e($description ?? 'Layanan penerbitan lengkap dari naskah mentah hingga buku cetak. Editing, layout, hingga ISBN.') ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(url('assets/favicon.ico')) ?>?v=2" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/favicon-32.png')) ?>?v=2">
<link rel="icon" type="image/png" sizes="512x512" href="<?= e(url('assets/favicon-512.png')) ?>?v=2">
<link rel="apple-touch-icon" href="<?= e(url('assets/apple-touch-icon.png')) ?>?v=2">
<meta name="theme-color" content="#1D6FA3">
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="<?= e(url('assets/site.css')) ?>?v=9">
</head>
<body>
<a class="skip" href="#isi">Lewati ke isi</a>
<div class="topbar"><div class="wadah">
  <span><?= e(Site::setting('info_promo', 'Konsultasi naskah gratis')) ?></span>
  <span style="display:flex;gap:20px"><a href="<?= e(url('/lacak-resi')) ?>">Lacak resi</a><a href="<?= e(url('/pertanyaan-umum')) ?>">Bantuan</a></span>
</div></div>
<header class="header"><div class="wadah">
  <a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(url('assets/logo.png')) ?>" alt="EduSupport, ke beranda" width="203" height="40"></a>
  <nav class="nav" aria-label="Menu utama">
    <?php foreach ($nav as [$href, $label]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= ($cur === $href || ($href !== '/' && str_starts_with($cur, $href . '/'))) ? 'aktif' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="btn" href="<?= e(url('/kirim-naskah')) ?>">Terbitkan Naskah</a>
</div></header>

<main id="isi"><?= $content ?></main>

<footer class="footer"><div class="wadah">
  <div class="kolom">
    <div>
      <img src="<?= e(url('assets/logo.png')) ?>" alt="EduSupport" style="height:40px;width:auto;align-self:flex-start">
      <span style="white-space:pre-line"><?= e(Site::setting('alamat')) ?></span>
      <?php if (Site::setting('whatsapp')): ?><span>WhatsApp: <?= e(Site::setting('whatsapp')) ?></span><?php endif; ?>
      <?php if (Site::setting('email')): ?><a href="mailto:<?= e(Site::setting('email')) ?>"><?= e(Site::setting('email')) ?></a><?php endif; ?>
    </div>
    <?php foreach (Site::json('footer_kolom') as $kol): ?>
      <div>
        <b><?= e($kol['judul'] ?? '') ?></b>
        <?php foreach ($kol['tautan'] ?? [] as $t): ?>
          <a href="<?= e(str_starts_with($t['tujuan'] ?? '/', 'http') ? $t['tujuan'] : url($t['tujuan'] ?? '/')) ?>"><?= e($t['teks'] ?? '') ?></a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="bawah">
    <span><?= e(Site::setting('hak_cipta', '© ' . date('Y') . ' CV EduSupport')) ?></span>
    <span style="display:flex;flex-wrap:wrap;gap:18px"><?php foreach ($sosial as $nama => $link): ?><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($nama) ?></a><?php endforeach; ?></span>
  </div>
</div></footer>
<?php if ($wa): ?><a class="btn hijau wa-melayang" href="<?= e($wa) ?>" target="_blank" rel="noopener">Konsultasi gratis</a><?php endif; ?>
<script src="<?= e(url('assets/animasi.js')) ?>?v=4" defer></script>
</body>
</html>
