<?php view('partials/admin_top', ['title' => 'Naskah masuk', 'nav' => $nav, 'flash' => $flash]); ?>
<div class="adm-head">
  <div><h1>Naskah masuk</h1><p>Naskah yang dikirim penulis lewat halaman Kirim Naskah. Klik baris untuk membuka berkas dan memperbarui status resi.</p></div>
</div>
<form class="adm-tools" method="get" action="<?= url('admin/naskah') ?>">
  <div class="adm-search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari resi, judul, pengirim, atau penulis" aria-label="Cari naskah"></div>
  <span class="muted-sm"><?= count($rows) ?> naskah</span>
</form>
<div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Nomor resi</th><th>Judul naskah</th><th>Pengirim</th><th>Paket</th><th>Tahap</th><th>Masuk</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $m): $href = url('admin/naskah/' . rawurlencode($m['resi'])); ?>
        <tr class="<?= empty($m['seen']) ? 'unread' : '' ?>">
          <td><a href="<?= $href ?>" class="b"><?= e($m['resi']) ?></a><?php if (empty($m['seen'])): ?> <span class="pill-new">Baru</span><?php endif; ?></td>
          <td><a href="<?= $href ?>"><?= e($m['title']) ?></a><div class="muted-xs"><?= e(implode(', ', $m['authors'])) ?></div></td>
          <td><?= e($m['sender_name']) ?><div class="muted-xs"><?= e($m['wa']) ?></div></td>
          <td><?= e($m['package']) ?></td>
          <td><span class="stage-pill<?= (int)$m['stage'] >= count(STAGES) ? ' done' : '' ?>"><?= e(manuscript_stage_label($m)) ?></span></td>
          <td class="nowrap"><?= e(tgl($m['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted center">Belum ada naskah<?= $q !== '' ? ' yang cocok' : '' ?>.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php view('partials/admin_bottom'); ?>
