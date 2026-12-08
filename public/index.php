<?php
/**
 * Pintu masuk semua halaman website EduSupport.
 * File .htaccess mengarahkan setiap alamat (misalnya /toko-buku atau /judul-buku) ke file ini.
 */
// Lokasi folder app. UBAH bila folder app tidak berada satu tingkat di atas folder website,
// misalnya pada addon domain Rumahweb: '/home/namaakun/nama-domain/app'
$APP_DIR = '/home/cakramaj/edusupport-app';
define('PUBLIC_PATH', __DIR__);
require $APP_DIR . '/bootstrap.php';
require APP_PATH . '/lib/Setup.php';

$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$post = $method === 'POST';
if ($post) {
    Auth::verifyCsrf();
}

// ---------------------------------------------------------------- PANEL ADMIN

if ($path === '/admin') {
    if (!Setup::isComplete()) {
        redirect('/admin/setup');
    }
    Auth::require();
    view('admin/dasbor', ['title' => 'Dasbor'], 'admin/layout');
    exit;
}

if ($path === '/admin/login') {
    if (!Auth::hasAdmin()) {
        redirect('/admin/setup');
    }
    $error = null;
    if ($post) {
        if (Auth::attempt(trim((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''))) {
            redirect(Setup::isComplete() ? '/admin' : '/admin/setup');
        }
        $error = !empty($_SESSION['login_wait_until']) && $_SESSION['login_wait_until'] > time()
            ? 'Terlalu banyak percobaan. Tunggu 5 menit lalu coba lagi.'
            : 'Nama pengguna atau kata sandi salah.';
    }
    view('admin/login', ['title' => 'Masuk Admin', 'error' => $error]);
    exit;
}

if ($path === '/admin/logout' && $post) {
    Auth::logout();
    redirect('/admin/login');
}

if ($path === '/admin/setup') {
    if (Auth::hasAdmin()) {
        Auth::require();
    }
    view('admin/setup', ['title' => 'Setup Website', 'steps' => Setup::steps()], 'admin/layout');
    exit;
}

if ($path === '/admin/setup/akun' && $post) {
    if (Auth::hasAdmin()) {
        Auth::require();
    } elseif (!hash_equals(SETUP_CODE, (string) ($_POST['kode_setup'] ?? '')) || SETUP_CODE === '' || str_contains(SETUP_CODE, '__')) {
        flash('error', 'Kode setup salah. Lihat kode di file app/config.php (baris kode_setup).');
        redirect('/admin/setup');
    }
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{4,30}$/', $user)) {
        flash('error', 'Nama pengguna 4–30 karakter, hanya huruf, angka, titik, garis bawah, atau tanda minus.');
    } elseif (strlen($pass) < 10) {
        flash('error', 'Kata sandi minimal 10 karakter.');
    } elseif ($pass !== ($_POST['password2'] ?? '')) {
        flash('error', 'Ulangi kata sandi belum sama.');
    } else {
        Setup::createAdmin($user, $pass);
        Auth::attempt($user, $pass);
        flash('ok', 'Akun admin dibuat. Lanjutkan ke langkah 2.');
    }
    redirect('/admin/setup');
}

if ($path === '/admin/setup/google' && $post) {
    Auth::require();
    $id = trim((string) ($_POST['client_id'] ?? ''));
    $secret = trim((string) ($_POST['client_secret'] ?? ''));
    if (!str_ends_with($id, '.apps.googleusercontent.com') || $secret === '') {
        flash('error', 'Client ID harus berakhiran .apps.googleusercontent.com, dan Client Secret wajib diisi.');
    } else {
        Store::set(['google_client_id' => $id, 'google_client_secret' => $secret]);
        flash('ok', 'Client ID dan Client Secret tersimpan. Lanjutkan ke langkah 3.');
    }
    redirect('/admin/setup');
}

if ($path === '/admin/google/connect') {
    Auth::require();
    if (!Google::hasClient()) {
        redirect('/admin/setup');
    }
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    redirect(Google::authUrl($_SESSION['oauth_state']));
}

if ($path === '/admin/google-callback') {
    Auth::require();
    if (!empty($_GET['error'])) {
        flash('error', 'Izin Google dibatalkan (' . (string) $_GET['error'] . ').');
    } elseif (empty($_GET['state']) || !hash_equals((string) ($_SESSION['oauth_state'] ?? ''), (string) $_GET['state'])) {
        flash('error', 'Permintaan tidak valid. Ulangi dari tombol "Hubungkan Google Drive".');
    } else {
        try {
            Google::exchangeCode((string) ($_GET['code'] ?? ''));
            flash('ok', 'Google Drive terhubung' . (Store::get('google_email') ? ' dengan akun ' . Store::get('google_email') : '') . '.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
    }
    unset($_SESSION['oauth_state']);
    redirect('/admin/setup');
}

if ($path === '/admin/google/putus' && $post) {
    Auth::require();
    Google::disconnect();
    flash('ok', 'Google Drive diputus. Data di Drive tidak dihapus.');
    redirect('/admin/setup');
}

if (in_array($path, ['/admin/setup/database', '/admin/setup/uji'], true) && $post) {
    Auth::require();
    try {
        $result = $path === '/admin/setup/database' ? Setup::createDatabase() : Setup::test(Auth::user());
        foreach ($result as $line) {
            flash('ok', $line);
        }
    } catch (Throwable $e) {
        Log::write('error', $e->getMessage());
        flash('error', $e->getMessage());
    }
    redirect('/admin/setup');
}

// ---------------------------------------------------------------- ADMIN: NASKAH & RESI

if (str_starts_with($path, '/admin/naskah')) {
    Auth::require();
    if (!Db::isReady()) {
        redirect('/admin/setup');
    }
}

if ($path === '/admin/naskah') {
    $all = Db::all('Naskah');
    usort($all, fn($a, $b) => strcmp($b['tanggal_kirim'], $a['tanggal_kirim']));
    $counts = array_count_values(array_column($all, 'tahap'));
    $filter = isset(Naskah::TAHAP[$_GET['tahap'] ?? '']) ? $_GET['tahap'] : '';
    $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $rows = array_values(array_filter($all, fn($n) => ($filter === '' || $n['tahap'] === $filter)
        && ($q === '' || str_contains(mb_strtolower($n['resi'] . ' ' . $n['judul'] . ' ' . $n['nama'] . ' ' . $n['penulis']), $q))));
    view('admin/naskah', ['title' => 'Naskah masuk', 'rows' => $rows, 'filter' => $filter, 'counts' => $counts], 'admin/layout');
    exit;
}

if ($path === '/admin/naskah/hapus' && $post) {
    $n = Naskah::find((string) ($_POST['resi'] ?? ''));
    if (!$n) {
        flash('error', 'Nomor resi tidak ditemukan.');
        redirect('/admin/naskah');
    }
    try {
        Db::delete('Naskah', 'resi', $n['resi']);
        for ($i = 0; $i < 50 && Db::delete('Riwayat_Resi', 'resi', $n['resi']); $i++) {
            // hapus semua riwayat tahap resi ini
        }
        $pesan = 'Resi ' . $n['resi'] . ' ("' . $n['judul'] . '") dihapus.';
        if (!empty($_POST['hapus_berkas']) && $n['folder_drive_id']) {
            try {
                Drive::trash($n['folder_drive_id']);
                $pesan .= ' Folder berkasnya dipindah ke sampah Google Drive (bisa dipulihkan 30 hari).';
            } catch (Throwable $e) {
                $pesan .= ' Folder berkas di Drive tidak bisa dipindah ke sampah, hapus manual bila perlu.';
            }
        }
        Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'hapus resi', 'detail' => $n['resi'] . ' - ' . $n['judul']]);
        flash('ok', $pesan);
    } catch (Throwable $e) {
        flash('error', 'Gagal menghapus: ' . $e->getMessage());
    }
    redirect('/admin/naskah');
}

if ($path === '/admin/naskah/lihat') {
    $n = Naskah::find((string) ($_GET['resi'] ?? ''));
    if (!$n) {
        flash('error', 'Nomor resi tidak ditemukan.');
        redirect('/admin/naskah');
    }
    if ($post) {
        try {
            $sent = Naskah::update($n, (string) ($_POST['tahap'] ?? ''), trim((string) ($_POST['catatan'] ?? '')), Auth::user(), !empty($_POST['email']));
            flash('ok', 'Status ' . $n['resi'] . ' diperbarui ke "' . $_POST['tahap'] . '".' . ($sent === true ? ' Email pemberitahuan dikirim ke penulis.' : ''));
            if ($sent === false) {
                flash('error', 'Status tersimpan, tetapi email ke penulis gagal terkirim. Kabari penulis lewat WhatsApp.');
            }
        } catch (Throwable $e) {
            flash('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
        redirect('/admin/naskah/lihat?resi=' . rawurlencode($n['resi']));
    }
    view('admin/naskah_detail', ['title' => $n['resi'], 'n' => $n], 'admin/layout');
    exit;
}

// ---------------------------------------------------------------- ADMIN: PENGATURAN, HALAMAN, BLOG

if (preg_match('#^/admin/(pengaturan|halaman|blog)#', $path)) {
    Auth::require();
    if (!Db::isReady()) {
        redirect('/admin/setup');
    }
}

if ($path === '/admin/pengaturan') {
    $tab = in_array($_GET['tab'] ?? '', ['footer', 'paket'], true) ? $_GET['tab'] : 'umum';
    if ($post) {
        try {
            if (($_POST['bagian'] ?? '') === 'paket') {
                $raw = json_decode((string) ($_POST['paket'] ?? ''), true);
                if (!is_array($raw) || !$raw) {
                    throw new RuntimeException('Data paket tidak terbaca. Muat ulang halaman lalu coba lagi.');
                }
                $pk = [];
                foreach (array_slice($raw, 0, 8) as $r) {
                    $nama = mb_substr(trim((string) ($r['nama'] ?? '')), 0, 60);
                    if ($nama === '') {
                        continue;
                    }
                    $pk[] = [
                        'nama' => $nama,
                        'keterangan' => mb_substr(trim((string) ($r['keterangan'] ?? '')), 0, 120),
                        'harga' => mb_substr(trim((string) ($r['harga'] ?? '')), 0, 60),
                        'satuan' => mb_substr(trim((string) ($r['satuan'] ?? '')), 0, 30),
                        'fasilitas' => array_slice(array_values(array_filter(array_map(fn($f) => mb_substr(trim((string) $f), 0, 120), (array) ($r['fasilitas'] ?? [])))), 0, 15),
                        'unggulan' => !empty($r['unggulan']),
                        'pita' => mb_substr(trim((string) ($r['pita'] ?? '')), 0, 40),
                        'tombol' => mb_substr(trim((string) ($r['tombol'] ?? '')), 0, 30) ?: 'Pilih paket',
                    ];
                }
                Site::saveSettings([
                    'paket' => json_encode($pk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'paket_judul' => mb_substr(trim((string) ($_POST['paket_judul'] ?? '')), 0, 80),
                    'paket_subjudul' => mb_substr(trim((string) ($_POST['paket_subjudul'] ?? '')), 0, 160),
                ]);
                flash('ok', count($pk) . ' paket tersimpan dan langsung tampil di beranda.');
            } elseif (($_POST['bagian'] ?? '') === 'footer') {
                $kolom = json_decode((string) ($_POST['footer_kolom'] ?? ''), true);
                if (!is_array($kolom)) {
                    throw new RuntimeException('Data footer tidak terbaca. Muat ulang halaman lalu coba lagi.');
                }
                $bersih = [];
                foreach ($kolom as $k) {
                    $links = [];
                    foreach ((array) ($k['tautan'] ?? []) as $t) {
                        $tuj = trim((string) ($t['tujuan'] ?? ''));
                        if ($tuj !== '' && (str_starts_with($tuj, '/') || preg_match('#^https?://#', $tuj))) {
                            $links[] = ['teks' => mb_substr(trim((string) $t['teks']), 0, 60), 'tujuan' => $tuj];
                        }
                    }
                    $bersih[] = ['judul' => mb_substr(trim((string) ($k['judul'] ?? '')), 0, 40), 'tautan' => $links];
                }
                $sosial = [];
                foreach ((array) ($_POST['sosial'] ?? []) as $nama => $link) {
                    $link = trim((string) $link);
                    $sosial[(string) $nama] = preg_match('#^https?://#', $link) ? $link : '';
                }
                Site::saveSettings([
                    'footer_kolom' => json_encode($bersih, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'sosial' => json_encode($sosial, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'hak_cipta' => trim((string) ($_POST['hak_cipta'] ?? '')),
                ]);
                flash('ok', 'Footer tersimpan. Semua halaman website sudah memakai footer baru.');
            } else {
                $vals = [
                    'whatsapp' => preg_replace('/[^0-9+]/', '', (string) ($_POST['whatsapp'] ?? '')),
                    'whatsapp_order' => preg_replace('/[^0-9+]/', '', (string) ($_POST['whatsapp_order'] ?? '')),
                    'email' => filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
                    'alamat' => trim((string) ($_POST['alamat'] ?? '')),
                    'info_promo' => trim((string) ($_POST['info_promo'] ?? '')),
                ];
                if (isset($_POST['stat_angka'])) {
                    $stat = [];
                    foreach ((array) $_POST['stat_angka'] as $i => $ang) {
                        $ang = mb_substr(trim((string) $ang), 0, 12);
                        $teks = mb_substr(trim((string) ($_POST['stat_teks'][$i] ?? '')), 0, 60);
                        if ($ang !== '' || $teks !== '') {
                            $stat[] = ['angka' => $ang, 'teks' => $teks];
                        }
                    }
                    $vals['statistik'] = json_encode($stat, JSON_UNESCAPED_UNICODE);
                }
                if (!empty($_FILES['template']) && ($_FILES['template']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
                    $vals['link_template_surat'] = Media::saveTemplate($_FILES['template']);
                }
                Site::saveSettings($vals);
                if (trim((string) ($_POST['email'] ?? '')) !== '' && $vals['email'] === '') {
                    flash('error', 'Email admin tidak valid, jadi tidak disimpan.');
                }
                flash('ok', 'Pengaturan tersimpan.');
            }
            Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'ubah pengaturan', 'detail' => $_POST['bagian'] ?? '']);
        } catch (Throwable $e) {
            flash('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
        redirect('/admin/pengaturan' . ($tab !== 'umum' ? '?tab=' . $tab : ''));
    }
    view('admin/pengaturan', ['title' => 'Pengaturan', 'tab' => $tab], 'admin/layout');
    exit;
}

if ($path === '/admin/halaman') {
    $pages = Db::all('Halaman');
    usort($pages, fn($a, $b) => [(int) $a['urutan'], $a['judul']] <=> [(int) $b['urutan'], $b['judul']]);
    view('admin/halaman', ['title' => 'Halaman', 'pages' => $pages], 'admin/layout');
    exit;
}

if ($path === '/admin/halaman/bawaan' && $post) {
    if (!Db::all('Halaman')) {
        $now = Db::now();
        $faq = json_encode([
            ['q' => 'Bagaimana cara mengirim naskah?', 'a' => 'Isi formulir di halaman Kirim Naskah, unggah naskah dan surat pernyataan, lalu simpan nomor resi yang muncul.'],
            ['q' => 'Bagaimana cara memantau proses naskah saya?', 'a' => 'Masukkan nomor resi di halaman Lacak Resi untuk melihat tahap naskah Anda.'],
            ['q' => 'Berapa lama proses menerbitkan buku?', 'a' => ''],
        ], JSON_UNESCAPED_UNICODE);
        $defs = [
            ['layanan', 'Layanan Penerbitan', 'teks', 1, 'TIDAK'], ['promo', 'Promo', 'teks', 2, 'TIDAK'],
            ['ebook-gratis', 'E-book Gratis', 'teks', 3, 'TIDAK'], ['reseller', 'Daftar Reseller', 'teks', 4, 'TIDAK'],
            ['pertanyaan-umum', 'Pertanyaan Umum', 'tanya-jawab', 5, 'TIDAK'], ['syarat-ketentuan', 'Syarat dan Ketentuan', 'teks', 6, 'TIDAK'],
            ['kebijakan-privasi', 'Kebijakan Privasi', 'teks', 7, 'TIDAK'], ['tentang-kami', 'Tentang Kami', 'teks', 8, 'YA'],
        ];
        Db::insertMany('Halaman', array_map(fn($d) => [
            'id' => Db::newId('HL') . $d[3], 'slug' => $d[0], 'judul' => $d[1], 'jenis' => $d[2], 'isi' => '',
            'tanya_jawab' => $d[2] === 'tanya-jawab' ? $faq : '', 'status' => 'Draf', 'menu_atas' => $d[4], 'urutan' => $d[3],
            'dibuat' => $now, 'diubah' => $now,
        ], $defs));
        flash('ok', '8 halaman bawaan dibuat sebagai draf. Isi lalu centang "Terbitkan" pada masing-masing halaman.');
    }
    redirect('/admin/halaman');
}

if ($path === '/admin/halaman/tambah' || $path === '/admin/halaman/edit') {
    $p = null;
    if ($path === '/admin/halaman/edit') {
        $p = Db::first('Halaman', 'id', (string) ($_GET['id'] ?? ''));
        if (!$p) {
            redirect('/admin/halaman');
        }
    }
    $old = [];
    if ($post) {
        $faq = [];
        foreach ((array) ($_POST['faq_q'] ?? []) as $i => $q) {
            $q = trim((string) $q);
            if ($q !== '') {
                $faq[] = ['q' => mb_substr($q, 0, 300), 'a' => trim((string) ($_POST['faq_a'][$i] ?? ''))];
            }
        }
        $in = [
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'jenis' => ($_POST['jenis'] ?? '') === 'tanya-jawab' ? 'tanya-jawab' : 'teks',
            'isi' => trim((string) ($_POST['isi'] ?? '')),
            'tanya_jawab' => json_encode($faq, JSON_UNESCAPED_UNICODE),
            'status' => !empty($_POST['terbit']) ? 'Terbit' : 'Draf',
            'menu_atas' => Db::bool(!empty($_POST['menu_atas'])),
            'urutan' => preg_replace('/\D/', '', (string) ($_POST['urutan'] ?? '10')) ?: '10',
            'diubah' => Db::now(),
        ];
        if ($in['judul'] === '') {
            flash('error', 'Judul halaman wajib diisi.');
            $old = $in + ['faq' => $faq];
        } else {
            try {
                $in['slug'] = (!$p || trim($p['judul']) !== $in['judul']) ? Slug::unique($in['judul'], Site::takenSlugs(), $p['slug'] ?? '') : $p['slug'];
                if ($p) {
                    Db::update('Halaman', 'id', $p['id'], $in);
                } else {
                    Db::insert('Halaman', $in + ['id' => Db::newId('HL'), 'dibuat' => Db::now()]);
                }
                Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'simpan halaman', 'detail' => $in['judul'] . ' (/' . $in['slug'] . ')']);
                flash('ok', 'Halaman "' . $in['judul'] . '" tersimpan' . ($in['status'] === 'Terbit' ? ' dan terbit di /' . $in['slug'] : ' sebagai draf') . '.');
                redirect('/admin/halaman');
            } catch (Throwable $e) {
                flash('error', 'Gagal menyimpan: ' . $e->getMessage());
                $old = $in + ['faq' => $faq];
            }
        }
    }
    view('admin/halaman_form', ['title' => $p ? 'Edit halaman' : 'Tambah halaman', 'p' => $p, 'old' => $old], 'admin/layout');
    exit;
}

if ($path === '/admin/halaman/hapus' && $post) {
    $p = Db::first('Halaman', 'id', (string) ($_POST['id'] ?? ''));
    if ($p) {
        Db::delete('Halaman', 'id', $p['id']);
        Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'hapus halaman', 'detail' => $p['judul']]);
        flash('ok', 'Halaman "' . $p['judul'] . '" dihapus.');
    }
    redirect('/admin/halaman');
}

if ($path === '/admin/blog') {
    view('admin/blog', ['title' => 'Blog & berita', 'rows' => Site::articles(false)], 'admin/layout');
    exit;
}

if ($path === '/admin/blog/tambah' || $path === '/admin/blog/edit') {
    $a = null;
    if ($path === '/admin/blog/edit') {
        $a = Db::first('Artikel', 'id', (string) ($_GET['id'] ?? ''));
        if (!$a) {
            redirect('/admin/blog');
        }
    }
    $old = [];
    if ($post) {
        $tgl = (string) ($_POST['tanggal_terbit'] ?? '');
        $in = [
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'label' => in_array($_POST['label'] ?? '', ['Kiat', 'Panduan', 'Berita', 'Pengumuman'], true) ? $_POST['label'] : 'Kiat',
            'tanggal_terbit' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) ? $tgl : date('Y-m-d'),
            'ringkasan' => trim((string) ($_POST['ringkasan'] ?? '')),
            'isi' => trim((string) ($_POST['isi'] ?? '')),
            'status' => !empty($_POST['terbit']) ? 'Terbit' : 'Draf',
            'tampil_beranda' => Db::bool(!empty($_POST['tampil_beranda'])),
            'diubah' => Db::now(),
        ];
        $errors = [];
        if ($in['judul'] === '') { $errors[] = 'Judul artikel wajib diisi.'; }
        if ($in['tampil_beranda'] === Db::YA && !($a && Db::isYes($a['tampil_beranda']))) {
            if (count(array_filter(Db::all('Artikel'), fn($x) => Db::isYes($x['tampil_beranda']))) >= 3) {
                $errors[] = 'Halaman awal sudah berisi 3 artikel. Matikan salah satu dulu di daftar Blog.';
            }
        }
        if (!$errors) {
            try {
                $in['slug'] = (!$a || trim($a['judul']) !== $in['judul'])
                    ? Slug::unique($in['judul'], array_column(Db::all('Artikel'), 'slug'), $a['slug'] ?? '') : $a['slug'];
                if (!empty($_FILES['sampul']) && ($_FILES['sampul']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
                    $img = Media::saveImage($_FILES['sampul'], 'media/blog', $in['slug'], 'drive_blog');
                    if ($a) { Media::removeLocal($a['sampul_lokal']); }
                    $in['sampul_lokal'] = $img['lokal'];
                    $in['sampul_drive_id'] = $img['drive'];
                }
                if ($a) {
                    Db::update('Artikel', 'id', $a['id'], $in);
                } else {
                    Db::insert('Artikel', $in + ['id' => Db::newId('AR'), 'dibuat' => Db::now()]);
                }
                Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'simpan artikel', 'detail' => $in['judul']]);
                flash('ok', 'Artikel "' . $in['judul'] . '" tersimpan' . ($in['status'] === 'Terbit' ? ' dan terbit.' : ' sebagai draf.'));
                redirect('/admin/blog');
            } catch (Throwable $e) {
                $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
            }
        }
        foreach ($errors as $er) { flash('error', $er); }
        $old = $in;
    }
    view('admin/blog_form', ['title' => $a ? 'Edit artikel' : 'Tulis artikel', 'a' => $a, 'old' => $old], 'admin/layout');
    exit;
}

if ($path === '/admin/blog/beranda' && $post) {
    $a = Db::first('Artikel', 'id', (string) ($_POST['id'] ?? ''));
    if ($a) {
        $on = !Db::isYes($a['tampil_beranda']);
        if ($on && count(array_filter(Db::all('Artikel'), fn($x) => Db::isYes($x['tampil_beranda']))) >= 3) {
            flash('error', 'Halaman awal sudah berisi 3 artikel. Matikan salah satu dulu.');
        } else {
            Db::update('Artikel', 'id', $a['id'], ['tampil_beranda' => Db::bool($on), 'diubah' => Db::now()]);
            flash('ok', '"' . $a['judul'] . '" ' . ($on ? 'ditampilkan di' : 'dilepas dari') . ' halaman awal.' . ($on && $a['status'] !== 'Terbit' ? ' Artikel ini masih draf, jadi baru muncul setelah diterbitkan.' : ''));
        }
    }
    redirect('/admin/blog');
}

if ($path === '/admin/blog/hapus' && $post) {
    $a = Db::first('Artikel', 'id', (string) ($_POST['id'] ?? ''));
    if ($a) {
        Db::delete('Artikel', 'id', $a['id']);
        Media::removeLocal($a['sampul_lokal']);
        flash('ok', 'Artikel "' . $a['judul'] . '" dihapus.');
    }
    redirect('/admin/blog');
}

// ---------------------------------------------------------------- ADMIN: BUKU

if (str_starts_with($path, '/admin/buku')) {
    Auth::require();
    if (!Db::isReady()) {
        redirect('/admin/setup');
    }
}

if ($path === '/admin/buku') {
    $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $books = Site::books(false);
    if ($q !== '') {
        $books = array_values(array_filter($books, fn($b) => str_contains(mb_strtolower($b['judul'] . ' ' . $b['penulis'] . ' ' . $b['isbn']), $q)));
    }
    view('admin/buku', ['title' => 'Buku', 'books' => $books], 'admin/layout');
    exit;
}

if ($path === '/admin/buku/tambah' || $path === '/admin/buku/edit') {
    $book = null;
    if ($path === '/admin/buku/edit') {
        $book = Db::first('Buku', 'id', (string) ($_GET['id'] ?? ''));
        if (!$book) {
            flash('error', 'Buku tidak ditemukan.');
            redirect('/admin/buku');
        }
    }
    $old = [];
    if ($post) {
        $in = [
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'penulis' => trim((string) ($_POST['penulis'] ?? '')),
            'isbn' => trim((string) ($_POST['isbn'] ?? '')),
            'jumlah_halaman' => preg_replace('/\D/', '', (string) ($_POST['jumlah_halaman'] ?? '')),
            'harga' => preg_replace('/\D/', '', (string) ($_POST['harga'] ?? '')),
            'kategori' => trim((string) ($_POST['kategori'] ?? '')),
            'sinopsis' => trim((string) ($_POST['sinopsis'] ?? '')),
            'ukuran_buku' => isset(Site::UKURAN[$_POST['ukuran_buku'] ?? '']) ? $_POST['ukuran_buku'] : 'A5',
            'tampil_toko' => Db::bool(!empty($_POST['tampil_toko'])),
            'tampil_terbaru' => Db::bool(!empty($_POST['tampil_terbaru'])),
        ];
        $errors = [];
        if ($in['judul'] === '') { $errors[] = 'Judul wajib diisi.'; }
        if ($in['penulis'] === '') { $errors[] = 'Nama penulis wajib diisi.'; }
        if (mb_strlen($in['isbn']) > 60) { $errors[] = 'Isian ISBN terlalu panjang (maksimal 60 karakter).'; }
        if ($in['tampil_terbaru'] === Db::YA && !($book && Db::isYes($book['tampil_terbaru']))) {
            $count = count(array_filter(Site::books(false), fn($b) => Db::isYes($b['tampil_terbaru'])));
            if ($count >= Site::MAX_TERBARU) {
                $errors[] = 'Buku terbaru sudah ' . Site::MAX_TERBARU . '. Matikan salah satu buku dulu di Daftar buku.';
            }
        }
        if ($in['tampil_terbaru'] === Db::YA) {
            $in['tampil_toko'] = Db::YA;
        }
        // Link buku boleh diisi manual (mis. agar sama dengan link yang didaftarkan ke Perpusnas).
        $slugManual = trim((string) ($_POST['slug'] ?? ''));
        $slugPilihan = '';
        if ($slugManual !== '') {
            $slugPilihan = Slug::make($slugManual);
            $dipakai = array_flip(array_filter(Site::takenSlugs(), fn($s) => $s !== '' && $s !== ($book['slug'] ?? '')));
            if (in_array($slugPilihan, RESERVED_SLUGS, true)) {
                $errors[] = 'Link "' . $slugPilihan . '" dipakai sistem. Pilih link lain.';
            } elseif (isset($dipakai[$slugPilihan])) {
                $errors[] = 'Link "' . $slugPilihan . '" sudah dipakai buku atau halaman lain.';
            }
        }
        if (!$errors) {
            try {
                $titleChanged = !$book || trim($book['judul']) !== $in['judul'];
                if ($slugPilihan !== '') {
                    $in['slug'] = $slugPilihan;
                } else {
                    $in['slug'] = $titleChanged ? Slug::unique($in['judul'], Site::takenSlugs(), $book['slug'] ?? '') : $book['slug'];
                }
                if (!empty($_POST['kover'])) {
                    $in += Cover::save((string) $_POST['kover'], $in['slug'], $book);
                }
                $in['diubah'] = Db::now();
                if ($book) {
                    Db::update('Buku', 'id', $book['id'], $in);
                    $msg = 'Buku "' . $in['judul'] . '" diperbarui.';
                } else {
                    $in['id'] = Db::newId('BK');
                    $in['dibuat'] = Db::now();
                    Db::insert('Buku', $in);
                    $msg = 'Buku "' . $in['judul'] . '" ditambahkan.';
                }
                Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => $book ? 'ubah buku' : 'tambah buku', 'detail' => $in['judul'] . ' (/' . $in['slug'] . ')']);
                flash('ok', $msg . ' Link: ' . preg_replace('#^https?://#', '', url('/' . $in['slug'])));
                redirect('/admin/buku');
            } catch (Throwable $e) {
                Log::write('error', 'Simpan buku: ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
            }
        }
        foreach ($errors as $er) {
            flash('error', $er);
        }
        $old = $in + ['slug' => $slugManual];
    }
    view('admin/buku_form', ['title' => $book ? 'Edit buku' : 'Tambah buku', 'book' => $book, 'kats' => Site::categories(), 'old' => $old], 'admin/layout');
    exit;
}

if ($path === '/admin/buku/terbaru' && $post) {
    $book = Db::first('Buku', 'id', (string) ($_POST['id'] ?? ''));
    if ($book) {
        $on = !Db::isYes($book['tampil_terbaru']);
        $count = count(array_filter(Site::books(false), fn($b) => Db::isYes($b['tampil_terbaru'])));
        if ($on && $count >= Site::MAX_TERBARU) {
            flash('error', 'Buku terbaru sudah ' . Site::MAX_TERBARU . '. Matikan salah satu dulu.');
        } else {
            $changes = ['tampil_terbaru' => Db::bool($on), 'diubah' => Db::now()];
            if ($on) {
                $changes['tampil_toko'] = Db::YA;
            }
            Db::update('Buku', 'id', $book['id'], $changes);
            flash('ok', '"' . $book['judul'] . '" ' . ($on ? 'ditampilkan di' : 'dilepas dari') . ' Buku terbaru.');
        }
    }
    redirect('/admin/buku');
}

if ($path === '/admin/buku/hapus' && $post) {
    $book = Db::first('Buku', 'id', (string) ($_POST['id'] ?? ''));
    if ($book) {
        Db::delete('Buku', 'id', $book['id']);
        Cover::remove($book);
        Db::insert('Log', ['waktu' => Db::now(), 'admin' => Auth::user(), 'aksi' => 'hapus buku', 'detail' => $book['judul']]);
        flash('ok', 'Buku "' . $book['judul'] . '" dihapus. Kovernya ada di sampah Google Drive bila perlu dipulihkan.');
    }
    redirect('/admin/buku');
}

if (str_starts_with($path, '/admin')) {
    http_response_code(404);
    exit('Halaman admin tidak ditemukan.');
}

// ---------------------------------------------------------------- HALAMAN PENGUNJUNG

if (!Db::isReady()) {
    view('segera', ['title' => 'EduSupport']);
    exit;
}

$layout = 'public/layout';

if ($path === '/') {
    view('public/home', ['title' => ''], $layout);
    exit;
}

if ($path === '/toko-buku') {
    $kat = trim((string) ($_GET['kategori'] ?? ''));
    $q = trim((string) ($_GET['q'] ?? ''));
    $books = Site::books();
    if ($kat !== '') {
        $books = array_filter($books, fn($b) => $b['kategori'] === $kat);
    }
    if ($q !== '') {
        $ql = mb_strtolower($q);
        $books = array_filter($books, fn($b) => str_contains(mb_strtolower($b['judul'] . ' ' . $b['penulis'] . ' ' . $b['isbn']), $ql));
    }
    $books = array_values($books);
    $per = 12;
    $total = count($books);
    $pages = max(1, (int) ceil($total / $per));
    $page = min($pages, max(1, (int) ($_GET['hal'] ?? 1)));
    view('public/toko', [
        'title' => 'Toko Buku', 'kats' => Site::categories(), 'kat' => $kat, 'q' => $q,
        'books' => array_slice($books, ($page - 1) * $per, $per), 'page' => $page, 'pages' => $pages, 'total' => $total,
    ], $layout);
    exit;
}

if ($path === '/kirim-naskah') {
    $errors = [];
    $old = [];
    if ($post) {
        if (($_POST['situs'] ?? '') !== '') {
            redirect('/kirim-naskah'); // kotak jebakan robot terisi: abaikan diam-diam
        }
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $errors[] = 'Total ukuran file terlalu besar. Maksimal ' . round(Naskah::maxBytes() / 1048576) . ' MB per file.';
        } elseif (Naskah::rateLimited()) {
            $errors[] = 'Terlalu banyak kiriman dari jaringan Anda dalam satu jam. Coba lagi nanti atau hubungi admin.';
        } else {
            [$data, $errors] = Naskah::validate($_POST, $_FILES);
            if (!$errors) {
                try {
                    $resi = Naskah::submit($data, $_FILES);
                    $_SESSION['resi_terakhir'] = $resi;
                    redirect('/kirim-naskah/terkirim');
                } catch (Throwable $e) {
                    Log::write('error', 'Kirim naskah: ' . $e->getMessage());
                    $errors[] = 'Maaf, naskah gagal disimpan. Silakan coba lagi beberapa saat lagi.';
                }
            }
            $old = ($data ?? []) + ['penulis_list' => (array) ($_POST['penulis'] ?? []), 'setuju' => !empty($_POST['setuju'])];
        }
    }
    view('public/kirim', ['title' => 'Kirim Naskah', 'errors' => $errors, 'old' => $old], $layout);
    exit;
}

if ($path === '/kirim-naskah/terkirim') {
    $resi = (string) ($_SESSION['resi_terakhir'] ?? '');
    $n = $resi !== '' ? Naskah::find($resi) : null;
    if (!$n) {
        redirect('/kirim-naskah');
    }
    view('public/kirim_sukses', ['title' => 'Naskah terkirim', 'resi' => $resi, 'n' => $n], $layout);
    exit;
}

if ($path === '/lacak-resi') {
    $resi = Naskah::normalizeResi((string) ($_GET['resi'] ?? ''));
    view('public/lacak', ['title' => 'Lacak Resi', 'resi' => $resi, 'n' => $resi !== '' ? Naskah::find($resi) : null], $layout);
    exit;
}

if ($path === '/blog') {
    view('public/blog', ['title' => 'Blog', 'rows' => Site::articles()], $layout);
    exit;
}

if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m) && ($a = Site::article($m[1]))) {
    view('public/artikel', ['title' => $a['judul'], 'a' => $a, 'description' => $a['ringkasan'] ?: mb_substr(preg_replace('/\s+/', ' ', $a['isi']), 0, 160),
        'ogImage' => $a['sampul_lokal'] ? url($a['sampul_lokal']) : null], $layout);
    exit;
}

// /judul-buku atau /judul-halaman
$slug = ltrim($path, '/');
if (preg_match('/^[a-z0-9-]+$/', $slug)) {
    if ($b = Site::book($slug)) {
        view('public/buku', [
            'title' => $b['judul'], 'b' => $b,
            'description' => mb_substr(preg_replace('/\s+/', ' ', $b['sinopsis']), 0, 160) ?: ('Buku ' . $b['judul'] . ' karya ' . $b['penulis'] . ', terbitan EduSupport.'),
            'ogImage' => Site::coverUrl($b),
        ], $layout);
        exit;
    }
    if ($p = Site::page($slug)) {
        view('public/halaman', ['title' => $p['judul'], 'p' => $p], $layout);
        exit;
    }
}

http_response_code(404);
view('public/info', ['title' => 'Halaman tidak ditemukan', 'message' => 'Alamat yang Anda buka tidak ada atau sudah dipindahkan.'], $layout);
