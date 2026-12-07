<?php
view('partials/header', ['title' => $title, 'bodyClass' => 'bg-soft']);
$o = function ($k) use ($old) { return e($old[$k] ?? ''); };
$err = function ($k) use ($errors) { return isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : ''; };
?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / <a href="<?= url('toko-buku') ?>">Toko Buku</a> / Keranjang</span>
    <h1>Keranjang belanja</h1>
  </div>
</section>
<div class="wrap two-col">
<?php if ($done): ?>
  <div class="card sent-box" data-clear-cart>
    <span class="ok-big"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
    <h2>Pesanan tercatat</h2>
    <p class="muted">Kode pesanan Anda:</p>
    <div class="resi-big"><?= e($done['code']) ?></div>
    <?php if ($done['wa'] !== ''): ?>
      <p class="muted">Langkah terakhir: kirim rincian pesanan ke WhatsApp admin untuk konfirmasi ongkir dan pembayaran.</p>
      <div class="row-c"><a href="<?= e($done['wa']) ?>" class="btn btn-green btn-lg" target="_blank" rel="noopener">Kirim pesanan lewat WhatsApp</a></div>
    <?php else: ?>
      <p class="muted">Admin EduSupport akan menghubungi Anda untuk konfirmasi ongkir dan pembayaran.</p>
    <?php endif; ?>
    <div class="row-c"><a href="<?= url('toko-buku') ?>" class="btn btn-outline">Kembali ke Toko Buku</a></div>
  </div>
<?php else: ?>
  <div class="card cart-card">
    <h2>Buku yang dipilih</h2>
    <?= $err('cart') ?>
    <div data-cart-list class="cart-list"></div>
    <p class="empty" data-cart-empty hidden>Keranjang masih kosong. <a href="<?= url('toko-buku') ?>">Pilih buku di Toko Buku</a>.</p>
    <div class="cart-total" data-cart-total-row hidden><span>Total</span><b data-cart-total>Rp0</b></div>
    <p class="muted-sm">Harga belum termasuk ongkos kirim. Ongkir dikonfirmasi admin lewat WhatsApp.</p>
  </div>
  <aside class="side">
    <form class="card form-card side-form" method="post" action="<?= url('keranjang') ?>" data-checkout>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <input type="hidden" name="cart" value="[]" data-cart-input>
      <h2>Data pemesan</h2>
      <div class="field"><label for="o-nama">Nama</label><input id="o-nama" name="nama" value="<?= $o('nama') ?>" required><?= $err('nama') ?></div>
      <div class="field"><label for="o-wa">No. WhatsApp</label><input id="o-wa" name="wa" type="tel" value="<?= $o('wa') ?>" placeholder="08123456789" required><?= $err('wa') ?></div>
      <div class="field"><label for="o-alamat">Alamat pengiriman</label><textarea id="o-alamat" name="alamat" rows="3" placeholder="Alamat lengkap beserta kode pos" required><?= $o('alamat') ?></textarea><?= $err('alamat') ?></div>
      <div class="field"><label for="o-cat">Catatan (opsional)</label><textarea id="o-cat" name="catatan" rows="2"><?= $o('catatan') ?></textarea></div>
      <button type="submit" class="btn btn-orange btn-block" data-checkout-btn>Pesan sekarang</button>
    </form>
  </aside>
<?php endif; ?>
</div>
<script>window.ES_BOOKS = <?= json_encode($books, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php view('partials/footer'); ?>
