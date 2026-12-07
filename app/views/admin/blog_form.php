<?php
/** @var ?array $a @var array $old */
$v = fn($k, $d = '') => $old[$k] ?? ($a[$k] ?? $d);
$isEdit = (bool) $a;
$labels = ['Kiat', 'Panduan', 'Berita', 'Pengumuman'];
?>
<div><span class="muted"><a href="<?= e(url('/admin/blog')) ?>">Blog &amp; berita</a> / <?= $isEdit ? 'Edit' : 'Tulis' ?></span><h1><?= $isEdit ? 'Edit artikel' : 'Tulis artikel' ?></h1></div>
<form method="post" enctype="multipart/form-data" action="<?= e(url($isEdit ? '/admin/blog/edit?id=' . rawurlencode($a['id']) : '/admin/blog/tambah')) ?>" style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
  <?= csrf_field() ?>
  <section class="card" style="flex:999 1 520px;min-width:0">
    <label>Judul artikel<input type="text" name="judul" id="judul-artikel" value="<?= e($v('judul')) ?>" required maxlength="200"></label>
    <div class="copy" style="flex-direction:column;align-items:flex-start;gap:2px"><span class="muted" style="font-weight:500">Link artikel (otomatis dari judul)</span><span data-slug-from="judul-artikel" data-prefix="<?= e(preg_replace('#^https?://#', '', BASE_URL)) ?>/blog/" data-slug-tetap="<?= e($a['slug'] ?? '') ?>" data-judul-awal="<?= e($a['judul'] ?? '') ?>"></span></div>
    <div class="row">
      <label>Label<select name="label"><?php foreach ($labels as $l): ?><option <?= $v('label', 'Kiat') === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Tanggal terbit<input type="date" name="tanggal_terbit" value="<?= e($v('tanggal_terbit', date('Y-m-d'))) ?>"></label>
    </div>
    <label>Ringkasan (tampil di kartu halaman awal)<textarea name="ringkasan" rows="2" maxlength="300"><?= e($v('ringkasan')) ?></textarea></label>
    <label>Isi artikel<textarea name="isi" rows="16" placeholder="Tulis isi artikel."><?= e($v('isi')) ?></textarea>
      <small class="muted" style="font-weight:500">Pisahkan paragraf dengan baris kosong · <code>## </code> untuk subjudul · <code>- </code> untuk daftar berpoin.</small></label>
  </section>
  <aside style="flex:1 1 300px;display:flex;flex-direction:column;gap:24px">
    <section class="card">
      <h2>Gambar sampul</h2>
      <?php if ($isEdit && $a['sampul_lokal'] && is_file(PUBLIC_PATH . '/' . $a['sampul_lokal'])): ?><img src="<?= e(url($a['sampul_lokal'])) ?>" alt="Sampul saat ini" style="border-radius:10px"><?php endif; ?>
      <label>Pilih gambar (JPG/PNG, rasio 16:9)<input type="file" name="sampul" accept="image/jpeg,image/png"></label>
    </section>
    <section class="card">
      <h2>Tampilan</h2>
      <label class="cek-baris"><input type="checkbox" name="terbit" value="1" <?= $v('status', 'Draf') === 'Terbit' ? 'checked' : '' ?>><span><b>Terbitkan</b><br><span class="muted">Artikel tampil di halaman Blog.</span></span></label>
      <label class="cek-baris"><input type="checkbox" name="tampil_beranda" value="1" <?= Db::isYes($v('tampil_beranda', Db::TIDAK)) ? 'checked' : '' ?>><span><b>Tampilkan di halaman awal</b><br><span class="muted">Maksimal 3 artikel.</span></span></label>
    </section>
    <div class="btns">
      <?php if ($isEdit): ?><button class="btn merah" type="submit" form="form-hapus">Hapus</button><?php endif; ?>
      <span style="flex:1"></span>
      <button class="btn" type="submit">Simpan artikel</button>
    </div>
  </aside>
</form>
<?php if ($isEdit): ?><form id="form-hapus" method="post" action="<?= e(url('/admin/blog/hapus')) ?>" data-konfirmasi="Artikel hilang dari website. Gambar sampulnya tetap tersimpan di Google Drive." data-judul="Hapus artikel ini?" data-tombol="Ya, hapus artikel" data-proses="Menghapus artikel…"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>"></form><?php endif; ?>
<script src="<?= e(url('assets/admin-form.js')) ?>?v=3"></script>
