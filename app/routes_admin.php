<?php
/** Panel admin: /admin/... */

function route_admin(string $path): void
{
    $parts = explode('/', $path);
    $sub = $parts[1] ?? '';
    $s = settings();
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');

    if ($s['admin']['password_hash'] === '') {
        admin_setup();
        return;
    }
    if ($sub === 'login') {
        admin_login();
        return;
    }
    if ($sub === 'keluar') {
        if (is_post()) {
            require_csrf();
            $_SESSION = [];
            session_regenerate_id(true);
        }
        redirect('admin/login');
    }
    if (!is_admin()) {
        redirect('admin/login');
    }
    switch ($sub) {
        case '':
            admin_dasbor();
            return;
        case 'naskah':
            if (!empty($parts[2])) {
                admin_naskah_detail($parts[2]);
            } else {
                admin_naskah_list();
            }
            return;
        case 'resi':
            admin_resi();
            return;
        case 'unduh':
            admin_unduh();
            return;
        case 'buku':
            admin_buku($parts[2] ?? '', $parts[3] ?? '');
            return;
        case 'blog':
            admin_blog();
            return;
        case 'halaman':
            admin_halaman();
            return;
        case 'pesanan':
            admin_pesanan();
            return;
        case 'pengaturan':
            admin_pengaturan();
            return;
        case 'unggah-gambar':
            admin_unggah_gambar();
            return;
    }
    not_found();
}

function admin_view(string $tpl, array $vars = []): void
{
    $vars['flash'] = take_flash();
    view('admin/' . $tpl, $vars);
}

// ---------------------------------------------------------------------------
// Akun admin
// ---------------------------------------------------------------------------

function admin_setup(): void
{
    $errors = [];
    // Kode pemasangan (opsional): bila file storage/setup-code.txt ada, akun admin
    // hanya bisa dibuat oleh orang yang tahu kode di dalamnya.
    $codeFile = STORAGE . '/setup-code.txt';
    $needCode = is_file($codeFile);
    if (is_post()) {
        require_csrf();
        if ($needCode && !hash_equals(strtoupper(trim((string)file_get_contents($codeFile))), strtoupper(trim((string)input('kode'))))) {
            $errors[] = 'Kode pemasangan salah.';
        }
        $u = (string)input('username');
        $p = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u)) {
            $errors[] = 'Nama pengguna 3–40 karakter (huruf, angka, titik, garis bawah).';
        }
        if (strlen($p) < 8) {
            $errors[] = 'Kata sandi minimal 8 karakter.';
        }
        if ($p !== $p2) {
            $errors[] = 'Ulangi kata sandi dengan sama persis.';
        }
        if (!$errors && settings()['admin']['password_hash'] === '') {
            save_settings(['admin' => ['username' => $u, 'password_hash' => password_hash($p, PASSWORD_DEFAULT)]]);
            @unlink($codeFile);
            session_regenerate_id(true);
            $_SESSION['admin'] = $u;
            flash('ok', 'Akun admin dibuat. Selamat datang di panel admin EduSupport.');
            redirect('admin');
        }
    }
    view('admin/setup', ['errors' => $errors, 'needCode' => $needCode]);
}

function login_attempts(): array
{
    $f = STORAGE . '/cache/login-attempts.json';
    $all = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $cut = time() - 900;
    foreach ($all as $ip => $ts) {
        $all[$ip] = array_values(array_filter($ts, function ($t) use ($cut) { return $t > $cut; }));
        if (!$all[$ip]) {
            unset($all[$ip]);
        }
    }
    return $all;
}

function admin_login(): void
{
    if (is_admin()) {
        redirect('admin');
    }
    $error = '';
    if (is_post()) {
        require_csrf();
        $att = login_attempts();
        $ip = client_ip();
        if (count($att[$ip] ?? []) >= 5) {
            $error = 'Terlalu banyak percobaan. Tunggu 15 menit lalu coba lagi.';
        } else {
            $a = settings()['admin'];
            $u = (string)input('username');
            $p = (string)($_POST['password'] ?? '');
            if (hash_equals(strtolower($a['username']), strtolower($u)) && password_verify($p, $a['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin'] = $a['username'];
                unset($att[$ip]);
                @file_put_contents(STORAGE . '/cache/login-attempts.json', json_encode($att));
                redirect('admin');
            }
            $att[$ip][] = time();
            @file_put_contents(STORAGE . '/cache/login-attempts.json', json_encode($att));
            $error = 'Nama pengguna atau kata sandi salah.';
        }
    }
    view('admin/login', ['error' => $error]);
}

// ---------------------------------------------------------------------------
// Dasbor
// ---------------------------------------------------------------------------

function admin_dasbor(): void
{
    $ms = sort_newest(db_all('manuscripts'));
    $orders = sort_newest(db_all('orders'));
    admin_view('dasbor', [
        'nav' => 'dasbor',
        'msNew' => count(array_filter($ms, function ($m) { return empty($m['seen']); })),
        'msActive' => count(array_filter($ms, function ($m) { return (int)$m['stage'] < count(STAGES); })),
        'ordersNew' => count(array_filter($orders, function ($o) { return $o['status'] === 'Baru'; })),
        'booksN' => count(shop_books()),
        'ms' => array_slice($ms, 0, 6),
        'orders' => array_slice($orders, 0, 5),
    ]);
}

// ---------------------------------------------------------------------------
// Naskah & resi
// ---------------------------------------------------------------------------

function admin_naskah_list(): void
{
    $q = mb_strtolower((string)input('q'));
    $rows = sort_newest(db_all('manuscripts'));
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function ($m) use ($q) {
            return mb_strpos(mb_strtolower($m['resi'] . ' ' . $m['title'] . ' ' . $m['sender_name'] . ' '
                . implode(' ', $m['authors']) . ' ' . $m['email']), $q) !== false;
        }));
    }
    admin_view('naskah', ['nav' => 'naskah', 'rows' => $rows, 'q' => (string)input('q')]);
}

function admin_resi(): void
{
    $resi = strtoupper(trim((string)input('resi')));
    if ($resi !== '') {
        foreach (db_all('manuscripts') as $m) {
            if (strtoupper($m['resi']) === $resi) {
                redirect('admin/naskah/' . rawurlencode($m['resi']));
            }
        }
        flash('error', 'Nomor resi ' . $resi . ' tidak ditemukan.');
        redirect('admin/resi');
    }
    $active = array_values(array_filter(sort_newest(db_all('manuscripts')), function ($m) {
        return (int)$m['stage'] < count(STAGES);
    }));
    admin_view('resi', ['nav' => 'resi', 'active' => $active]);
}

function admin_naskah_detail(string $resi): void
{
    $m = find_by('manuscripts', 'resi', $resi);
    if (!$m) {
        not_found();
    }
    if (is_post()) {
        require_csrf();
        $action = (string)input('aksi');
        if ($action === 'hapus') {
            if (input('yakin') !== '1') {
                flash('error', 'Centang kotak konfirmasi untuk menghapus naskah.');
                redirect('admin/naskah/' . rawurlencode($resi));
            }
            db_delete('manuscripts', $m['id']);
            $dir = PRIVATE_DIR . '/naskah/' . basename($m['resi']);
            foreach (glob($dir . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
            google_queue_sync();
            flash('ok', 'Naskah ' . $m['resi'] . ' dihapus.');
            redirect('admin/naskah');
        }
        $stage = max(0, min(count(STAGES), (int)input('stage')));
        $notes = (array)($_POST['note'] ?? []);
        $dates = (array)($_POST['sdate'] ?? []);
        $stages = $m['stages'];
        foreach (STAGES as $i => $_) {
            $stages[$i]['note'] = mb_substr(trim((string)($notes[$i] ?? '')), 0, 1000);
            $d = trim((string)($dates[$i] ?? ''));
            $stages[$i]['date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';
        }
        // Tanggal otomatis untuk tahap yang baru dicapai.
        for ($i = 0; $i < min($stage + 1, count(STAGES)); $i++) {
            if ($stages[$i]['date'] === '') {
                $stages[$i]['date'] = date('Y-m-d');
            }
        }
        $m['stages'] = $stages;
        $m['stage'] = $stage;
        $m['editor'] = mb_substr((string)input('editor'), 0, 120);
        $pkg = (string)input('package');
        if ($pkg !== '') {
            $m['package'] = mb_substr($pkg, 0, 120);
        }
        $m['admin_note'] = mb_substr((string)input('admin_note'), 0, 2000);
        $m['updated_at'] = now();
        $m['seen'] = true;
        db_upsert('manuscripts', $m);
        google_queue_sync();
        flash('ok', 'Status resi ' . $m['resi'] . ' disimpan. Penulis bisa melihatnya di halaman Lacak Resi.');
        redirect('admin/naskah/' . rawurlencode($m['resi']));
    }
    if (empty($m['seen'])) {
        $m['seen'] = true;
        db_upsert('manuscripts', $m);
    }
    admin_view('naskah_detail', ['nav' => 'naskah', 'm' => $m]);
}

function admin_unduh(): void
{
    $m = find_by('manuscripts', 'resi', (string)input('resi'));
    $k = (string)input('berkas');
    if (!$m || empty($m['files'][$k])) {
        not_found();
    }
    $file = PRIVATE_DIR . '/naskah/' . basename($m['resi']) . '/' . basename($m['files'][$k]['file']);
    if (!is_file($file)) {
        not_found();
    }
    $name = $m['resi'] . '-' . $m['files'][$k]['file'];
    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
    readfile($file);
    exit;
}

// ---------------------------------------------------------------------------
// Buku
// ---------------------------------------------------------------------------

function admin_buku(string $act, string $id): void
{
    if ($act === 'tambah' || $act === 'edit') {
        admin_buku_form($act === 'edit' ? $id : '');
        return;
    }
    if (is_post()) {
        require_csrf();
        $book = find_by('books', 'id', (string)input('id'));
        if ($book && input('aksi') === 'beranda') {
            $on = empty($book['show_new']);
            $count = count(array_filter(db_all('books'), function ($b) { return !empty($b['show_new']) && !empty($b['show_shop']); }));
            if ($on && $count >= 6) {
                flash('error', 'Slot Buku terbaru sudah penuh (6). Matikan salah satu buku dulu untuk menambah yang lain.');
            } else {
                $book['show_new'] = $on;
                if ($on) {
                    $book['show_shop'] = true;
                }
                $book['updated_at'] = now();
                db_upsert('books', $book);
                google_queue_sync();
            }
        }
        redirect('admin/buku' . (input('q') !== '' ? '?q=' . rawurlencode((string)input('q')) : ''));
    }
    $q = mb_strtolower((string)input('q'));
    $rows = sort_newest(db_all('books'));
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function ($b) use ($q) {
            return mb_strpos(mb_strtolower($b['title'] . ' ' . $b['authors'] . ' ' . $b['isbn']), $q) !== false;
        }));
    }
    $newest = count(array_filter(db_all('books'), function ($b) { return !empty($b['show_new']) && !empty($b['show_shop']); }));
    admin_view('buku', ['nav' => 'buku', 'rows' => $rows, 'q' => (string)input('q'), 'newest' => $newest]);
}

function admin_buku_form(string $id): void
{
    $book = $id !== '' ? find_by('books', 'id', $id) : null;
    if ($id !== '' && !$book) {
        not_found();
    }
    $errors = [];
    if (is_post()) {
        require_csrf();
        if (input('aksi') === 'hapus' && $book) {
            if (input('yakin') !== '1') {
                flash('error', 'Centang kotak konfirmasi untuk menghapus buku.');
                redirect('admin/buku/edit/' . $book['id']);
            }
            db_delete('books', $book['id']);
            delete_public_file($book['cover'] ?? '');
            google_queue_sync();
            flash('ok', 'Buku “' . $book['title'] . '” dihapus.');
            redirect('admin/buku');
        }
        $b = $book ?: ['id' => new_id(), 'created_at' => now(), 'cover' => ''];
        $b['title'] = mb_substr((string)input('title'), 0, 250);
        $b['authors'] = mb_substr((string)input('authors'), 0, 300);
        $b['isbn'] = mb_substr((string)input('isbn'), 0, 40);
        $b['pages'] = (int)digits((string)input('pages'));
        $b['price'] = (int)digits((string)input('price'));
        $b['category'] = (string)input('category');
        $b['synopsis'] = mb_substr((string)input('synopsis'), 0, 20000);
        $b['size'] = isset(BOOK_SIZES[input('size')]) ? (string)input('size') : 'A5';
        $b['show_shop'] = input('show_shop') === '1';
        $b['show_new'] = $b['show_shop'] && input('show_new') === '1';
        if ($b['title'] === '') {
            $errors['title'] = 'Judul buku wajib diisi.';
        }
        if (!in_array($b['category'], categories(), true)) {
            $b['category'] = categories()[0] ?? '';
        }
        if (!$errors) {
            if (!$book || $book['title'] !== $b['title']) {
                $b['slug'] = unique_slug($b['title'], 'book', $b['id'], 'judul-buku');
            }
            $data = (string)($_POST['cover_data'] ?? '');
            if ($data !== '') {
                $path = save_cover_data($data, $b['slug']);
                if ($path !== '') {
                    delete_public_file($b['cover'] ?? '');
                    $b['cover'] = $path;
                } else {
                    flash('error', 'Gambar kover tidak bisa dibaca. Coba unggah JPG atau PNG lain.');
                }
            } elseif (input('hapus_kover') === '1') {
                delete_public_file($b['cover'] ?? '');
                $b['cover'] = '';
            }
            if ($b['show_new']) {
                $others = count(array_filter(db_all('books'), function ($x) use ($b) {
                    return $x['id'] !== $b['id'] && !empty($x['show_new']) && !empty($x['show_shop']);
                }));
                if ($others >= 6) {
                    $b['show_new'] = false;
                    flash('error', 'Slot Buku terbaru sudah penuh (6), jadi buku ini belum tampil di halaman awal.');
                }
            }
            $b['updated_at'] = now();
            db_upsert('books', $b);
            google_queue_sync();
            $where = $b['show_shop'] ? ($b['show_new'] ? 'Tampil di Toko Buku dan Buku terbaru di halaman awal.' : 'Tampil di Toko Buku.') : 'Disimpan sebagai draf, belum tampil.';
            $_SESSION['book_saved'] = $where;
            redirect('admin/buku/edit/' . $b['id']);
        }
        $book = $b + ($book ?: []);
    }
    $saved = $_SESSION['book_saved'] ?? '';
    unset($_SESSION['book_saved']);
    admin_view('buku_form', ['nav' => 'buku', 'book' => $book, 'errors' => $errors, 'saved' => $saved]);
}

// ---------------------------------------------------------------------------
// Blog & berita
// ---------------------------------------------------------------------------

function admin_blog(): void
{
    $posts = sort_newest(db_all('posts'));
    if (is_post()) {
        require_csrf();
        $aksi = (string)input('aksi');
        $p = find_by('posts', 'id', (string)input('id'));
        $homeCount = function ($exceptId) {
            return count(array_filter(db_all('posts'), function ($x) use ($exceptId) {
                return $x['id'] !== $exceptId && !empty($x['home']) && ($x['status'] ?? '') === 'terbit';
            }));
        };
        if ($aksi === 'beranda' && $p) {
            $on = empty($p['home']);
            if ($on && $homeCount($p['id']) >= 3) {
                flash('error', 'Halaman awal sudah berisi 3 artikel. Matikan salah satu dulu untuk menampilkan artikel lain.');
            } elseif ($on && ($p['status'] ?? '') !== 'terbit') {
                flash('error', 'Terbitkan artikel dulu sebelum ditampilkan di halaman awal.');
            } else {
                $p['home'] = $on;
                db_upsert('posts', $p);
                google_queue_sync();
            }
            redirect('admin/blog?id=' . $p['id']);
        }
        if ($aksi === 'hapus' && $p) {
            if (input('yakin') !== '1') {
                flash('error', 'Centang kotak konfirmasi untuk menghapus artikel.');
                redirect('admin/blog?id=' . $p['id']);
            }
            db_delete('posts', $p['id']);
            delete_public_file($p['cover'] ?? '');
            google_queue_sync();
            flash('ok', 'Artikel dihapus.');
            redirect('admin/blog');
        }
        if ($aksi === 'simpan' || $aksi === 'terbit' || $aksi === 'draf') {
            $row = $p ?: ['id' => new_id(), 'created_at' => now(), 'cover' => '', 'status' => 'draf', 'home' => false];
            $row['title'] = mb_substr((string)input('title'), 0, 250);
            if ($row['title'] === '') {
                flash('error', 'Judul artikel wajib diisi.');
                redirect('admin/blog' . ($p ? '?id=' . $p['id'] : '?baru=1'));
            }
            $row['slug'] = (!$p || $p['title'] !== $row['title']) ? unique_slug($row['title'], 'post', $row['id'], 'judul-artikel') : $p['slug'];
            $row['label'] = in_array(input('label'), POST_LABELS, true) ? (string)input('label') : 'Berita';
            $d = (string)input('date');
            $row['date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : date('Y-m-d');
            $row['excerpt'] = mb_substr((string)input('excerpt'), 0, 400);
            $row['body'] = mb_substr((string)($_POST['body'] ?? ''), 0, 100000);
            $up = check_upload('cover', IMAGE_TYPES, min(10, upload_limit_mb()), false);
            if (!$up['ok']) {
                flash('error', 'Gambar sampul ' . $up['error'] . '.');
            } elseif (empty($up['empty'])) {
                delete_public_file($row['cover']);
                $row['cover'] = save_image_upload($up, 'blog', slugify($row['title'], 'artikel'), 1600);
            } elseif (input('hapus_sampul') === '1') {
                delete_public_file($row['cover']);
                $row['cover'] = '';
            }
            if ($aksi === 'terbit') {
                $row['status'] = 'terbit';
            } elseif ($aksi === 'draf') {
                $row['status'] = 'draf';
            }
            $wantHome = input('home') === '1';
            if ($wantHome && $row['status'] === 'terbit' && empty($row['home']) && $homeCount($row['id']) >= 3) {
                flash('error', 'Halaman awal sudah berisi 3 artikel, jadi artikel ini belum tampil di beranda.');
                $wantHome = false;
            }
            $row['home'] = $wantHome && $row['status'] === 'terbit';
            $row['updated_at'] = now();
            db_upsert('posts', $row);
            google_queue_sync();
            if ($row['status'] === 'terbit') {
                flash('ok', 'Artikel diterbitkan. ' . ($row['home'] ? 'Artikel juga tampil di halaman awal.' : 'Artikel tampil di halaman Blog.'));
            } else {
                flash('ok', 'Draf artikel disimpan.');
            }
            redirect('admin/blog?id=' . $row['id']);
        }
        redirect('admin/blog');
    }
    $cur = null;
    if (input('baru') !== '1') {
        $cur = input('id') !== '' ? find_by('posts', 'id', (string)input('id')) : ($posts[0] ?? null);
    }
    $homeN = count(array_filter($posts, function ($x) { return !empty($x['home']) && ($x['status'] ?? '') === 'terbit'; }));
    admin_view('blog', ['nav' => 'blog', 'posts' => $posts, 'cur' => $cur, 'homeN' => $homeN]);
}

// ---------------------------------------------------------------------------
// Halaman info
// ---------------------------------------------------------------------------

function admin_halaman(): void
{
    $pages = db_all('pages');
    if (is_post()) {
        require_csrf();
        $aksi = (string)input('aksi');
        $p = find_by('pages', 'id', (string)input('id'));
        if ($aksi === 'hapus' && $p) {
            if (input('yakin') !== '1') {
                flash('error', 'Centang kotak konfirmasi untuk menghapus halaman.');
                redirect('admin/halaman?id=' . $p['id']);
            }
            db_delete('pages', $p['id']);
            flash('ok', 'Halaman “' . $p['title'] . '” dihapus. Tautan footer yang mengarah ke halaman ini otomatis disembunyikan.');
            redirect('admin/halaman');
        }
        $row = $p ?: ['id' => new_id(), 'created_at' => now(), 'status' => 'draf'];
        $row['title'] = mb_substr((string)input('title'), 0, 200);
        if ($row['title'] === '') {
            flash('error', 'Judul halaman wajib diisi.');
            redirect('admin/halaman' . ($p ? '?id=' . $p['id'] : '?baru=1'));
        }
        if (!$p || $p['title'] !== $row['title']) {
            $row['slug'] = unique_slug($row['title'], 'page', $row['id'], 'judul-halaman');
        }
        $row['type'] = input('type') === 'faq' ? 'faq' : 'teks';
        $row['body'] = mb_substr((string)($_POST['body'] ?? ''), 0, 100000);
        $faqs = [];
        $qs = (array)($_POST['faq_q'] ?? []);
        $as = (array)($_POST['faq_a'] ?? []);
        foreach ($qs as $i => $q) {
            $q = trim((string)$q);
            $a = trim((string)($as[$i] ?? ''));
            if ($q !== '' || $a !== '') {
                $faqs[] = ['q' => mb_substr($q, 0, 500), 'a' => mb_substr($a, 0, 5000)];
            }
        }
        $row['faqs'] = $faqs;
        $row['menu'] = input('menu') === '1';
        if ($aksi === 'terbit') {
            $row['status'] = 'terbit';
        } elseif ($aksi === 'draf') {
            $row['status'] = 'draf';
        }
        $row['updated_at'] = now();
        db_upsert('pages', $row);
        flash('ok', $row['status'] === 'terbit'
            ? 'Halaman diterbitkan. Sekarang bisa dipilih sebagai tujuan link di footer' . ($row['menu'] ? ' dan tampil di menu atas.' : '.')
            : 'Halaman disimpan sebagai draf (belum bisa dilihat pengunjung).');
        redirect('admin/halaman?id=' . $row['id']);
    }
    $cur = null;
    if (input('baru') !== '1') {
        $cur = input('id') !== '' ? find_by('pages', 'id', (string)input('id')) : ($pages[0] ?? null);
    }
    admin_view('halaman', ['nav' => 'halaman', 'pages' => $pages, 'cur' => $cur]);
}

// ---------------------------------------------------------------------------
// Pesanan
// ---------------------------------------------------------------------------

function admin_pesanan(): void
{
    if (is_post()) {
        require_csrf();
        $o = find_by('orders', 'id', (string)input('id'));
        if ($o) {
            if (input('aksi') === 'hapus') {
                db_delete('orders', $o['id']);
                flash('ok', 'Pesanan ' . $o['code'] . ' dihapus.');
            } elseif (in_array(input('status'), ORDER_STATUSES, true)) {
                $o['status'] = (string)input('status');
                $o['updated_at'] = now();
                db_upsert('orders', $o);
                flash('ok', 'Status pesanan ' . $o['code'] . ' menjadi ' . $o['status'] . '.');
            }
            google_queue_sync();
        }
        redirect('admin/pesanan');
    }
    admin_view('pesanan', ['nav' => 'pesanan', 'rows' => sort_newest(db_all('orders'))]);
}

// ---------------------------------------------------------------------------
// Pengaturan
// ---------------------------------------------------------------------------

function admin_pengaturan(): void
{
    $tab = (string)input('tab', 'umum');
    if (!in_array($tab, ['umum', 'footer', 'akun', 'google'], true)) {
        $tab = 'umum';
    }
    if (is_post()) {
        require_csrf();
        if ($tab === 'umum') {
            $pk = [];
            foreach ((array)($_POST['pkg'] ?? []) as $i => $p) {
                if (trim((string)($p['name'] ?? '')) === '') {
                    continue;
                }
                $pk[] = ['name' => mb_substr(trim($p['name']), 0, 80), 'desc' => mb_substr(trim((string)($p['desc'] ?? '')), 0, 160),
                    'price' => mb_substr(trim((string)($p['price'] ?? '')), 0, 40), 'features' => mb_substr((string)($p['features'] ?? ''), 0, 2000),
                    'featured' => ((string)input('pkg_featured')) === (string)$i];
            }
            $cats = implode("\n", array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)input('categories'))), 'strlen'))));
            save_settings(['general' => [
                'topbar' => mb_substr((string)input('topbar'), 0, 200),
                'hero_title' => mb_substr((string)input('hero_title'), 0, 160),
                'hero_highlight' => mb_substr((string)input('hero_highlight'), 0, 60),
                'hero_text' => mb_substr((string)input('hero_text'), 0, 400),
                'stat_terbit' => mb_substr((string)input('stat_terbit'), 0, 20),
                'stat_penulis' => mb_substr((string)input('stat_penulis'), 0, 20),
                'stat_mitra' => mb_substr((string)input('stat_mitra'), 0, 20),
                'template_surat' => preg_match('~^https?://~i', (string)input('template_surat')) ? (string)input('template_surat') : '',
                'categories' => $cats !== '' ? $cats : default_settings()['general']['categories'],
                'packages' => $pk ?: default_settings()['general']['packages'],
            ]]);
            flash('ok', 'Pengaturan umum disimpan.');
        } elseif ($tab === 'footer') {
            $cols = [];
            foreach ((array)($_POST['cols'] ?? []) as $c) {
                $links = [];
                foreach ((array)($c['links'] ?? []) as $l) {
                    $text = mb_substr(trim((string)($l['text'] ?? '')), 0, 80);
                    if ($text === '') {
                        continue;
                    }
                    $links[] = ['text' => $text, 'to' => (string)($l['to'] ?? 'beranda'), 'url' => mb_substr(trim((string)($l['url'] ?? '')), 0, 500)];
                }
                $cols[] = ['title' => mb_substr(trim((string)($c['title'] ?? '')), 0, 60), 'links' => $links];
            }
            $socials = [];
            foreach (array_keys(default_settings()['footer']['socials']) as $n) {
                $u = trim((string)($_POST['social'][$n] ?? ''));
                $socials[$n] = preg_match('~^https?://~i', $u) ? $u : '';
            }
            $patch = [
                'alamat' => mb_substr((string)input('alamat'), 0, 400),
                'wa' => mb_substr((string)input('wa'), 0, 30),
                'email' => filter_var(input('email'), FILTER_VALIDATE_EMAIL) ? (string)input('email') : '',
                'copy' => mb_substr((string)input('copy'), 0, 120),
                'socials' => $socials,
                'cols' => $cols,
            ];
            $up = check_upload('logo', ['png' => ['image/png'], 'jpg' => ['image/jpeg'], 'webp' => ['image/webp']], 5, false);
            if (!$up['ok']) {
                flash('error', 'Logo ' . $up['error'] . '.');
            } elseif (empty($up['empty'])) {
                delete_public_file(settings()['footer']['logo'] ?? '');
                $patch['logo'] = save_image_upload($up, 'gambar', 'logo', 1200);
            } elseif (input('logo_awal') === '1') {
                delete_public_file(settings()['footer']['logo'] ?? '');
                $patch['logo'] = '';
            }
            save_settings(['footer' => $patch]);
            flash('ok', 'Footer tersimpan. Semua halaman website sudah memakai footer baru.');
        } elseif ($tab === 'akun') {
            $a = settings()['admin'];
            $cur = (string)($_POST['current'] ?? '');
            $u = (string)input('username');
            $p = (string)($_POST['password'] ?? '');
            $p2 = (string)($_POST['password2'] ?? '');
            if (!password_verify($cur, $a['password_hash'])) {
                flash('error', 'Kata sandi saat ini salah.');
            } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u)) {
                flash('error', 'Nama pengguna 3–40 karakter (huruf, angka, titik, garis bawah).');
            } elseif ($p !== '' && strlen($p) < 8) {
                flash('error', 'Kata sandi baru minimal 8 karakter.');
            } elseif ($p !== $p2) {
                flash('error', 'Ulangi kata sandi baru dengan sama persis.');
            } else {
                save_settings(['admin' => ['username' => $u, 'password_hash' => $p !== '' ? password_hash($p, PASSWORD_DEFAULT) : $a['password_hash']]]);
                $_SESSION['admin'] = $u;
                flash('ok', 'Akun admin diperbarui.');
            }
        } elseif ($tab === 'google') {
            $aksi = (string)input('aksi');
            if ($aksi === 'putus') {
                @unlink(GOOGLE_SA_FILE);
                @unlink(STORAGE . '/cache/google-token.json');
                flash('ok', 'Sambungan Google Sheet diputus. Data di website tetap aman.');
            } else {
                $sheet = trim((string)input('sheet'));
                if (preg_match('~/spreadsheets/d/([a-zA-Z0-9_-]+)~', $sheet, $mm)) {
                    $sheet = $mm[1];
                }
                if ($sheet !== '' && !preg_match('/^[a-zA-Z0-9_-]{20,}$/', $sheet)) {
                    flash('error', 'Link atau ID Google Sheet belum benar.');
                    redirect('admin/pengaturan?tab=google');
                }
                save_settings(['google' => ['sheet_id' => $sheet]]);
                $up = check_upload('sa', ['json' => ['application/json', 'text/plain', 'text/json']], 1, false);
                if (!$up['ok']) {
                    flash('error', 'File kunci ' . $up['error'] . '.');
                } elseif (empty($up['empty'])) {
                    $j = json_decode((string)file_get_contents($up['tmp']), true);
                    if (!is_array($j) || ($j['type'] ?? '') !== 'service_account' || empty($j['private_key']) || empty($j['client_email'])) {
                        flash('error', 'File itu bukan kunci akun layanan (service account) Google.');
                    } else {
                        file_put_contents(GOOGLE_SA_FILE, json_encode($j));
                        @chmod(GOOGLE_SA_FILE, 0600);
                        @unlink(STORAGE . '/cache/google-token.json');
                    }
                }
                if ($aksi === 'sinkron' || $aksi === 'simpan') {
                    if (google_ready()) {
                        try {
                            google_sync_all();
                            flash('ok', 'Google Sheet tersambung. Data buku, naskah, pesanan, dan artikel sudah disalin.');
                        } catch (Throwable $e) {
                            google_set_status($e->getMessage());
                            flash('error', $e->getMessage());
                        }
                    } elseif ($aksi === 'sinkron') {
                        flash('error', 'Isi link Google Sheet dan unggah file kunci akun layanan dulu.');
                    } else {
                        flash('ok', 'Pengaturan Google Sheet disimpan.');
                    }
                }
            }
        }
        redirect('admin/pengaturan?tab=' . $tab);
    }
    admin_view('pengaturan', ['nav' => 'pengaturan', 'tab' => $tab]);
}

function admin_unggah_gambar(): void
{
    header('Content-Type: application/json');
    if (!is_post() || !csrf_ok()) {
        http_response_code(419);
        echo json_encode(['error' => 'Sesi habis, muat ulang halaman.']);
        exit;
    }
    $up = check_upload('gambar', IMAGE_TYPES, min(10, upload_limit_mb()), true);
    if (!$up['ok']) {
        echo json_encode(['error' => 'Gambar ' . $up['error'] . '.']);
        exit;
    }
    $path = save_image_upload($up, 'gambar', 'gambar', 1600);
    echo json_encode(['url' => '/' . $path]);
    exit;
}
