<?php view('partials/header', ['title' => $title]); ?>
<section class="wrap sec notfound">
  <span class="eyebrow">404</span>
  <h1>Halaman tidak ditemukan</h1>
  <p class="muted">Alamat yang Anda buka mungkin salah ketik, atau halamannya sudah dipindahkan.</p>
  <div class="row-c">
    <a href="<?= url() ?>" class="btn btn-blue">Ke beranda</a>
    <a href="<?= url('toko-buku') ?>" class="btn btn-outline">Buka Toko Buku</a>
  </div>
</section>
<?php view('partials/footer'); ?>
