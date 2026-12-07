<?php
view('partials/admin_top', ['title' => 'Blog & berita', 'nav' => $nav, 'flash' => $flash]);
$c = $cur ?: ['id' => '', 'title' => '', 'slug' => '', 'label' => 'Berita', 'date' => date('Y-m-d'), 'cover' => '',
    'excerpt' => '', 'body' => '', 'status' => 'draf', 'home' => false];
$isPub = ($c['status'] ?? '') === 'terbit';
?>
<div class="adm-head">
  <div><h1>Blog &amp; berita</h1><p>Artikel yang dinyalakan “Beranda” tampil di bagian Berita &amp; Blog halaman awal (maksimal 3).</p></div>
  <a href="<?= url('admin/blog?baru=1') ?>" class="btn btn-orange"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tulis artikel baru</a>
</div>
<div class="split">
  <section class="panel list-panel">
    <div class="panel-head"><h2>Semua artikel</h2><span class="muted-sm">Beranda: <b><?= $homeN ?></b> dari 3</span></div>
    <ul class="pick-list">
      <?php foreach ($posts as $p): $sel = $cur && $cur['id'] === $p['id']; ?>
        <li class="<?= $sel ? 'sel' : '' ?>">
          <a href="<?= url('admin/blog?id=' . $p['id']) ?>"<?= $sel ? ' aria-current="true"' : '' ?>>
            <span class="pl-t"><?= e($p['title']) ?></span>
            <span class="pl-s"><span class="tag tag-sm"><?= e($p['label']) ?></span><span class="<?= $p['status'] === 'terbit' ? 'c-green' : 'c-orange' ?>"><?= $p['status'] === 'terbit' ? 'Terbit' : 'Draf' ?></span><span><?= $p['status'] === 'terbit' ? e(tgl($p['date'])) : '-' ?></span></span>
          </a>
          <form method="post" action="<?= url('admin/blog') ?>" class="pl-sw"><?= csrf_field() ?><input type="hidden" name="aksi" value="beranda"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
            <button type="submit" class="switch switch-sm" role="switch" aria-checked="<?= !empty($p['home']) ? 'true' : 'false' ?>" aria-label="Tampilkan <?= e($p['title']) ?> di halaman awal"><span></span></button><span class="muted-xs">Beranda</span></form>
        </li>
      <?php endforeach; ?>
      <?php if (!$posts): ?><li class="muted pad">Belum ada artikel.</li><?php endif; ?>
    </ul>
  </section>

  <form class="panel editor" method="post" action="<?= url('admin/blog') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($c['id']) ?>">
    <div class="panel-head"><h2><?= $c['id'] === '' ? 'Artikel baru' : ($isPub ? 'Edit artikel' : 'Edit draf') ?></h2><span class="muted-sm">Status: <b><?= $isPub ? 'Terbit' : 'Draf' ?></b></span></div>
    <div class="field"><label for="a-judul">Judul artikel</label><input id="a-judul" name="title" value="<?= e($c['title']) ?>" placeholder="Judul artikel atau berita" required data-slug-src></div>
    <div class="slug-box"><span class="label">Link artikel (otomatis dari judul)</span><div><?= e(display_url('blog/')) ?><b data-slug-out><?= e($c['slug'] ?: slugify($c['title'], 'judul-artikel')) ?></b></div></div>
    <div class="fgrid">
      <div class="field"><label for="a-label">Label</label><select id="a-label" name="label"><?php foreach (POST_LABELS as $l): ?><option<?= $c['label'] === $l ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="a-tgl">Tanggal terbit</label><input id="a-tgl" name="date" type="date" value="<?= e($c['date']) ?>"></div>
    </div>
    <div class="field"><span class="label">Gambar sampul</span>
      <?php if (!empty($c['cover'])): ?><div class="thumb-row"><img src="<?= url($c['cover']) ?>" alt="" class="thumb169"><label class="check check-sm"><input type="checkbox" name="hapus_sampul" value="1"> <span>Hapus sampul</span></label></div><?php endif; ?>
      <label class="drop drop-sm"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1D6FA3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span data-file-label><?= !empty($c['cover']) ? 'Ganti gambar sampul' : 'Klik atau seret gambar sampul (rasio 16:9)' ?></span><input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label></div>
    <div class="field"><label for="a-ringkas">Ringkasan <span class="muted-sm">(tampil di kartu halaman awal)</span></label><textarea id="a-ringkas" name="excerpt" rows="2" placeholder="Satu sampai dua kalimat"><?= e($c['excerpt']) ?></textarea></div>
    <div class="field"><label for="a-isi">Isi artikel</label>
      <?php view('partials/md_editor', ['name' => 'body', 'id' => 'a-isi', 'value' => $c['body'], 'rows' => 14, 'placeholder' => 'Tulis isi artikel di sini']); ?></div>
    <label class="toggle-row"><div><div class="tr-t">Tampilkan di halaman awal</div><div class="tr-d">Muncul di bagian Berita &amp; Blog beranda (artikel harus terbit).</div></div>
      <input type="checkbox" class="sw" name="home" value="1"<?= !empty($c['home']) ? ' checked' : '' ?>></label>
    <div class="form-actions">
      <?php if ($c['id'] !== ''): ?>
        <a href="<?= url('blog/' . $c['slug']) ?>" class="btn btn-ghost" target="_blank" rel="noopener">Pratinjau</a>
      <?php endif; ?>
      <button type="submit" name="aksi" value="draf" class="btn btn-outline"><?= $isPub ? 'Jadikan draf' : 'Simpan draf' ?></button>
      <button type="submit" name="aksi" value="terbit" class="btn btn-blue"><?= $isPub ? 'Simpan & tetap terbit' : 'Terbitkan' ?></button>
    </div>
  </form>
</div>
<?php if ($c['id'] !== ''): ?>
<form class="panel danger narrow" method="post" action="<?= url('admin/blog') ?>">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <h2>Hapus artikel</h2>
  <label class="check"><input type="checkbox" name="yakin" value="1"> <span>Saya yakin ingin menghapus “<?= e($c['title']) ?>”</span></label>
  <button class="btn btn-danger btn-sm" type="submit">Hapus artikel</button>
</form>
<?php endif; ?>
<?php view('partials/admin_bottom'); ?>
