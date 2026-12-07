<?php view('partials/admin_top', ['title' => 'Dasbor', 'nav' => $nav, 'flash' => $flash]); ?>
<div class="adm-head">
  <div><h1>Dasbor</h1><p>Ringkasan naskah, buku, dan pesanan EduSupport.</p></div>
  <a href="<?= url('admin/buku/tambah') ?>" class="btn btn-orange">+ Tambah buku</a>
</div>
<div class="stat-row">
  <a class="stat-card" href="<?= url('admin/naskah') ?>"><span class="sc-n"><?= $msNew ?></span><span class="sc-l">Naskah baru belum dibuka</span></a>
  <a class="stat-card" href="<?= url('admin/resi') ?>"><span class="sc-n"><?= $msActive ?></span><span class="sc-l">Naskah dalam proses</span></a>
  <a class="stat-card" href="<?= url('admin/pesanan') ?>"><span class="sc-n"><?= $ordersNew ?></span><span class="sc-l">Pesanan baru</span></a>
  <a class="stat-card" href="<?= url('admin/buku') ?>"><span class="sc-n"><?= $booksN ?></span><span class="sc-l">Buku tampil di Toko Buku</span></a>
</div>
<div class="adm-cols">
  <section class="panel">
    <div class="panel-head"><h2>Naskah terbaru</h2><a href="<?= url('admin/naskah') ?>">Semua naskah</a></div>
    <?php if ($ms): ?>
      <ul class="rows">
        <?php foreach ($ms as $m): ?>
          <li><a href="<?= url('admin/naskah/' . rawurlencode($m['resi'])) ?>">
            <span class="r-main"><b><?= e($m['title']) ?></b><?php if (empty($m['seen'])): ?> <span class="pill-new">Baru</span><?php endif; ?></span>
            <span class="r-sub"><?= e($m['resi']) ?> · <?= e($m['sender_name']) ?> · <?= e(manuscript_stage_label($m)) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="muted">Belum ada naskah masuk. Naskah dari halaman Kirim Naskah akan muncul di sini.</p><?php endif; ?>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Pesanan terbaru</h2><a href="<?= url('admin/pesanan') ?>">Semua pesanan</a></div>
    <?php if ($orders): ?>
      <ul class="rows">
        <?php foreach ($orders as $o): ?>
          <li><a href="<?= url('admin/pesanan') ?>#<?= e($o['code']) ?>"><span class="r-main"><b><?= e($o['name']) ?></b> · <?= rupiah($o['total']) ?></span>
            <span class="r-sub"><?= e($o['code']) ?> · <?= e($o['status']) ?> · <?= e(tgl($o['created_at'], true)) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="muted">Belum ada pesanan dari keranjang Toko Buku.</p><?php endif; ?>
  </section>
</div>
<?php view('partials/admin_bottom'); ?>
