<?php view('partials/admin_top', ['title' => 'Update status resi', 'nav' => $nav, 'flash' => $flash]); ?>
<div class="adm-head">
  <div><h1>Update status resi</h1><p>Masukkan nomor resi, lalu ubah tahap naskah. Penulis melihat perubahan itu di halaman Lacak Resi.</p></div>
</div>
<form class="panel resi-find" method="get" action="<?= url('admin/resi') ?>">
  <label for="r" class="label">Nomor resi</label>
  <div class="row-g"><input id="r" name="resi" placeholder="TRB-2612-AB12CD" required autofocus><button class="btn btn-blue" type="submit">Buka</button></div>
</form>
<section class="panel">
  <div class="panel-head"><h2>Naskah yang masih berjalan</h2><span class="muted-sm"><?= count($active) ?> naskah</span></div>
  <?php if ($active): ?>
    <ul class="rows">
      <?php foreach ($active as $m): $pct = (int)round((int)$m['stage'] / count(STAGES) * 100); ?>
        <li><a href="<?= url('admin/naskah/' . rawurlencode($m['resi'])) ?>">
          <span class="r-main"><b><?= e($m['resi']) ?></b> · <?= e($m['title']) ?></span>
          <span class="r-sub"><?= e(manuscript_stage_label($m)) ?> · <?= $pct ?>%</span>
          <span class="mini-bar"><span style="width: <?= $pct ?>%"></span></span></a></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?><p class="muted">Tidak ada naskah yang sedang berjalan.</p><?php endif; ?>
</section>
<?php view('partials/admin_bottom'); ?>
