<?php view('partials/admin_top', ['title' => 'Daftar buku', 'nav' => $nav, 'flash' => $flash]); ?>
<div class="adm-head">
  <div><h1>Daftar buku</h1><p>Setiap buku yang tampil otomatis masuk Toko Buku dan punya halaman sendiri.<?= google_ready() ? ' Data juga disalin ke Google Sheet.' : '' ?></p></div>
  <a href="<?= url('admin/buku/tambah') ?>" class="btn btn-orange"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah buku</a>
</div>
<form class="adm-tools" method="get" action="<?= url('admin/buku') ?>">
  <div class="adm-search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, atau ISBN" aria-label="Cari buku"></div>
  <span class="muted-sm">Buku terbaru di beranda: <b><?= $newest ?></b> dari 6</span>
</form>
<div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Buku</th><th>Penulis</th><th>ISBN</th><th>Hal.</th><th>Harga</th><th>Toko Buku</th><th>Buku terbaru</th><th class="sr-th">Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $b): [$bg] = cover_palette($b['title']); ?>
        <tr>
          <td><div class="bk"><?php if (!empty($b['cover'])): ?><img src="<?= url($b['cover']) ?>" alt=""><?php else: ?><span class="bk-sw" style="background: <?= e($bg) ?>"></span><?php endif; ?>
            <div><a href="<?= book_url($b) ?>" target="_blank" rel="noopener" class="b"><?= e($b['title']) ?></a><div class="muted-xs"><?= e(display_url($b['slug'])) ?></div></div></div></td>
          <td><?= e($b['authors']) ?></td>
          <td class="nowrap"><?= e($b['isbn']) ?></td>
          <td><?= (int)$b['pages'] ?: '' ?></td>
          <td class="nowrap"><?= (int)$b['price'] > 0 ? rupiah($b['price']) : '-' ?></td>
          <td><?= !empty($b['show_shop']) ? '<span class="st st-on">Tampil</span>' : '<span class="st st-off">Draf</span>' ?></td>
          <td>
            <form method="post" action="<?= url('admin/buku') ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="beranda"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
              <button type="submit" class="switch" role="switch" aria-checked="<?= !empty($b['show_new']) ? 'true' : 'false' ?>" aria-label="Tampilkan <?= e($b['title']) ?> di Buku terbaru"><span></span></button>
            </form>
          </td>
          <td><a href="<?= url('admin/buku/edit/' . $b['id']) ?>" class="link-b">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="muted center"><?= $q !== '' ? 'Tidak ada buku yang cocok.' : 'Belum ada buku. Klik “Tambah buku” untuk mengunggah buku pertama.' ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php view('partials/admin_bottom'); ?>
