<?php
/** @var ?array $book @var array $kats @var array $old */
$v = fn(string $k, $d = '') => $old[$k] ?? ($book[$k] ?? $d);
$isEdit = (bool) $book;
$src = $book ? Site::coverUrl($book) : null;
$ukuran = $v('ukuran_buku', 'A5');
?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px">
  <div><span class="muted"><a href="<?= e(url('/admin/buku')) ?>">Buku</a> / <?= $isEdit ? 'Edit' : 'Tambah' ?></span><h1><?= $isEdit ? 'Edit buku' : 'Tambah buku baru' ?></h1></div>
</div>

<form method="post" action="<?= e(url($isEdit ? '/admin/buku/edit?id=' . rawurlencode($book['id']) : '/admin/buku/tambah')) ?>" id="form-buku" style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
  <?= csrf_field() ?>
  <input type="hidden" name="kover" id="kover-data">

  <section class="card" style="flex:1 1 320px;max-width:400px">
    <div><h2>Kover buku</h2><p class="muted" style="margin:4px 0 0">JPG atau PNG. Atur ukuran dan posisinya, lalu simpan.</p></div>
    <div class="kanvas-wadah">
      <canvas id="kanvas" width="440" height="624" aria-label="Pratinjau kover"></canvas>
      <?php if ($src): ?><img id="kover-lama" src="<?= e($src) ?>" alt="Kover saat ini"><?php endif; ?>
      <span id="kover-kosong" class="muted" <?= $src ? 'hidden' : '' ?>>Belum ada gambar</span>
    </div>
    <label class="btn garis" style="cursor:pointer">Pilih gambar kover<input type="file" id="kover-file" accept="image/jpeg,image/png" hidden></label>
    <fieldset class="pilih-ukuran">
      <legend>Ukuran buku</legend>
      <?php foreach (Site::UKURAN as $k => $u): ?>
        <label><input type="radio" name="ukuran_buku" value="<?= e($k) ?>" data-w="<?= $u['w'] ?>" data-h="<?= $u['h'] ?>" <?= $ukuran === $k ? 'checked' : '' ?>> <?= e($u['label']) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <div id="atur" class="atur" hidden>
      <label>Perbesar <input type="range" id="zoom" min="100" max="300" value="100"></label>
      <p class="muted" style="margin:0">Geser gambar di pratinjau untuk mengatur posisi.</p>
      <button type="button" class="btn garis" id="reset">Atur ulang</button>
    </div>
  </section>

  <div style="flex:999 1 480px;min-width:0;display:flex;flex-direction:column;gap:24px">
    <section class="card">
      <h2>Data buku</h2>
      <label>Judul buku<input type="text" name="judul" id="judul" value="<?= e($v('judul')) ?>" required maxlength="200"></label>
      <label>Link buku
        <span style="display:flex;align-items:center;gap:6px;flex-wrap:wrap"><span class="muted" style="font-weight:500"><?= e(preg_replace('#^https?://#', '', BASE_URL)) ?>/</span><input type="text" name="slug" id="slug" value="<?= e($v('slug', $book['slug'] ?? '')) ?>" maxlength="150" placeholder="otomatis dari judul" autocomplete="off" style="flex:1 1 240px"></span>
        <small class="muted" style="font-weight:500">Huruf kecil, angka, dan tanda hubung. Kosongkan agar dibuat otomatis dari judul. Isi sama dengan link di Perpusnas.</small>
      </label>
      <div class="row">
        <label>Nama penulis<input type="text" name="penulis" value="<?= e($v('penulis')) ?>" required maxlength="200"></label>
        <label>ISBN <span class="muted" style="font-weight:500">(opsional)</span><input type="text" name="isbn" value="<?= e($v('isbn')) ?>" maxlength="60" placeholder="978-623-xxxx-xx-x atau Dalam proses" list="isbn-saran"><datalist id="isbn-saran"><option value="Dalam proses"><option value="Dalam pengajuan Perpusnas"></datalist><small class="muted" style="font-weight:500">Boleh dikosongkan atau diisi keterangan, misalnya "Dalam proses".</small></label>
      </div>
      <div class="row">
        <label>Jumlah halaman<input type="text" inputmode="numeric" name="jumlah_halaman" value="<?= e($v('jumlah_halaman')) ?>" placeholder="180"></label>
        <label>Harga (Rp)<input type="text" inputmode="numeric" name="harga" value="<?= e($v('harga')) ?>" placeholder="85000"></label>
        <label>Kategori
          <select name="kategori"><?php foreach ($kats as $k): ?><option <?= $v('kategori') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select>
        </label>
      </div>
      <label>Sinopsis<textarea name="sinopsis" rows="7" placeholder="Ringkasan isi buku. Pisahkan paragraf dengan baris kosong."><?= e($v('sinopsis')) ?></textarea></label>
    </section>

    <section class="card">
      <h2>Tampilkan di website</h2>
      <label class="cek-baris"><input type="checkbox" name="tampil_toko" value="1" <?= Db::isYes($v('tampil_toko', Db::YA)) ? 'checked' : '' ?>><span><b>Toko Buku</b><br><span class="muted">Buku muncul di katalog dan punya halaman sendiri.</span></span></label>
      <label class="cek-baris"><input type="checkbox" name="tampil_terbaru" value="1" <?= Db::isYes($v('tampil_terbaru', Db::TIDAK)) ? 'checked' : '' ?>><span><b>Buku terbaru di halaman awal</b><br><span class="muted">Opsional. Beranda menampilkan maksimal <?= Site::MAX_TERBARU ?> buku.</span></span></label>
    </section>

    <div class="btns">
      <?php if ($isEdit): ?>
        <button class="btn merah" type="submit" form="form-hapus">Hapus buku</button>
      <?php endif; ?>
      <span style="flex:1"></span>
      <a class="btn garis" href="<?= e(url('/admin/buku')) ?>">Batal</a>
      <button class="btn" type="submit" id="simpan">Simpan buku</button>
    </div>
  </div>
</form>
<?php if ($isEdit): ?>
<form id="form-hapus" method="post" action="<?= e(url('/admin/buku/hapus')) ?>" data-konfirmasi="Buku hilang dari toko buku. Kovernya dipindah ke sampah Google Drive (bisa dipulihkan 30 hari)." data-judul="Hapus buku ini?" data-tombol="Ya, hapus buku" data-proses="Menghapus buku…"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($book['id']) ?>"></form>
<?php endif; ?>
<script>window.BASE_HOST = <?= json_encode(preg_replace('#^https?://#', '', BASE_URL)) ?>; window.SLUG_TETAP = <?= json_encode($isEdit ? $book['slug'] : null) ?>; window.JUDUL_AWAL = <?= json_encode($book['judul'] ?? '') ?>;</script>
<script src="<?= e(url('assets/admin-buku.js')) ?>?v=3"></script>
