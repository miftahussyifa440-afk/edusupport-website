<?php
$isNew = !$book || empty($book['slug']);
$b = $book ?: ['id' => '', 'title' => '', 'authors' => '', 'isbn' => '', 'pages' => '', 'price' => '', 'category' => '',
    'synopsis' => '', 'size' => 'A5', 'show_shop' => true, 'show_new' => false, 'cover' => '', 'slug' => ''];
view('partials/admin_top', ['title' => $isNew ? 'Tambah buku' : 'Edit buku', 'nav' => $nav, 'flash' => $flash]);
$action = $isNew ? url('admin/buku/tambah') : url('admin/buku/edit/' . $b['id']);
?>
<form method="post" action="<?= $action ?>" class="book-form" data-book-form>
  <?= csrf_field() ?>
  <input type="hidden" name="cover_data" value="" data-cover-data>
  <div class="adm-head">
    <div><span class="crumb-adm"><a href="<?= url('admin/buku') ?>">Buku</a> / <?= $isNew ? 'Tambah buku' : 'Edit buku' ?></span><h1><?= $isNew ? 'Tambah buku baru' : e($b['title']) ?></h1></div>
    <div class="row-g">
      <a href="<?= url('admin/buku') ?>" class="btn btn-outline">Batal</a>
      <button type="submit" class="btn btn-orange" data-save-label><?= !empty($b['show_shop']) ? 'Simpan &amp; terbitkan' : 'Simpan draf' ?></button>
    </div>
  </div>
  <?php if ($saved !== ''): ?>
    <div class="alert alert-ok" role="status"><span><strong>Buku tersimpan.</strong> <?= e($saved) ?></span> <a href="<?= book_url($b) ?>" target="_blank" rel="noopener">Lihat halaman buku</a></div>
  <?php endif; ?>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

  <div class="bf-grid">
    <section class="panel cover-panel">
      <div><h2>Kover buku</h2><p class="muted-sm">JPG atau PNG, lebar minimal 1000 px.</p></div>
      <div class="cv-stage">
        <div class="cv-frame" data-cv-frame data-size="<?= e($b['size'] ?? 'A5') ?>">
          <canvas data-cv-canvas width="1200" height="1703" hidden></canvas>
          <?php if (!empty($b['cover'])): ?><img src="<?= url($b['cover']) ?>" alt="Kover saat ini" data-cv-current><?php endif; ?>
          <div class="cv-ph" data-cv-ph<?= !empty($b['cover']) ? ' hidden' : '' ?>>
            <span class="cover-tag">EDUSUPPORT</span>
            <div><div class="cv-t" data-cv-title><?= e($b['title'] ?: 'Judul buku') ?></div><div class="cv-a" data-cv-author><?= e($b['authors'] ?: 'Nama penulis') ?></div></div>
          </div>
        </div>
        <span class="muted-xs" data-cv-note><?= !empty($b['cover']) ? 'Kover saat ini' : 'Belum ada gambar kover' ?></span>
      </div>
      <div class="field"><span class="label">Ukuran buku</span>
        <div class="seg">
          <?php foreach (BOOK_SIZES as $k => $sz): ?>
            <label class="seg-item"><input type="radio" name="size" value="<?= e($k) ?>"<?= ($b['size'] ?? 'A5') === $k ? ' checked' : '' ?> data-cv-size data-w="<?= $sz['w'] ?>" data-h="<?= $sz['h'] ?>"><span><?= e($sz['label']) ?></span></label>
          <?php endforeach; ?>
        </div></div>
      <div data-cv-tools hidden>
        <label class="range">Perbesar <span data-cv-zoom-l>100%</span><input type="range" min="100" max="200" value="100" data-cv-zoom></label>
        <label class="range">Geser posisi (atas–bawah)<input type="range" min="-40" max="40" value="0" data-cv-pos></label>
        <label class="range">Geser posisi (kiri–kanan)<input type="range" min="-40" max="40" value="0" data-cv-posx></label>
      </div>
      <div class="row-g">
        <label class="btn btn-outline btn-sm file-btn"><?= !empty($b['cover']) ? 'Ganti gambar' : 'Pilih gambar' ?><input type="file" accept="image/png,image/jpeg,image/webp" data-cv-file></label>
        <button type="button" class="btn btn-ghost btn-sm" data-cv-reset hidden>Atur ulang</button>
        <?php if (!empty($b['cover'])): ?><label class="check check-sm"><input type="checkbox" name="hapus_kover" value="1"> <span>Hapus kover</span></label><?php endif; ?>
      </div>
      <span class="muted-xs" data-cv-out>Disimpan sebagai <?= e(BOOK_SIZES[$b['size'] ?? 'A5']['w'] . ' × ' . BOOK_SIZES[$b['size'] ?? 'A5']['h']) ?> px</span>
    </section>

    <div class="stack">
      <section class="panel">
        <h2>Data buku</h2>
        <div class="field"><label for="b-judul">Judul buku</label><input id="b-judul" name="title" value="<?= e($b['title']) ?>" placeholder="Judul lengkap buku" required data-slug-src></div>
        <div class="slug-box"><span class="label">Link buku (otomatis dari judul)</span><div><?= e(display_url('')) ?><b data-slug-out><?= e($b['slug'] ?: slugify($b['title'], 'judul-buku')) ?></b></div>
          <?php if (!$isNew): ?><span class="hint">Mengubah judul akan mengubah link buku.</span><?php endif; ?></div>
        <div class="fgrid">
          <div class="field"><label for="b-penulis">Nama penulis</label><input id="b-penulis" name="authors" value="<?= e($b['authors']) ?>" placeholder="Pisahkan dengan koma bila lebih dari satu" data-author-src></div>
          <div class="field"><label for="b-isbn">ISBN</label><input id="b-isbn" name="isbn" value="<?= e($b['isbn']) ?>" placeholder="978-xxx-xxxx-xx-x"></div>
          <div class="field"><label for="b-hal">Jumlah halaman</label><input id="b-hal" name="pages" type="number" min="1" value="<?= e($b['pages'] ?: '') ?>" placeholder="Contoh: 180"></div>
          <div class="field"><label for="b-harga">Harga</label><div class="prefix"><span>Rp</span><input id="b-harga" name="price" inputmode="numeric" value="<?= (int)$b['price'] > 0 ? number_format((int)$b['price'], 0, ',', '.') : '' ?>" placeholder="85.000" data-money></div></div>
          <div class="field"><label for="b-kat">Kategori</label><select id="b-kat" name="category">
            <?php foreach (categories() as $c): ?><option<?= $b['category'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
          </select><span class="hint">Daftar kategori diatur di Pengaturan → Umum.</span></div>
        </div>
        <div class="field"><label for="b-sinopsis">Sinopsis</label><textarea id="b-sinopsis" name="synopsis" rows="7" placeholder="Ringkasan isi buku yang tampil di halaman buku. Pisahkan paragraf dengan baris kosong."><?= e($b['synopsis']) ?></textarea></div>
      </section>

      <section class="panel">
        <h2>Tampilkan di website</h2>
        <label class="toggle-row"><div><div class="tr-t">Toko Buku</div><div class="tr-d">Buku muncul di katalog dan punya halaman sendiri.</div></div>
          <input type="checkbox" class="sw" name="show_shop" value="1"<?= !empty($b['show_shop']) ? ' checked' : '' ?> data-show-shop></label>
        <div class="hr"></div>
        <label class="toggle-row"><div><div class="tr-t">Buku terbaru di halaman awal</div><div class="tr-d">Pilihan opsional. Beranda menampilkan maksimal 6 buku.</div></div>
          <input type="checkbox" class="sw" name="show_new" value="1"<?= !empty($b['show_new']) ? ' checked' : '' ?> data-show-new></label>
      </section>

      <section class="panel panel-soft">
        <h2>Tempat penyimpanan</h2>
        <div class="kv"><span>File kover</span><b>Hosting · uploads/kover/<?= e($b['slug'] ?: 'judul-buku') ?>-….jpg</b></div>
        <div class="kv"><span>Data buku</span><b><?= google_ready() ? 'Website + salinan di Google Sheet (tab “Buku”)' : 'Website (Google Sheet belum tersambung)' ?></b></div>
      </section>

      <?php if (!$isNew): ?>
      <section class="panel danger">
        <h2>Hapus buku</h2>
        <p class="muted-sm">Buku hilang dari Toko Buku dan halamannya tidak bisa dibuka lagi.</p>
        <label class="check"><input type="checkbox" name="yakin" value="1"> <span>Saya yakin ingin menghapus buku ini</span></label>
        <button class="btn btn-danger btn-sm" type="submit" name="aksi" value="hapus" formnovalidate>Hapus buku</button>
      </section>
      <?php endif; ?>
    </div>
  </div>
</form>
<?php view('partials/admin_bottom'); ?>
