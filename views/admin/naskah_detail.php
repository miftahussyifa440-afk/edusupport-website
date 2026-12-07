<?php
/** @var array $m */
view('partials/admin_top', ['title' => 'Naskah ' . $m['resi'], 'nav' => $nav, 'flash' => $flash]);
$cur = (int)$m['stage'];
$fileLabels = ['naskah' => 'File naskah', 'kover' => 'Ide kover', 'surat' => 'Surat pernyataan'];
$waUser = wa_number($m['wa']);
?>
<div class="adm-head">
  <div><span class="crumb-adm"><a href="<?= url('admin/naskah') ?>">Naskah masuk</a> / <?= e($m['resi']) ?></span><h1><?= e($m['title']) ?></h1>
    <p>Oleh <?= e(implode(', ', $m['authors'])) ?> · masuk <?= e(tgl($m['created_at'], true)) ?></p></div>
  <a href="<?= url('lacak-resi') ?>?resi=<?= rawurlencode($m['resi']) ?>" class="btn btn-outline" target="_blank" rel="noopener">Lihat di Lacak Resi</a>
</div>

<div class="adm-cols cols-wide">
  <form class="panel" method="post" action="<?= url('admin/naskah/' . rawurlencode($m['resi'])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <h2>Status resi</h2>
    <div class="fgrid">
      <div class="field"><label for="stage">Tahap saat ini</label>
        <select id="stage" name="stage">
          <?php foreach (STAGES as $i => $s): ?><option value="<?= $i ?>"<?= $cur === $i ? ' selected' : '' ?>><?= $i + 1 ?>. <?= e($s[0]) ?> (sedang proses)</option><?php endforeach; ?>
          <option value="<?= count(STAGES) ?>"<?= $cur >= count(STAGES) ? ' selected' : '' ?>>Semua tahap selesai (100%)</option>
        </select>
        <span class="hint">Tahap sebelumnya otomatis ditandai selesai.</span></div>
      <div class="field"><label for="editor">Editor</label><input id="editor" name="editor" value="<?= e($m['editor'] ?? '') ?>" placeholder="Nama editor"></div>
    </div>
    <div class="field"><label for="package">Paket</label><input id="package" name="package" value="<?= e($m['package']) ?>"></div>

    <h3 class="h-mini">Catatan per tahap <span class="muted-sm">(tampil ke penulis)</span></h3>
    <div class="stage-edit">
      <?php foreach (STAGES as $i => $s): $st = $m['stages'][$i] ?? ['date' => '', 'note' => '']; ?>
        <div class="se-row<?= $i < $cur ? ' done' : ($i === $cur ? ' cur' : '') ?>">
          <span class="se-n"><?= $i + 1 ?></span>
          <div class="se-body">
            <div class="se-top"><b><?= e($s[0]) ?></b><input type="date" name="sdate[<?= $i ?>]" value="<?= e($st['date']) ?>" aria-label="Tanggal tahap <?= e($s[0]) ?>"></div>
            <textarea name="note[<?= $i ?>]" rows="2" placeholder="Catatan admin untuk tahap ini (opsional)" aria-label="Catatan tahap <?= e($s[0]) ?>"><?= e($st['note']) ?></textarea>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="field"><label for="admin_note">Catatan internal <span class="muted-sm">(tidak tampil ke penulis)</span></label><textarea id="admin_note" name="admin_note" rows="3"><?= e($m['admin_note'] ?? '') ?></textarea></div>
    <div class="form-actions"><button class="btn btn-blue" type="submit">Simpan status resi</button></div>
  </form>

  <div class="stack">
    <section class="panel">
      <h2>Data pengirim</h2>
      <div class="kv"><span>Nama</span><b><?= e($m['sender_name']) ?></b></div>
      <div class="kv"><span>Email</span><b><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></b></div>
      <div class="kv"><span>WhatsApp</span><b><?php if ($waUser !== ''): ?><a href="https://wa.me/<?= e($waUser) ?>?text=<?= rawurlencode('Halo, kami dari EduSupport terkait naskah "' . $m['title'] . '" (resi ' . $m['resi'] . ').') ?>" target="_blank" rel="noopener"><?= e($m['wa']) ?></a><?php else: ?><?= e($m['wa']) ?><?php endif; ?></b></div>
      <div class="kv"><span>Tanggal kirim</span><b><?= e(tgl($m['date'])) ?></b></div>
      <div class="kv kv-col"><span>Alamat</span><b><?= nl2br(e($m['address'])) ?></b></div>
    </section>
    <section class="panel">
      <h2>Berkas</h2>
      <?php foreach ($fileLabels as $k => $lbl): ?>
        <div class="file-row">
          <span><?= $lbl ?></span>
          <?php if (!empty($m['files'][$k])): ?>
            <a class="btn btn-outline btn-sm" href="<?= url('admin/unduh') ?>?resi=<?= rawurlencode($m['resi']) ?>&amp;berkas=<?= $k ?>">Unduh <?= e(strtoupper(pathinfo($m['files'][$k]['file'], PATHINFO_EXTENSION))) ?> · <?= number_format($m['files'][$k]['size'] / 1048576, 1, ',', '.') ?> MB</a>
          <?php else: ?><span class="muted-sm">Tidak ada</span><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
    <form class="panel danger" method="post" action="<?= url('admin/naskah/' . rawurlencode($m['resi'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
      <h2>Hapus naskah</h2>
      <p class="muted-sm">Data dan semua berkas naskah ini akan dihapus permanen dari website.</p>
      <label class="check"><input type="checkbox" name="yakin" value="1"> <span>Saya yakin ingin menghapus</span></label>
      <button class="btn btn-danger btn-sm" type="submit">Hapus naskah</button>
    </form>
  </div>
</div>
<?php view('partials/admin_bottom'); ?>
