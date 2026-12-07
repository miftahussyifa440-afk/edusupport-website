<?php
/** Halaman untuk pengunjung website. */

function route_public(string $path): void
{
    if ($path === '') {
        page_home();
        return;
    }
    $parts = explode('/', $path);
    switch ($parts[0]) {
        case 'toko-buku':
            page_toko();
            return;
        case 'kirim-naskah':
            page_kirim();
            return;
        case 'lacak-resi':
            page_lacak();
            return;
        case 'keranjang':
            page_keranjang();
            return;
        case 'blog':
            if (!empty($parts[1])) {
                page_artikel($parts[1]);
            } else {
                page_blog();
            }
            return;
        case 'sitemap.xml':
            page_sitemap();
            return;
    }
    if (count($parts) === 1) {
        $book = find_by('books', 'slug', $parts[0]);
        if ($book && (!empty($book['show_shop']) || is_admin())) {
            page_buku($book);
            return;
        }
        $page = find_by('pages', 'slug', $parts[0]);
        if ($page && (($page['status'] ?? '') === 'terbit' || is_admin())) {
            page_halaman($page);
            return;
        }
    }
    not_found();
}

function page_home(): void
{
    view('public/home', [
        'title' => 'Penerbit Buku Ber-ISBN',
        'books' => newest_books(),
        'cats' => categories(),
        'posts' => array_slice(array_values(array_filter(published_posts(), function ($p) {
            return !empty($p['home']);
        })), 0, 3),
        'hasPosts' => count(published_posts()) > 0,
    ]);
}

function page_toko(): void
{
    $q = (string)input('q');
    $cat = (string)input('kategori');
    $sort = (string)input('urut', 'terbaru');
    $all = shop_books();
    $cats = categories();
    $counts = ['' => count($all)];
    foreach ($cats as $c) {
        $counts[$c] = 0;
    }
    foreach ($all as $b) {
        if (isset($counts[$b['category']])) {
            $counts[$b['category']]++;
        }
    }
    $books = array_values(array_filter($all, function ($b) use ($q, $cat) {
        if ($cat !== '' && $b['category'] !== $cat) {
            return false;
        }
        if ($q === '') {
            return true;
        }
        $hay = mb_strtolower($b['title'] . ' ' . $b['authors'] . ' ' . $b['isbn']);
        return mb_strpos($hay, mb_strtolower($q)) !== false || mb_strpos(digits($b['isbn']), digits($q) ?: '#') !== false;
    }));
    if ($sort === 'murah') {
        usort($books, function ($a, $b) {
            return (int)$a['price'] <=> (int)$b['price'];
        });
    } elseif ($sort === 'mahal') {
        usort($books, function ($a, $b) {
            return (int)$b['price'] <=> (int)$a['price'];
        });
    } elseif ($sort === 'judul') {
        usort($books, function ($a, $b) {
            return strcasecmp($a['title'], $b['title']);
        });
    }
    $per = 12;
    $total = count($books);
    $pagesN = max(1, (int)ceil($total / $per));
    $hal = min($pagesN, max(1, (int)input('hal', 1)));
    view('public/toko', [
        'title' => 'Toko Buku',
        'books' => array_slice($books, ($hal - 1) * $per, $per),
        'total' => $total, 'hal' => $hal, 'pagesN' => $pagesN,
        'q' => $q, 'cat' => $cat, 'sort' => $sort, 'cats' => $cats, 'counts' => $counts,
    ]);
}

function page_buku(array $book): void
{
    $related = array_slice(array_values(array_filter(shop_books(), function ($b) use ($book) {
        return $b['category'] === $book['category'] && $b['id'] !== $book['id'];
    })), 0, 4);
    view('public/buku', ['title' => $book['title'], 'book' => $book, 'related' => $related,
        'metaDesc' => excerpt($book['synopsis'] ?? '', 155)]);
}

function page_halaman(array $page): void
{
    view('public/halaman', ['title' => $page['title'], 'page' => $page, 'others' => published_pages()]);
}

function page_blog(): void
{
    $label = (string)input('label');
    $posts = published_posts();
    if ($label !== '') {
        $posts = array_values(array_filter($posts, function ($p) use ($label) {
            return $p['label'] === $label;
        }));
    }
    view('public/blog', ['title' => 'Berita & Blog', 'posts' => $posts, 'label' => $label]);
}

function page_artikel(string $slug): void
{
    $post = find_by('posts', 'slug', $slug);
    if (!$post || (($post['status'] ?? '') !== 'terbit' && !is_admin())) {
        not_found();
    }
    $more = array_slice(array_values(array_filter(published_posts(), function ($p) use ($post) {
        return $p['id'] !== $post['id'];
    })), 0, 3);
    view('public/artikel', ['title' => $post['title'], 'post' => $post, 'more' => $more,
        'metaDesc' => $post['excerpt'] ?: excerpt($post['body'] ?? '', 155)]);
}

// ---------------------------------------------------------------------------
// Kirim naskah
// ---------------------------------------------------------------------------

function new_resi(): string
{
    $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alpha[random_int(0, strlen($alpha) - 1)];
        }
        $resi = 'TRB-' . date('ym') . '-' . $code;
    } while (find_by('manuscripts', 'resi', $resi));
    return $resi;
}

function package_names(): array
{
    $names = array_map(function ($p) {
        return $p['name'];
    }, settings()['general']['packages']);
    $names[] = 'Belum tahu, ingin konsultasi dulu';
    return $names;
}

function page_kirim(): void
{
    $errors = [];
    $old = [];
    if (is_post()) {
        require_csrf();
        $old = $_POST;
        if (trim($_POST['website'] ?? '') !== '') { // jebakan robot spam
            redirect('kirim-naskah');
        }
        $authors = array_values(array_filter(array_map('trim', (array)($_POST['authors'] ?? [])), 'strlen'));
        $data = [
            'sender_name' => mb_substr((string)input('nama'), 0, 120),
            'email' => mb_substr((string)input('email'), 0, 160),
            'wa' => mb_substr((string)input('wa'), 0, 30),
            'date' => (string)input('tanggal', date('Y-m-d')),
            'address' => mb_substr((string)input('alamat'), 0, 600),
            'title' => mb_substr((string)input('judul'), 0, 250),
            'authors' => array_slice(array_map(function ($a) {
                return mb_substr($a, 0, 120);
            }, $authors), 0, 6),
            'package' => (string)input('paket'),
        ];
        if ($data['sender_name'] === '') {
            $errors['nama'] = 'Nama pengirim wajib diisi.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email belum benar.';
        }
        if (strlen(digits($data['wa'])) < 9) {
            $errors['wa'] = 'Nomor WhatsApp belum benar.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
            $data['date'] = date('Y-m-d');
        }
        if ($data['address'] === '') {
            $errors['alamat'] = 'Alamat wajib diisi untuk pengiriman buku.';
        }
        if ($data['title'] === '') {
            $errors['judul'] = 'Judul buku wajib diisi.';
        }
        if (!$data['authors']) {
            $errors['authors'] = 'Isi minimal satu nama penulis.';
        }
        if (!in_array($data['package'], package_names(), true)) {
            $errors['paket'] = 'Pilih paket terbit.';
        }
        if (empty($_POST['setuju'])) {
            $errors['setuju'] = 'Centang pernyataan keaslian naskah.';
        }
        $max = min(50, upload_limit_mb());
        $docTypes = ['pdf' => ['application/pdf'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']];
        $up = [
            'naskah' => check_upload('naskah', $docTypes, $max, true),
            'kover' => check_upload('kover', IMAGE_TYPES, $max, false),
            'surat' => check_upload('surat', ['pdf' => ['application/pdf']] + IMAGE_TYPES, $max, false),
        ];
        $labels = ['naskah' => 'File naskah', 'kover' => 'Gambar ide kover', 'surat' => 'Surat pernyataan'];
        foreach ($up as $k => $u) {
            if (!$u['ok']) {
                $errors[$k] = $labels[$k] . ' ' . $u['error'] . '.';
            }
        }
        if (!$errors) {
            $resi = new_resi();
            $dir = PRIVATE_DIR . '/naskah/' . $resi;
            @mkdir($dir, 0750, true);
            $files = [];
            foreach ($up as $k => $u) {
                if (empty($u['empty'])) {
                    $fname = $k . '-' . slugify(pathinfo($u['name'], PATHINFO_FILENAME), $k) . '.' . $u['ext'];
                    if (move_uploaded_file($u['tmp'], $dir . '/' . $fname)) {
                        $files[$k] = ['file' => $fname, 'name' => $u['name'], 'size' => $u['size']];
                    }
                }
            }
            $stages = [];
            foreach (STAGES as $i => $s) {
                $stages[] = ['date' => '', 'note' => ''];
            }
            $stages[0] = ['date' => date('Y-m-d'), 'note' => 'Naskah diterima sistem, menunggu pemeriksaan admin.'];
            $row = $data + [
                'id' => new_id(), 'resi' => $resi, 'files' => $files, 'stage' => 0, 'stages' => $stages,
                'editor' => '', 'seen' => false, 'created_at' => now(), 'updated_at' => now(),
            ];
            db_upsert('manuscripts', $row);
            google_queue_sync();
            $_SESSION['sent_resi'] = $resi;
            redirect('kirim-naskah?terkirim=' . rawurlencode($resi));
        }
    }
    $sent = '';
    if (isset($_GET['terkirim']) && ($_SESSION['sent_resi'] ?? '') === $_GET['terkirim']) {
        $sent = $_SESSION['sent_resi'];
    }
    view('public/kirim', ['title' => 'Kirim Naskah', 'errors' => $errors, 'old' => $old, 'sent' => $sent,
        'packages' => package_names(), 'maxMb' => min(50, upload_limit_mb())]);
}

function page_lacak(): void
{
    $resi = strtoupper(trim((string)input('resi')));
    $m = null;
    if ($resi !== '') {
        foreach (db_all('manuscripts') as $row) {
            if (strtoupper($row['resi']) === $resi) {
                $m = $row;
                break;
            }
        }
    }
    view('public/lacak', ['title' => 'Lacak Resi', 'resi' => $resi, 'm' => $m]);
}

// ---------------------------------------------------------------------------
// Keranjang & pesanan
// ---------------------------------------------------------------------------

function page_keranjang(): void
{
    $books = [];
    foreach (shop_books() as $b) {
        $books[$b['id']] = ['id' => $b['id'], 'title' => $b['title'], 'price' => (int)$b['price'],
            'url' => book_url($b), 'cover' => !empty($b['cover']) ? url($b['cover']) : '',
            'bg' => cover_palette($b['title'])[0], 'fg' => cover_palette($b['title'])[1], 'authors' => $b['authors']];
    }
    $errors = [];
    $old = [];
    if (is_post()) {
        require_csrf();
        $old = $_POST;
        if (trim($_POST['website'] ?? '') !== '') {
            redirect('keranjang');
        }
        $cart = json_decode((string)($_POST['cart'] ?? '[]'), true);
        $items = [];
        $total = 0;
        foreach (is_array($cart) ? $cart : [] as $c) {
            $id = (string)($c['id'] ?? '');
            $qty = max(1, min(99, (int)($c['qty'] ?? 1)));
            if (isset($books[$id])) {
                $items[] = ['book_id' => $id, 'title' => $books[$id]['title'], 'price' => $books[$id]['price'], 'qty' => $qty];
                $total += $books[$id]['price'] * $qty;
            }
        }
        $name = mb_substr((string)input('nama'), 0, 120);
        $wa = mb_substr((string)input('wa'), 0, 30);
        $address = mb_substr((string)input('alamat'), 0, 600);
        $note = mb_substr((string)input('catatan'), 0, 600);
        if (!$items) {
            $errors['cart'] = 'Keranjang masih kosong.';
        }
        if ($name === '') {
            $errors['nama'] = 'Nama wajib diisi.';
        }
        if (strlen(digits($wa)) < 9) {
            $errors['wa'] = 'Nomor WhatsApp belum benar.';
        }
        if ($address === '') {
            $errors['alamat'] = 'Alamat pengiriman wajib diisi.';
        }
        if (!$errors) {
            $code = 'PSN-' . date('ymd') . '-' . strtoupper(substr(new_id(), 0, 4));
            db_upsert('orders', ['id' => new_id(), 'code' => $code, 'name' => $name, 'wa' => $wa,
                'address' => $address, 'note' => $note, 'items' => $items, 'total' => $total,
                'status' => 'Baru', 'created_at' => now(), 'updated_at' => now()]);
            google_queue_sync();
            $lines = ["Halo EduSupport, saya ingin memesan buku (kode pesanan $code):"];
            foreach ($items as $it) {
                $lines[] = '- ' . $it['qty'] . '× ' . $it['title'] . ' (' . rupiah($it['price']) . ')';
            }
            $lines[] = 'Total: ' . rupiah($total) . ' (belum termasuk ongkir)';
            $lines[] = '';
            $lines[] = 'Nama: ' . $name;
            $lines[] = 'Alamat: ' . $address;
            if ($note !== '') {
                $lines[] = 'Catatan: ' . $note;
            }
            $_SESSION['order_done'] = ['code' => $code, 'wa' => wa_link(implode("\n", $lines))];
            redirect('keranjang?pesanan=' . rawurlencode($code));
        }
    }
    $done = null;
    if (isset($_GET['pesanan']) && ($_SESSION['order_done']['code'] ?? '') === $_GET['pesanan']) {
        $done = $_SESSION['order_done'];
    }
    view('public/keranjang', ['title' => 'Keranjang', 'books' => $books, 'errors' => $errors, 'old' => $old, 'done' => $done]);
}

function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $urls = ['', 'toko-buku', 'kirim-naskah', 'lacak-resi', 'blog'];
    foreach (shop_books() as $b) {
        $urls[] = $b['slug'];
    }
    foreach (published_pages() as $p) {
        $urls[] = $p['slug'];
    }
    foreach (published_posts() as $p) {
        $urls[] = 'blog/' . $p['slug'];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) {
        echo '<url><loc>' . e(full_url($u)) . '</loc></url>';
    }
    echo '</urlset>';
}
