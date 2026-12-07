<?php
view('partials/admin_top', ['title' => 'Pengaturan', 'nav' => $nav, 'flash' => $flash]);
$s = settings();
$g = $s['general'];
$f = $s['footer'];
$tabs = ['umum' => 'Umum', 'footer' => 'Footer', 'akun' => 'Akun admin', 'google' => 'Google Sheet'];
$opts = link_target_options();
$linkRow = function ($ci, $li, $l) use ($opts) {
    ob_start(); ?>
    <div class="ln" data-link-row>
      <div class="ln-top"><input name="cols[<?= $ci ?>][links][<?= $li ?>][text]" value="<?= e($l['text']) ?>" aria-label="Teks tautan" placeholder="Teks tautan"><button type="button" class="icon-x" data-link-del aria-label="Hapus tautan">×</button></div>
      <label class="ln-to">Tujuan
        <select name="cols[<?= $ci ?>][links][<?= $li ?>][to]" data-link-to>
          <?php foreach ($opts as $k => $v): ?><option value="<?= e($k) ?>"<?= ($l['to'] ?? '') === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></label>
      <input type="url" name="cols[<?= $ci ?>][links][<?= $li ?>][url]" value="<?= e($l['url'] ?? '') ?>" placeholder="https://wa.me/62..." aria-label="Alamat link lain" data-link-url<?= ($l['to'] ?? '') === 'lain' ? '' : ' hidden' ?>>
    </div>
    <?php return ob_get_clean();
};
?>
<form method="post" action="<?= url('admin/pengaturan?tab=' . $tab) ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="adm-head">
  <div><h1>Pengaturan</h1><p><?= $tab === 'footer' ? 'Perubahan footer langsung berlaku di semua halaman website.' : 'Atur isi website, akun admin, dan sambungan Google Sheet.' ?></p></div>
  <?php if ($tab !== 'google'): ?><button type="submit" class="btn btn-orange">Simpan perubahan</button><?php endif; ?>
</div>
<nav class="tabs" aria-label="Bagian pengaturan">
  <?php foreach ($tabs as $k => $v): ?><a href="<?= url('admin/pengaturan?tab=' . $k) ?>"<?= $tab === $k ? ' aria-current="page" class="on"' : '' ?>><?= $v ?></a><?php endforeach; ?>
</nav>

<?php if ($tab === 'umum'): ?>
  <div class="adm-cols">
    <section class="panel">
      <h2>Halaman awal</h2>
      <div class="field"><label for="g-top">Teks pita atas</label><input id="g-top" name="topbar" value="<?= e($g['topbar']) ?>"></div>
      <div class="fgrid">
        <div class="field"><label for="g-h1">Judul besar</label><input id="g-h1" name="hero_title" value="<?= e($g['hero_title']) ?>"></div>
        <div class="field"><label for="g-hl">Kata berwarna oranye</label><input id="g-hl" name="hero_highlight" value="<?= e($g['hero_highlight']) ?>"></div>
      </div>
      <div class="field"><label for="g-lead">Kalimat pembuka</label><textarea id="g-lead" name="hero_text" rows="3"><?= e($g['hero_text']) ?></textarea></div>
      <h3 class="h-mini">Angka pencapaian <span class="muted-sm">(kosongkan bila belum ingin ditampilkan)</span></h3>
      <div class="fgrid fgrid-3">
        <div class="field"><label for="g-s1">Naskah sudah terbit</label><input id="g-s1" name="stat_terbit" value="<?= e($g['stat_terbit']) ?>" placeholder="Contoh: 250"></div>
        <div class="field"><label for="g-s2">Penulis dan dosen</label><input id="g-s2" name="stat_penulis" value="<?= e($g['stat_penulis']) ?>" placeholder="Contoh: 180"></div>
        <div class="field"><label for="g-s3">Kampus dan sekolah mitra</label><input id="g-s3" name="stat_mitra" value="<?= e($g['stat_mitra']) ?>" placeholder="Contoh: 40"></div>
      </div>
      <h3 class="h-mini">Kategori buku</h3>
      <div class="field"><label for="g-cat" class="sr">Kategori buku</label><textarea id="g-cat" name="categories" rows="8"><?= e($g['categories']) ?></textarea><span class="hint">Satu kategori per baris. Dipakai di Toko Buku dan form tambah buku.</span></div>
      <h3 class="h-mini">Kirim naskah</h3>
      <div class="field"><label for="g-tpl">Link unduh template surat pernyataan</label><input id="g-tpl" name="template_surat" type="url" value="<?= e($g['template_surat']) ?>" placeholder="https://drive.google.com/..."><span class="hint">Mis. link Google Drive berisi file template. Kosongkan bila belum ada (tombol Unduh template disembunyikan).</span></div>
    </section>
    <section class="panel">
      <h2>Paket terbit</h2>
      <p class="muted-sm">Harga boleh angka (mis. 1500000) atau teks (mis. “Mulai Rp1,5 juta”). Kosongkan untuk menampilkan “Tanya harga”.</p>
      <?php foreach ($g['packages'] as $i => $p): ?>
        <fieldset class="pkg-edit">
          <legend>Paket <?= $i + 1 ?></legend>
          <div class="fgrid">
            <div class="field"><label>Nama paket<input name="pkg[<?= $i ?>][name]" value="<?= e($p['name']) ?>"></label></div>
            <div class="field"><label>Harga<input name="pkg[<?= $i ?>][price]" value="<?= e($p['price']) ?>" placeholder="Tanya harga"></label></div>
          </div>
          <div class="field"><label>Keterangan singkat<input name="pkg[<?= $i ?>][desc]" value="<?= e($p['desc']) ?>"></label></div>
          <div class="field"><label>Isi paket (satu per baris)<textarea name="pkg[<?= $i ?>][features]" rows="4"><?= e($p['features']) ?></textarea></label></div>
          <label class="check check-sm"><input type="radio" name="pkg_featured" value="<?= $i ?>"<?= !empty($p['featured']) ? ' checked' : '' ?>> <span>Tandai “Paling banyak dipilih”</span></label>
        </fieldset>
      <?php endforeach; ?>
      <?php $n = count($g['packages']); ?>
      <fieldset class="pkg-edit pkg-new">
        <legend>Tambah paket (opsional)</legend>
        <div class="fgrid">
          <div class="field"><label>Nama paket<input name="pkg[<?= $n ?>][name]" value=""></label></div>
          <div class="field"><label>Harga<input name="pkg[<?= $n ?>][price]" value=""></label></div>
        </div>
        <div class="field"><label>Keterangan singkat<input name="pkg[<?= $n ?>][desc]" value=""></label></div>
        <div class="field"><label>Isi paket (satu per baris)<textarea name="pkg[<?= $n ?>][features]" rows="3"></textarea></label></div>
      </fieldset>
      <p class="hint">Untuk menghapus paket, kosongkan nama paketnya lalu simpan.</p>
    </section>
  </div>

<?php elseif ($tab === 'footer'): ?>
  <div class="adm-cols">
    <section class="panel">
      <h2>Identitas &amp; kontak</h2>
      <div class="logo-row"><span class="logo-prev"><img src="<?= logo_url() ?>" alt="Logo saat ini"></span>
        <div class="stack-sm"><label class="btn btn-outline btn-sm file-btn"><span data-file-label>Ganti logo</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
          <?php if ($f['logo'] !== ''): ?><label class="check check-sm"><input type="checkbox" name="logo_awal" value="1"> <span>Pakai logo bawaan</span></label><?php endif; ?></div></div>
      <div class="field"><label for="p-alamat">Alamat kantor</label><textarea id="p-alamat" name="alamat" rows="2" placeholder="Alamat lengkap kantor"><?= e($f['alamat']) ?></textarea></div>
      <div class="field"><label for="p-wa">Nomor telepon / WhatsApp</label><input id="p-wa" name="wa" type="tel" value="<?= e($f['wa']) ?>" placeholder="08xxxxxxxxxx"><span class="hint">Dipakai untuk semua tombol WhatsApp di website (konsultasi, beli buku, pesanan).</span></div>
      <div class="field"><label for="p-email">Email</label><input id="p-email" name="email" type="email" value="<?= e($f['email']) ?>" placeholder="admin@cvedusupport.com"></div>
      <div class="field"><label for="p-copy">Teks hak cipta</label><input id="p-copy" name="copy" value="<?= e($f['copy']) ?>"></div>
      <h3 class="h-mini">Media sosial</h3>
      <?php foreach ($f['socials'] as $name => $u): ?>
        <div class="field"><label for="so-<?= e(strtolower($name)) ?>"><?= e($name) ?></label><input id="so-<?= e(strtolower($name)) ?>" type="url" name="social[<?= e($name) ?>]" value="<?= e($u) ?>" placeholder="Kosongkan jika tidak dipakai"></div>
      <?php endforeach; ?>
    </section>
    <section class="panel">
      <div><h2>Kolom tautan footer</h2><p class="muted-sm">Ubah judul kolom, teks tautan, dan halaman tujuannya. Untuk link ke luar website (WhatsApp, Google Form), pilih <b>Link lain</b> lalu tempel alamatnya. Halaman baru dari menu <a href="<?= url('admin/halaman') ?>">Halaman</a> otomatis ikut muncul di pilihan Tujuan. Tautan ke halaman draf disembunyikan dari pengunjung.</p></div>
      <div class="cols-edit">
        <?php foreach ($f['cols'] as $ci => $col): ?>
          <div class="col-edit" data-col="<?= $ci ?>">
            <label class="label-up">Judul kolom<input name="cols[<?= $ci ?>][title]" value="<?= e($col['title']) ?>"></label>
            <div data-link-list>
              <?php foreach ($col['links'] as $li => $l) echo $linkRow($ci, $li, $l); ?>
            </div>
            <button type="button" class="btn-soft-orange" data-link-add>+ Tambah tautan</button>
            <template data-link-tpl><?= $linkRow($ci, '__i__', ['text' => 'Tautan baru', 'to' => 'beranda', 'url' => '']) ?></template>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

<?php elseif ($tab === 'akun'): ?>
  <section class="panel narrow">
    <h2>Akun admin</h2>
    <div class="field"><label for="a-u">Nama pengguna</label><input id="a-u" name="username" value="<?= e($s['admin']['username']) ?>" autocomplete="username" required></div>
    <div class="field"><label for="a-p">Kata sandi baru <span class="muted-sm">(kosongkan bila tidak diganti)</span></label><input id="a-p" name="password" type="password" autocomplete="new-password" minlength="8"></div>
    <div class="field"><label for="a-p2">Ulangi kata sandi baru</label><input id="a-p2" name="password2" type="password" autocomplete="new-password"></div>
    <div class="hr"></div>
    <div class="field"><label for="a-c">Kata sandi saat ini <span class="muted-sm">(wajib untuk menyimpan)</span></label><input id="a-c" name="current" type="password" autocomplete="current-password" required></div>
  </section>

<?php else:
  $sa = google_sa();
  $gs = google_status();
  $sid = google_sheet_id(); ?>
  <div class="adm-cols">
    <section class="panel">
      <h2>Sambungan Google Sheet</h2>
      <p class="muted-sm">Data buku, naskah, pesanan, dan artikel disimpan di website, lalu disalin otomatis ke Google Sheet setiap kali ada perubahan. Tab “Buku”, “Naskah”, “Pesanan”, dan “Artikel” dibuat otomatis.</p>
      <div class="field"><label for="gg-s">Link Google Sheet</label><input id="gg-s" name="sheet" value="<?= $sid !== '' ? e('https://docs.google.com/spreadsheets/d/' . $sid . '/edit') : '' ?>" placeholder="https://docs.google.com/spreadsheets/d/…/edit"></div>
      <div class="field"><span class="label">File kunci akun layanan (JSON)</span>
        <?php if ($sa): ?><div class="ok-line">Terpasang: <b><?= e($sa['client_email']) ?></b></div><?php endif; ?>
        <label class="drop drop-sm"><span data-file-label><?= $sa ? 'Ganti file kunci JSON' : 'Pilih file kunci JSON dari Google Cloud' ?></span><input type="file" name="sa" accept=".json,application/json"></label></div>
      <div class="form-actions">
        <?php if ($sa): ?><button type="submit" name="aksi" value="putus" class="btn btn-ghost" formnovalidate>Putuskan sambungan</button><?php endif; ?>
        <button type="submit" name="aksi" value="simpan" class="btn btn-outline">Simpan</button>
        <button type="submit" name="aksi" value="sinkron" class="btn btn-blue">Simpan &amp; salin sekarang</button>
      </div>
      <div class="g-state">
        <?php if (google_ready() && $gs['last_error'] === '' && $gs['last_sync'] !== ''): ?>
          <div class="alert alert-ok">Tersambung. Terakhir disalin: <?= e(tgl($gs['last_sync'], true)) ?>.</div>
        <?php elseif ($gs['last_error'] !== '' && google_ready()): ?>
          <div class="alert alert-error">Salinan terakhir gagal: <?= e($gs['last_error']) ?></div>
        <?php else: ?>
          <div class="alert alert-info">Belum tersambung. Website tetap berjalan normal tanpa Google Sheet.</div>
        <?php endif; ?>
      </div>
    </section>
    <section class="panel panel-soft">
      <h2>Cara menyambungkan (sekali saja)</h2>
      <ol class="steps-plain">
        <li>Buat Google Sheet baru di Google Drive, beri nama <b>Database Buku EduSupport</b>, lalu salin link-nya ke kolom di samping.</li>
        <li>Buka <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>, buat project (mis. “Website EduSupport”), lalu aktifkan <b>Google Sheets API</b>.</li>
        <li>Masuk ke <b>IAM &amp; Admin → Service Accounts</b>, buat akun layanan, lalu di tab <b>Keys</b> pilih <b>Add key → JSON</b>. File JSON akan terunduh.</li>
        <li>Unggah file JSON itu di kolom samping.</li>
        <li>Di Google Sheet, klik <b>Bagikan</b> dan undang email akun layanan<?= $sa ? ' (<b>' . e($sa['client_email']) . '</b>)' : '' ?> sebagai <b>Editor</b>.</li>
        <li>Klik <b>Simpan &amp; salin sekarang</b>.</li>
      </ol>
      <p class="muted-sm">File kunci disimpan di folder yang tidak bisa dibuka dari internet. Jangan bagikan file itu ke orang lain.</p>
    </section>
  </div>
<?php endif; ?>
</form>
<?php view('partials/admin_bottom'); ?>
