<?php /** @var array $rows @var string $filter @var array $counts */ ?>
<div><h1>Naskah masuk</h1><p class="muted" style="margin:4px 0 0">Data dari tab <b>Naskah</b>. File setiap naskah ada di folder Drive <b>Naskah Masuk</b>.</p></div>
<div class="btns">
  <form method="get" action="<?= e(url('/admin/naskah')) ?>" style="display:flex;gap:8px;flex:1 1 320px">
    <?php if ($filter !== ''): ?><input type="hidden" name="tahap" value="<?= e($filter) ?>"><?php endif; ?>
    <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari resi, judul, atau nama pengirim" style="flex:1" aria-label="Cari naskah"><button class="btn garis" type="submit">Cari</button>
  </form>
</div>
<nav class="filter-tahap" aria-label="Saring tahap">
  <a href="<?= e(url('/admin/naskah')) ?>" class="<?= $filter === '' ? 'aktif' : '' ?>">Semua <span><?= array_sum($counts) ?></span></a>
  <?php foreach (array_keys(Naskah::TAHAP) as $t): ?>
    <a href="<?= e(url('/admin/naskah?tahap=' . rawurlencode($t))) ?>" class="<?= $filter === $t ? 'aktif' : '' ?>"><?= e($t) ?> <span><?= $counts[$t] ?? 0 ?></span></a>
  <?php endforeach; ?>
</nav>
<div class="card" style="padding:0;overflow-x:auto">
  <table class="tabel">
    <thead><tr><th>Resi</th><th>Judul &amp; penulis</th><th>Pengirim</th><th>Paket</th><th>Masuk</th><th>Tahap</th><th><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted" style="padding:32px;text-align:center">Belum ada naskah<?= $filter ? ' di tahap ini' : '' ?>.</td></tr><?php endif; ?>
    <?php foreach ($rows as $n): ?>
      <tr>
        <td style="white-space:nowrap;font-weight:700"><?= e($n['resi']) ?></td>
        <td><b><?= e($n['judul']) ?></b><div class="muted" style="font-size:12px"><?= e($n['penulis']) ?></div></td>
        <td><?= e($n['nama']) ?><div class="muted" style="font-size:12px"><?= e($n['whatsapp']) ?></div></td>
        <td><?= e(str_replace('Paket ', '', $n['paket'])) ?></td>
        <td style="white-space:nowrap"><?= e(date('d/m/Y', strtotime($n['tanggal_kirim']))) ?></td>
        <td><span class="status <?= $n['tahap'] === 'Selesai' ? 'ok' : 'proses' ?>"><?= e($n['tahap']) ?></span></td>
        <td style="white-space:nowrap"><a href="<?= e(url('/admin/naskah/lihat?resi=' . rawurlencode($n['resi']))) ?>" style="font-weight:700">Buka</a>
          <form method="post" action="<?= e(url('/admin/naskah/hapus')) ?>" style="display:inline;margin-left:14px" data-judul="Hapus resi <?= e($n['resi']) ?>?" data-konfirmasi="Naskah &quot;<?= e($n['judul']) ?>&quot; dari <?= e($n['nama']) ?> akan dihapus. Penulis tidak bisa melacak resi ini lagi, dan folder berkasnya dipindah ke sampah Google Drive (bisa dipulihkan 30 hari)." data-tombol="Ya, hapus resi" data-proses="Menghapus resi…"><?= csrf_field() ?><input type="hidden" name="resi" value="<?= e($n['resi']) ?>"><input type="hidden" name="hapus_berkas" value="1"><button type="submit" style="background:none;border:0;padding:0;color:#B42318;font:inherit;font-weight:700;cursor:pointer">Hapus</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
