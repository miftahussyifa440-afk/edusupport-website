<?php /** @var array $rows */ $home = count(array_filter($rows, fn($a) => $a['status'] === 'Terbit' && Db::isYes($a['tampil_beranda']))); ?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px">
  <div><h1>Blog &amp; berita</h1><p class="muted" style="margin:4px 0 0">Artikel yang dinyalakan "Beranda" tampil di bagian Berita &amp; Blog halaman awal (maksimal 3).</p></div>
  <a class="btn" href="<?= e(url('/admin/blog/tambah')) ?>">+ Tulis artikel</a>
</div>
<span class="status" style="background:#FFF4EC;color:#9A3412;border:1px solid #FBD5BC;padding:8px 14px">Tampil di beranda: <?= $home ?> dari 3</span>
<div class="card" style="padding:0;overflow-x:auto">
  <table class="tabel" style="min-width:720px">
    <thead><tr><th>Artikel</th><th>Label</th><th>Tanggal</th><th>Status</th><th>Beranda</th><th><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted" style="padding:32px;text-align:center">Belum ada artikel.</td></tr><?php endif; ?>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td><div style="display:flex;gap:12px;align-items:center"><span class="mini-kover" style="width:64px;height:40px"><?php if ($a['sampul_lokal'] && is_file(PUBLIC_PATH . '/' . $a['sampul_lokal'])): ?><img src="<?= e(url($a['sampul_lokal'])) ?>" alt=""><?php endif; ?></span><b><?= e($a['judul']) ?></b></div></td>
        <td><?= e($a['label']) ?></td>
        <td style="white-space:nowrap"><?= e(Site::tanggal($a['tanggal_terbit'])) ?></td>
        <td><span class="status <?= $a['status'] === 'Terbit' ? 'ok' : 'proses' ?>"><?= e($a['status'] ?: 'Draf') ?></span></td>
        <td>
          <form method="post" action="<?= e(url('/admin/blog/beranda')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
            <button type="submit" class="saklar <?= Db::isYes($a['tampil_beranda']) ? 'on' : '' ?>" role="switch" aria-checked="<?= Db::isYes($a['tampil_beranda']) ? 'true' : 'false' ?>" aria-label="Tampilkan <?= e($a['judul']) ?> di beranda"><span></span></button>
          </form>
        </td>
        <td style="white-space:nowrap"><a href="<?= e(url('/admin/blog/edit?id=' . rawurlencode($a['id']))) ?>" style="font-weight:700">Edit</a><?php if ($a['status'] === 'Terbit'): ?> · <a href="<?= e(url('/blog/' . $a['slug'])) ?>" target="_blank" rel="noopener">Lihat</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
