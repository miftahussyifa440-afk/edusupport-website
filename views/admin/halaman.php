<?php
view('partials/admin_top', ['title' => 'Halaman', 'nav' => $nav, 'flash' => $flash]);
$c = $cur ?: ['id' => '', 'title' => '', 'slug' => '', 'type' => 'teks', 'body' => '', 'faqs' => [], 'status' => 'draf', 'menu' => false];
$isFaq = ($c['type'] ?? 'teks') === 'faq';
$faqs = $c['faqs'] ?: [['q' => '', 'a' => '']];
?>
<div class="adm-head">
  <div><h1>Halaman</h1><p>Halaman info seperti Tentang Kami, Pertanyaan Umum, atau Syarat dan Ketentuan. Halaman yang terbit bisa dipilih sebagai tujuan link di menu dan footer.</p></div>
  <a href="<?= url('admin/halaman?baru=1') ?>" class="btn btn-orange"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah halaman</a>
</div>
<div class="split">
  <section class="panel list-panel">
    <div class="panel-head"><h2>Semua halaman</h2></div>
    <ul class="pick-list">
      <?php foreach ($pages as $p): $sel = $cur && $cur['id'] === $p['id']; ?>
        <li class="<?= $sel ? 'sel' : '' ?>"><a href="<?= url('admin/halaman?id=' . $p['id']) ?>"<?= $sel ? ' aria-current="true"' : '' ?>>
          <span class="pl-t"><?= e($p['title'] ?: '(Tanpa judul)') ?> <span class="st <?= $p['status'] === 'terbit' ? 'st-on' : 'st-draft' ?>"><?= $p['status'] === 'terbit' ? 'Terbit' : 'Draf' ?></span></span>
          <span class="pl-s">/<?= e($p['slug']) ?> · <?= ($p['type'] ?? 'teks') === 'faq' ? 'Tanya-jawab' : 'Teks biasa' ?><?= !empty($p['menu']) ? ' · menu atas' : '' ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <form class="panel editor" method="post" action="<?= url('admin/halaman') ?>" data-page-form>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($c['id']) ?>">
    <div class="panel-head"><h2><?= $c['id'] === '' ? 'Halaman baru' : 'Edit halaman' ?></h2><span class="muted-sm">Status: <b><?= $c['status'] === 'terbit' ? 'Terbit' : 'Draf' ?></b></span></div>
    <div class="field"><label for="h-judul">Judul halaman</label><input id="h-judul" name="title" value="<?= e($c['title']) ?>" placeholder="Contoh: Tentang Kami" required data-slug-src></div>
    <div class="slug-box"><span class="label">Link halaman (otomatis dari judul)</span><div><?= e(display_url('')) ?><b data-slug-out><?= e($c['slug'] ?: slugify($c['title'], 'judul-halaman')) ?></b></div></div>
    <div class="field"><span class="label">Bentuk isi halaman</span>
      <div class="type-pick">
        <label><input type="radio" name="type" value="teks"<?= !$isFaq ? ' checked' : '' ?> data-type-pick><span><b>Teks biasa</b><span>Paragraf, subjudul, daftar, gambar</span></span></label>
        <label><input type="radio" name="type" value="faq"<?= $isFaq ? ' checked' : '' ?> data-type-pick><span><b>Tanya-jawab</b><span>Daftar pertanyaan yang bisa dibuka-tutup</span></span></label>
      </div></div>
    <div class="field" data-type-panel="teks"<?= $isFaq ? ' hidden' : '' ?>><label for="h-isi">Isi halaman</label>
      <?php view('partials/md_editor', ['name' => 'body', 'id' => 'h-isi', 'value' => $c['body'], 'rows' => 14, 'placeholder' => 'Tulis isi halaman di sini']); ?></div>
    <div class="field" data-type-panel="faq"<?= !$isFaq ? ' hidden' : '' ?>><span class="label">Daftar pertanyaan</span>
      <div class="faq-edit" data-faq-list>
        <?php foreach ($faqs as $i => $f): ?>
          <div class="fq" data-faq-row>
            <div class="fq-top"><span class="fq-n"><?= $i + 1 ?></span><input name="faq_q[]" value="<?= e($f['q']) ?>" placeholder="Tulis pertanyaan" aria-label="Pertanyaan"><button type="button" class="icon-x" data-faq-del aria-label="Hapus pertanyaan">×</button></div>
            <textarea name="faq_a[]" rows="2" placeholder="Tulis jawaban (pertanyaan tanpa jawaban tidak ditampilkan)" aria-label="Jawaban"><?= e($f['a']) ?></textarea>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn-soft-orange" data-faq-add>+ Tambah pertanyaan</button></div>
    <label class="toggle-row"><div><div class="tr-t">Tampilkan di menu atas</div><div class="tr-d">Muncul di menu utama website, seperti Layanan Penerbitan dan Tentang Kami.</div></div>
      <input type="checkbox" class="sw" name="menu" value="1"<?= !empty($c['menu']) ? ' checked' : '' ?>></label>
    <div class="form-actions">
      <?php if ($c['id'] !== ''): ?><a href="<?= url($c['slug']) ?>" class="btn btn-ghost" target="_blank" rel="noopener">Pratinjau</a><?php endif; ?>
      <button type="submit" name="aksi" value="draf" class="btn btn-outline"><?= $c['status'] === 'terbit' ? 'Jadikan draf' : 'Simpan draf' ?></button>
      <button type="submit" name="aksi" value="terbit" class="btn btn-blue"><?= $c['status'] === 'terbit' ? 'Simpan & tetap terbit' : 'Terbitkan' ?></button>
    </div>
  </form>
</div>
<?php if ($c['id'] !== ''): ?>
<form class="panel danger narrow" method="post" action="<?= url('admin/halaman') ?>">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <h2>Hapus halaman</h2>
  <label class="check"><input type="checkbox" name="yakin" value="1"> <span>Saya yakin ingin menghapus “<?= e($c['title']) ?>”</span></label>
  <button class="btn btn-danger btn-sm" type="submit">Hapus halaman</button>
</form>
<?php endif; ?>
<?php view('partials/admin_bottom'); ?>
