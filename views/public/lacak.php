<?php
view('partials/header', ['title' => $title, 'active' => 'lacak', 'bodyClass' => 'bg-soft']);
$waAsk = $m ? wa_link('Halo EduSupport, saya ingin bertanya tentang naskah dengan nomor resi ' . $m['resi'] . '.') : wa_link();
?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / Lacak Resi</span>
    <h1>Lacak proses naskah</h1>
    <form class="resi-form" method="get" action="<?= url('lacak-resi') ?>">
      <label for="resi" class="sr">Nomor resi naskah</label>
      <input id="resi" name="resi" type="text" value="<?= e($resi) ?>" placeholder="Masukkan nomor resi, contoh TRB-2612-AB12CD" autocomplete="off" required>
      <button type="submit" class="btn btn-orange">Cek resi</button>
    </form>
  </div>
</section>

<div class="wrap track">
  <?php if ($resi === ''): ?>
    <div class="card track-main track-empty">
      <h2>Masukkan nomor resi</h2>
      <p class="muted">Nomor resi muncul setelah naskah berhasil dikirim, dengan format seperti <strong>TRB-2612-AB12CD</strong>. Belum mengirim naskah? <a href="<?= url('kirim-naskah') ?>">Kirim naskah sekarang</a>.</p>
    </div>
  <?php elseif (!$m): ?>
    <div class="card track-main track-empty">
      <h2>Nomor resi tidak ditemukan</h2>
      <p class="muted">Periksa kembali penulisan nomor resi <strong><?= e($resi) ?></strong>. Bila masih tidak ditemukan, hubungi admin EduSupport.</p>
    </div>
  <?php else:
    $cur = (int)$m['stage'];
    $n = count(STAGES);
    $pct = (int)round(min($cur, $n) / $n * 100);
    ?>
    <div class="card track-main">
      <div class="tm-head">
        <div><span class="muted-sm">Nomor resi</span><div class="tm-resi"><?= e($m['resi']) ?></div></div>
        <div class="tm-title"><span class="muted-sm">Judul naskah</span><div class="tm-judul"><?= e($m['title']) ?></div><span class="muted-sm">Oleh: <?= e(implode(', ', $m['authors'])) ?></span></div>
      </div>
      <div class="tm-progress">
        <div class="tp-row"><span>Progres keseluruhan</span><span class="c-blue"><?= $pct ?>%</span></div>
        <div class="bar" role="progressbar" aria-label="Progres naskah" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div style="width: <?= $pct ?>%"></div></div>
      </div>
      <ol class="steps">
        <?php foreach (STAGES as $i => $s):
          $done = $i < $cur; $isCur = $i === $cur;
          $st = $m['stages'][$i] ?? ['date' => '', 'note' => ''];
          $cls = $done ? 'done' : ($isCur ? 'cur' : 'wait'); ?>
          <li class="step <?= $cls ?>">
            <span class="dot"><?php if ($done): ?><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg><?php elseif ($isCur): ?><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg><?php else: ?><?= $i + 1 ?><?php endif; ?></span>
            <details class="step-box"<?= $isCur ? ' open' : '' ?>>
              <summary><span class="s-name"><?= e($s[0]) ?></span><span class="s-badge"><?= $done ? 'Selesai' : ($isCur ? 'Sedang proses' : 'Menunggu') ?></span>
                <svg class="chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#52606D" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
              <div class="s-body">
                <span><?= e($s[1]) ?></span>
                <span class="muted-sm">Diperbarui: <?= $st['date'] !== '' ? e(tgl($st['date'])) : '-' ?></span>
                <div class="s-note"><span>Catatan admin</span><div><?= $st['note'] !== '' ? nl2br(e($st['note'])) : ($done ? 'Tahap ini sudah selesai.' : ($isCur ? 'Sedang dikerjakan.' : 'Belum dimulai.')) ?></div></div>
              </div>
            </details>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  <?php endif; ?>

  <aside class="track-side">
    <?php if ($m): ?>
    <div class="card side-card">
      <h2>Detail naskah</h2>
      <div class="kv"><span>Paket</span><b><?= e($m['package']) ?></b></div>
      <div class="kv"><span>Tanggal masuk</span><b><?= e(tgl($m['date'])) ?></b></div>
      <div class="kv"><span>Tahap saat ini</span><b class="c-orange"><?= e(manuscript_stage_label($m)) ?></b></div>
      <?php if (($m['editor'] ?? '') !== ''): ?><div class="kv"><span>Editor</span><b><?= e($m['editor']) ?></b></div><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($waAsk !== ''): ?>
    <div class="blue-card">
      <h2>Ada pertanyaan soal naskah ini?</h2>
      <p>Sebutkan nomor resi saat menghubungi admin.</p>
      <a href="<?= e($waAsk) ?>" class="btn btn-green btn-sm" target="_blank" rel="noopener">Chat WhatsApp</a>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php view('partials/footer'); ?>
