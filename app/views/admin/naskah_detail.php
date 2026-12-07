<?php
/** @var array $n */
$tl = Naskah::timeline($n);
$wa = preg_replace('/\D/', '', $n['whatsapp']);
if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }
$names = array_keys(Naskah::TAHAP);
$curIdx = (int) array_search($n['tahap'], $names, true);
$next = $names[min($curIdx + 1, count($names) - 1)];
$files = array_filter([
    'Naskah' => $n['file_naskah_id'],
    'Ide kover' => $n['file_ide_kover_id'],
    'Surat pernyataan' => $n['file_surat_id'],
]);
?>
<div><span class="muted"><a href="<?= e(url('/admin/naskah')) ?>">Naskah masuk</a> / <?= e($n['resi']) ?></span><h1><?= e($n['judul']) ?></h1><p class="muted" style="margin:4px 0 0">Oleh <?= e($n['penulis']) ?> · <?= e($n['paket']) ?> · masuk <?= e(date('d/m/Y H:i', strtotime($n['tanggal_kirim']))) ?></p></div>

<div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
  <div style="flex:999 1 520px;min-width:0;display:flex;flex-direction:column;gap:24px">
    <form class="card" method="post" action="<?= e(url('/admin/naskah/lihat?resi=' . rawurlencode($n['resi']))) ?>">
      <?= csrf_field() ?>
      <h2>Perbarui status</h2>
      <p class="muted" style="margin:0">Tahap saat ini: <b style="color:#CF4A08"><?= e($n['tahap']) ?></b>. Catatan tampil di halaman Lacak Resi penulis.</p>
      <label>Pindahkan ke tahap
        <select name="tahap"><?php foreach ($names as $t): ?><option <?= $t === $next ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
      </label>
      <label>Catatan untuk penulis (opsional)<textarea name="catatan" rows="3" placeholder="Contoh: Naskah sedang disunting, perkiraan selesai 2 minggu."></textarea></label>
      <label class="cek-baris"><input type="checkbox" name="email" value="1" checked><span>Kirim email pemberitahuan ke <?= e($n['email']) ?></span></label>
      <div class="btns"><button class="btn" type="submit">Simpan status</button><a class="btn garis" href="<?= e(url('/lacak-resi?resi=' . rawurlencode($n['resi']))) ?>" target="_blank" rel="noopener">Lihat seperti penulis</a></div>
    </form>

    <section class="card">
      <h2>Riwayat tahap</h2>
      <ol class="riwayat">
        <?php foreach ($tl as $t): ?>
          <li class="<?= e($t['state']) ?>"><b><?= e($t['nama']) ?></b>
            <?php if ($t['waktu']): ?><span class="muted"> · <?= e(date('d/m/Y H:i', strtotime($t['waktu']))) ?></span><?php endif; ?>
            <?php if ($t['catatan'] !== ''): ?><div class="muted"><?= e($t['catatan']) ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <aside style="flex:1 1 300px;display:flex;flex-direction:column;gap:24px">
    <section class="card">
      <h2>Pengirim</h2>
      <table class="info">
        <tr><td>Nama</td><td><?= e($n['nama']) ?></td></tr>
        <tr><td>Email</td><td><a href="mailto:<?= e($n['email']) ?>"><?= e($n['email']) ?></a></td></tr>
        <tr><td>WhatsApp</td><td><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= e($n['whatsapp']) ?></a></td></tr>
        <tr><td>Alamat</td><td style="white-space:pre-line"><?= e($n['alamat']) ?></td></tr>
      </table>
    </section>
    <section class="card">
      <h2>Berkas di Google Drive</h2>
      <?php foreach ($files as $label => $id): ?><a class="btn garis" href="<?= e(Drive::fileUrl($id)) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endforeach; ?>
      <?php if ($n['folder_drive_id']): ?><a href="<?= e(Drive::folderUrl($n['folder_drive_id'])) ?>" target="_blank" rel="noopener">Buka folder naskah ini</a><?php endif; ?>
    </section>
    <form class="card" method="post" action="<?= e(url('/admin/naskah/hapus')) ?>" data-judul="Hapus resi <?= e($n['resi']) ?>?" data-konfirmasi="Data naskah dan riwayat tahapnya dihapus. Penulis tidak bisa melacak resi ini lagi." data-tombol="Ya, hapus resi" data-proses="Menghapus resi…">
      <?= csrf_field() ?><input type="hidden" name="resi" value="<?= e($n['resi']) ?>">
      <h2>Hapus resi</h2>
      <p class="muted" style="margin:0">Data naskah dan riwayat tahapnya dihapus dari database. Nomor resi ini tidak bisa dilacak lagi.</p>
      <label class="cek-baris"><input type="checkbox" name="hapus_berkas" value="1" checked><span>Pindahkan folder berkasnya ke sampah Google Drive</span></label>
      <div class="btns"><button class="btn merah" type="submit">Hapus resi ini</button></div>
    </form>
  </aside>
</div>
