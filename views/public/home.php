<?php
$g = settings()['general'];
view('partials/header', ['title' => $title, 'topbar' => true, 'active' => 'home']);
$check = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1D6FA3" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>';
$checkG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>';
$fmtPrice = function ($p) {
    $p = trim((string)$p);
    if ($p === '') return 'Tanya harga';
    return ctype_digit(str_replace('.', '', $p)) ? rupiah(digits($p)) : $p;
};
?>
<section class="wrap hero">
  <div class="hero-text">
    <h1><?= e($g['hero_title']) ?> <span class="hl"><?= e($g['hero_highlight']) ?></span>.</h1>
    <p class="lead"><?= e($g['hero_text']) ?></p>
    <div class="hero-cta">
      <a href="<?= url('kirim-naskah') ?>" class="btn btn-orange btn-lg btn-shadow">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>Mulai Submit Naskah</a>
      <a href="<?= url('lacak-resi') ?>" class="btn btn-white btn-lg">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#CF4A08" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>Cek Status Buku</a>
    </div>
    <ul class="hero-points">
      <li><?= $check ?>ISBN resmi Perpusnas</li>
      <li><?= $check ?>Pantau lewat nomor resi</li>
      <li><?= $check ?>Konsultasi gratis</li>
    </ul>
  </div>
  <div class="hero-art" aria-hidden="true">
    <div class="ha-circle"></div>
    <div class="ha-dot"></div>
    <div class="ha-book ha-left"><span class="t">MONOGRAF</span><span class="n">Kajian Pendidikan Anak</span></div>
    <div class="ha-book ha-right"><span class="t">REFERENSI</span><span class="n">Statistika Terapan</span></div>
    <div class="ha-book ha-main"><span class="t">BUKU AJAR</span><div><span class="n">Metodologi Penelitian</span><span class="s">EduSupport</span></div></div>
    <div class="ha-chip ha-status"><span class="ok"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 5 5 9-10"/></svg></span><span><span class="sm">Status Naskah</span><b>Siap Terbit</b></span></div>
    <div class="ha-chip ha-isbn"><span class="isbn">ISBN</span><b>Terdaftar di Perpusnas</b></div>
    <div class="ha-chip ha-track"><span class="sm">TRB-2611-7HX4Q2</span><b>Layout &amp; Desain</b><span class="bar"><span></span></span></div>
  </div>
</section>

<section class="soft">
  <div class="wrap stats">
    <?php foreach ([['stat_terbit', '+', 'naskah sudah terbit'], ['stat_penulis', '', 'penulis dan dosen'], ['stat_mitra', '', 'kampus dan sekolah mitra']] as $st):
      if (trim($g[$st[0]]) === '') continue; ?>
      <div><div class="stat-n"><?= e($g[$st[0]]) . $st[1] ?></div><div class="stat-l"><?= $st[2] ?></div></div>
    <?php endforeach; ?>
    <div><div class="stat-n">ISBN</div><div class="stat-l">untuk setiap buku yang terbit</div></div>
  </div>
</section>

<section id="katalog" class="wrap sec">
  <div class="sec-head">
    <div><span class="eyebrow">TOKO BUKU</span><h2>Buku terbaru</h2></div>
    <a href="<?= url('toko-buku') ?>" class="btn btn-outline">Lihat katalog</a>
  </div>
  <?php if ($books): ?>
    <div class="chips" role="group" aria-label="Saring kategori">
      <button type="button" class="chip on" data-filter="">Semua</button>
      <?php foreach ($cats as $c): ?><button type="button" class="chip" data-filter="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
    </div>
    <div class="book-grid g6" data-filter-list>
      <?php foreach ($books as $b): ?>
        <div class="book-cell" data-cat="<?= e($b['category']) ?>"><?php view('partials/book_card', ['b' => $b, 'label' => 'BARU']); ?></div>
      <?php endforeach; ?>
    </div>
    <p class="empty" data-filter-empty hidden>Belum ada buku terbaru di kategori ini. <a href="<?= url('toko-buku') ?>">Lihat semua buku</a>.</p>
  <?php else: ?>
    <p class="empty">Buku-buku terbaru EduSupport akan tampil di sini. <a href="<?= url('toko-buku') ?>">Buka Toko Buku</a>.</p>
  <?php endif; ?>
</section>

<section id="paket" class="soft">
  <div class="wrap sec">
    <div class="sec-center">
      <span class="eyebrow">PAKET TERBIT</span>
      <h2>Harga jelas sejak awal</h2>
      <p>Semua paket sudah termasuk nomor resi untuk memantau proses.</p>
    </div>
    <div class="packages">
      <?php foreach ($g['packages'] as $p):
        $feats = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$p['features'])), 'strlen'); ?>
        <div class="pkg<?= !empty($p['featured']) ? ' featured' : '' ?>">
          <?php if (!empty($p['featured'])): ?><span class="pkg-flag">Paling banyak dipilih</span><?php endif; ?>
          <div><h3><?= e($p['name']) ?></h3><p><?= e($p['desc']) ?></p></div>
          <div class="pkg-price"><?= e($fmtPrice($p['price'])) ?></div>
          <ul>
            <?php foreach ($feats as $ft): ?><li><?= $checkG ?><span><?= e($ft) ?></span></li><?php endforeach; ?>
          </ul>
          <a href="<?= url('kirim-naskah') ?>?paket=<?= rawurlencode($p['name']) ?>" class="btn <?= !empty($p['featured']) ? 'btn-blue' : 'btn-outline' ?> btn-block">Pilih paket</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section id="blog" class="wrap sec sec-last">
  <div class="sec-head">
    <div><span class="eyebrow">BERITA &amp; BLOG</span><h2>Kiat menulis dan menerbitkan</h2></div>
    <a href="<?= url('blog') ?>" class="btn btn-outline">Semua artikel</a>
  </div>
  <div class="post-grid">
    <?php foreach ($posts as $i => $p) view('partials/post_card', ['p' => $p, 'i' => $i]); ?>
  </div>
</section>
<?php endif; ?>
<?php view('partials/footer', ['floatWa' => true]); ?>
