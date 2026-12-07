<?php /** @var array $books */
$jmlTerbaru = count(array_filter($books, fn($b) => Db::isYes($b['tampil_terbaru']) && Db::isYes($b['tampil_toko'])));
?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px">
  <div><h1>Daftar buku</h1><p class="muted" style="margin:4px 0 0">Data dari tab <b>Buku</b> di Google Sheet. Kover tersimpan di folder Drive <b>Kover Buku</b>.</p></div>
  <a class="btn" href="<?= e(url('/admin/buku/tambah')) ?>">+ Tambah buku</a>
</div>
<div class="btns">
  <form method="get" action="<?= e(url('/admin/buku')) ?>" style="display:flex;gap:8px;flex:1 1 300px"><input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari judul, penulis, atau ISBN" style="flex:1" aria-label="Cari buku"><button class="btn garis" type="submit">Cari</button></form>
  <span class="status" style="background:#FFF4EC;color:#9A3412;border:1px solid #FBD5BC;padding:8px 14px">Buku terbaru di beranda: <?= $jmlTerbaru ?> dari <?= Site::MAX_TERBARU ?></span>
</div>
<div class="card" style="padding:0;overflow-x:auto">
  <table class="tabel">
    <thead><tr><th>Buku</th><th>Penulis</th><th>ISBN</th><th>Harga</th><th>Toko Buku</th><th>Buku terbaru</th><th><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php if (!$books): ?><tr><td colspan="7" class="muted" style="padding:32px;text-align:center">Belum ada buku. Klik "Tambah buku".</td></tr><?php endif; ?>
    <?php foreach ($books as $b): $src = Site::coverUrl($b); ?>
      <tr>
        <td><div style="display:flex;gap:12px;align-items:center">
          <span class="mini-kover"><?php if ($src): ?><img src="<?= e($src) ?>" alt=""><?php endif; ?></span>
          <div><a href="<?= e(url('/' . $b['slug'])) ?>" target="_blank" rel="noopener" style="font-weight:700;color:#0F1F2A"><?= e($b['judul']) ?></a><div class="muted" style="font-size:12px"><?= e(preg_replace('#^https?://#', '', url('/' . $b['slug']))) ?></div></div>
        </div></td>
        <td><?= e($b['penulis']) ?></td>
        <td><?= e($b['isbn']) ?></td>
        <td style="white-space:nowrap"><?= e(Site::rupiah($b['harga'])) ?></td>
        <td><span class="status <?= Db::isYes($b['tampil_toko']) ? 'ok' : '' ?>"><?= Db::isYes($b['tampil_toko']) ? 'Tampil' : 'Disembunyikan' ?></span></td>
        <td>
          <form method="post" action="<?= e(url('/admin/buku/terbaru')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($b['id']) ?>">
            <button type="submit" class="saklar <?= Db::isYes($b['tampil_terbaru']) ? 'on' : '' ?>" role="switch" aria-checked="<?= Db::isYes($b['tampil_terbaru']) ? 'true' : 'false' ?>" aria-label="Tampilkan <?= e($b['judul']) ?> di Buku terbaru"><span></span></button>
          </form>
        </td>
        <td style="white-space:nowrap"><a href="<?= e(url('/admin/buku/edit?id=' . rawurlencode($b['id']))) ?>" style="font-weight:700">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
