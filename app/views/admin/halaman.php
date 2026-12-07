<?php /** @var array $pages */ ?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px">
  <div><h1>Halaman</h1><p class="muted" style="margin:4px 0 0">Halaman info seperti Tentang Kami, Pertanyaan Umum, atau Syarat dan Ketentuan. Halaman yang terbit bisa dipilih sebagai tujuan link di footer.</p></div>
  <div class="btns">
    <?php if (!$pages): ?><form method="post" action="<?= e(url('/admin/halaman/bawaan')) ?>"><?= csrf_field() ?><button class="btn garis" type="submit">Buat halaman bawaan</button></form><?php endif; ?>
    <a class="btn" href="<?= e(url('/admin/halaman/tambah')) ?>">+ Tambah halaman</a>
  </div>
</div>
<div class="card" style="padding:0;overflow-x:auto">
  <table class="tabel" style="min-width:680px">
    <thead><tr><th>Judul</th><th>Link</th><th>Bentuk</th><th>Status</th><th>Menu atas</th><th><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php if (!$pages): ?><tr><td colspan="6" class="muted" style="padding:32px;text-align:center">Belum ada halaman. Klik "Buat halaman bawaan" untuk membuat draf Layanan, Promo, Pertanyaan Umum, Syarat dan Ketentuan, Kebijakan Privasi, dan lainnya sesuai link di footer.</td></tr><?php endif; ?>
    <?php foreach ($pages as $p): ?>
      <tr>
        <td style="font-weight:700"><?= e($p['judul']) ?></td>
        <td><?php if ($p['status'] === 'Terbit'): ?><a href="<?= e(url('/' . $p['slug'])) ?>" target="_blank" rel="noopener">/<?= e($p['slug']) ?></a><?php else: ?><span class="muted">/<?= e($p['slug']) ?></span><?php endif; ?></td>
        <td><?= $p['jenis'] === 'tanya-jawab' ? 'Tanya-jawab' : 'Teks biasa' ?></td>
        <td><span class="status <?= $p['status'] === 'Terbit' ? 'ok' : 'proses' ?>"><?= e($p['status'] ?: 'Draf') ?></span></td>
        <td><?= Db::isYes($p['menu_atas']) ? 'Ya' : '–' ?></td>
        <td><a href="<?= e(url('/admin/halaman/edit?id=' . rawurlencode($p['id']))) ?>" style="font-weight:700">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
