<?php
/** @var ?array $p @var array $old */
$v = fn($k, $d = '') => $old[$k] ?? ($p[$k] ?? $d);
$isEdit = (bool) $p;
$faq = $old['faq'] ?? json_decode($p['tanya_jawab'] ?? '[]', true) ?: [];
$jenis = $v('jenis', 'teks');
?>
<div><span class="muted"><a href="<?= e(url('/admin/halaman')) ?>">Halaman</a> / <?= $isEdit ? 'Edit' : 'Tambah' ?></span><h1><?= $isEdit ? 'Edit halaman' : 'Tambah halaman' ?></h1></div>
<form method="post" action="<?= e(url($isEdit ? '/admin/halaman/edit?id=' . rawurlencode($p['id']) : '/admin/halaman/tambah')) ?>" style="display:flex;flex-direction:column;gap:24px">
  <?= csrf_field() ?>
  <section class="card">
    <label>Judul halaman<input type="text" name="judul" id="judul-halaman" value="<?= e($v('judul')) ?>" required maxlength="150"></label>
    <div class="copy" style="flex-direction:column;align-items:flex-start;gap:2px"><span class="muted" style="font-weight:500">Link halaman (otomatis dari judul)</span><span data-slug-from="judul-halaman" data-prefix="<?= e(preg_replace('#^https?://#', '', BASE_URL)) ?>/" data-slug-tetap="<?= e($p['slug'] ?? '') ?>" data-judul-awal="<?= e($p['judul'] ?? '') ?>"></span></div>
    <fieldset class="pilih-ukuran"><legend>Bentuk isi halaman</legend>
      <label><input type="radio" name="jenis" value="teks" <?= $jenis !== 'tanya-jawab' ? 'checked' : '' ?>> Teks biasa: paragraf, subjudul, daftar</label>
      <label><input type="radio" name="jenis" value="tanya-jawab" <?= $jenis === 'tanya-jawab' ? 'checked' : '' ?>> Tanya-jawab: daftar pertanyaan yang bisa dibuka-tutup</label>
    </fieldset>
    <label>Isi halaman<textarea name="isi" rows="12" placeholder="Tulis isi halaman di sini."><?= e($v('isi')) ?></textarea>
      <small class="muted" style="font-weight:500">Cara menulis: pisahkan paragraf dengan baris kosong · awali baris dengan <code>## </code> untuk subjudul · awali dengan <code>- </code> untuk daftar berpoin. Pada halaman tanya-jawab, isi ini tampil di atas daftar pertanyaan (boleh dikosongkan).</small>
    </label>
    <div id="bagian-faq" style="display:flex;flex-direction:column;gap:12px">
      <b>Daftar pertanyaan</b>
      <div id="daftar-faq" style="display:flex;flex-direction:column;gap:12px"></div>
      <button type="button" class="btn garis kecil" id="tambah-faq" style="align-self:flex-start">+ Tambah pertanyaan</button>
    </div>
  </section>
  <section class="card">
    <h2>Tampilan</h2>
    <label class="cek-baris"><input type="checkbox" name="terbit" value="1" <?= $v('status', 'Draf') === 'Terbit' ? 'checked' : '' ?>><span><b>Terbitkan</b><br><span class="muted">Halaman bisa dibuka pengunjung. Draf hanya terlihat di admin.</span></span></label>
    <label class="cek-baris"><input type="checkbox" name="menu_atas" value="1" <?= Db::isYes($v('menu_atas', Db::TIDAK)) ? 'checked' : '' ?>><span><b>Tampilkan di menu atas</b><br><span class="muted">Muncul di menu utama website, misalnya Tentang Kami.</span></span></label>
    <label style="max-width:200px">Urutan di menu<input type="text" inputmode="numeric" name="urutan" value="<?= e($v('urutan', '10')) ?>"></label>
  </section>
  <div class="btns">
    <?php if ($isEdit): ?><button class="btn merah" type="submit" form="form-hapus">Hapus halaman</button><?php endif; ?>
    <span style="flex:1"></span>
    <a class="btn garis" href="<?= e(url('/admin/halaman')) ?>">Batal</a>
    <button class="btn" type="submit">Simpan halaman</button>
  </div>
</form>
<?php if ($isEdit): ?><form id="form-hapus" method="post" action="<?= e(url('/admin/halaman/hapus')) ?>" data-konfirmasi="Link yang mengarah ke halaman ini akan menampilkan &quot;halaman tidak ditemukan&quot;." data-judul="Hapus halaman ini?" data-tombol="Ya, hapus halaman" data-proses="Menghapus halaman…"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($p['id']) ?>"></form><?php endif; ?>
<script>window.FAQ = <?= json_encode(array_values($faq), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= e(url('assets/admin-form.js')) ?>?v=3"></script>
