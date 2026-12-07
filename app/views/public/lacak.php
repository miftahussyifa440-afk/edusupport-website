<?php /** @var string $resi @var ?array $n */ ?>
<section class="pita-judul"><div class="wadah">
  <span class="remah"><a href="<?= e(url('/')) ?>">Beranda</a> / Lacak Resi</span>
  <h1>Lacak proses naskah</h1>
  <form class="cari" method="get" action="<?= e(url('/lacak-resi')) ?>">
    <input type="text" name="resi" value="<?= e($resi) ?>" placeholder="Masukkan nomor resi, contoh: TRB-2612-7HX4Q2" aria-label="Nomor resi naskah" required autocomplete="off">
    <button class="btn" type="submit">Cek resi</button>
  </form>
</div></section>
<div class="wadah" style="padding-top:32px;padding-bottom:72px">
<?php if ($resi === ''): ?>
  <p style="color:#52606D;max-width:640px">Nomor resi ada di halaman setelah naskah dikirim dan di email konfirmasi dari kami.</p>
<?php elseif (!$n): ?>
  <div class="galat" role="alert" style="max-width:720px">Nomor resi <b><?= e($resi) ?></b> tidak ditemukan. Periksa kembali penulisannya, atau hubungi admin.</div>
<?php else: $tl = Naskah::timeline($n); $pct = Naskah::percent($n); ?>
  <div style="display:flex;flex-wrap:wrap;gap:28px;align-items:flex-start">
    <div class="kartu-lacak" style="flex:999 1 560px;min-width:0">
      <div class="kepala-lacak">
        <div><small>Nomor resi</small><b class="resi"><?= e($n['resi']) ?></b></div>
        <div style="text-align:right"><small>Judul naskah</small><b style="color:#CF4A08;display:block"><?= e($n['judul']) ?></b><small>Oleh: <?= e($n['penulis']) ?></small></div>
      </div>
      <div style="padding:22px 26px 6px">
        <div style="display:flex;justify-content:space-between;font-weight:700;font-size:14px;margin-bottom:8px"><span>Progres keseluruhan</span><span style="color:#1D6FA3"><?= $pct ?>%</span></div>
        <div class="bar" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Progres naskah"><span style="width:<?= $pct ?>%"></span></div>
      </div>
      <ol class="tahapan">
        <?php foreach ($tl as $i => $t): ?>
          <li class="<?= e($t['state']) ?>">
            <span class="titik" aria-hidden="true"><?= $t['state'] === 'selesai' ? '✓' : ($t['state'] === 'proses' ? '●' : $i + 1) ?></span>
            <details <?= $t['state'] === 'proses' ? 'open' : '' ?>>
              <summary><span><?= e($t['nama']) ?></span><em><?= $t['state'] === 'selesai' ? 'Selesai' : ($t['state'] === 'proses' ? 'Sedang proses' : 'Menunggu') ?></em></summary>
              <div class="isi-tahap">
                <span><?= e($t['ket']) ?></span>
                <?php if ($t['waktu']): ?><small>Diperbarui: <?= e(date('d/m/Y H:i', strtotime($t['waktu']))) ?></small><?php endif; ?>
                <?php if ($t['catatan'] !== ''): ?><div class="catatan"><b>Catatan admin</b><br><?= nl2br(e($t['catatan'])) ?></div><?php endif; ?>
              </div>
            </details>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <aside class="kartu-samping" style="flex:1 1 280px">
      <b>Detail naskah</b>
      <dl class="mini"><dt>Paket</dt><dd><?= e($n['paket']) ?></dd><dt>Tanggal masuk</dt><dd><?= e(date('d/m/Y', strtotime($n['tanggal_kirim']))) ?></dd><dt>Tahap saat ini</dt><dd style="color:#CF4A08"><?= e($n['tahap']) ?></dd></dl>
      <?php if ($wa = Site::waLink('Halo EduSupport, saya ingin menanyakan naskah dengan resi ' . $n['resi'] . '.')): ?><a class="btn hijau" href="<?= e($wa) ?>" target="_blank" rel="noopener">Tanya admin lewat WhatsApp</a><?php endif; ?>
    </aside>
  </div>
<?php endif; ?>
</div>
