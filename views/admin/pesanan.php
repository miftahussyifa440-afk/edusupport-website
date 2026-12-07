<?php view('partials/admin_top', ['title' => 'Pesanan', 'nav' => $nav, 'flash' => $flash]); ?>
<div class="adm-head">
  <div><h1>Pesanan</h1><p>Pesanan dari keranjang Toko Buku. Pembeli diarahkan mengirim rincian pesanan ke WhatsApp admin untuk konfirmasi ongkir dan pembayaran.</p></div>
</div>
<div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Pesanan</th><th>Pemesan</th><th>Buku</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $o): $wa = wa_number($o['wa']); ?>
        <tr id="<?= e($o['code']) ?>">
          <td><b><?= e($o['code']) ?></b><div class="muted-xs"><?= e(tgl($o['created_at'], true)) ?></div></td>
          <td><?= e($o['name']) ?><div class="muted-xs"><?php if ($wa !== ''): ?><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= e($o['wa']) ?></a><?php else: ?><?= e($o['wa']) ?><?php endif; ?></div>
            <div class="muted-xs"><?= nl2br(e($o['address'])) ?></div><?php if (!empty($o['note'])): ?><div class="muted-xs">Catatan: <?= e($o['note']) ?></div><?php endif; ?></td>
          <td><?php foreach ($o['items'] as $it): ?><div><?= (int)$it['qty'] ?>× <?= e($it['title']) ?></div><?php endforeach; ?></td>
          <td class="nowrap"><?= rupiah($o['total']) ?></td>
          <td>
            <form method="post" action="<?= url('admin/pesanan') ?>" class="row-g">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($o['id']) ?>">
              <select name="status" aria-label="Status pesanan <?= e($o['code']) ?>"><?php foreach (ORDER_STATUSES as $st): ?><option<?= $o['status'] === $st ? ' selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select>
              <button class="btn btn-outline btn-sm" type="submit">Simpan</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="muted center">Belum ada pesanan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php view('partials/admin_bottom'); ?>
