<?php
// ---------------------------------------------------------------------------
// Alamat dasar website (mendukung website di folder utama maupun subfolder).
// ---------------------------------------------------------------------------
$__base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$__base = rtrim($__base, '/');
define('BASE', $__base === '.' ? '' : $__base);

const RESERVED_SLUGS = ['admin', 'toko-buku', 'kirim-naskah', 'lacak-resi', 'blog', 'keranjang',
    'uploads', 'assets', 'storage', 'app', 'views', 'index.php', 'sitemap.xml', 'robots.txt', 'favicon.ico'];

const STAGES = [
    ['Submit Naskah', 'Naskah dan berkas pendukung sudah diterima.'],
    ['Editing Naskah', 'Penyuntingan bahasa dan isi oleh tim editor.'],
    ['Layout & Desain', 'Tata letak isi dan desain kover.'],
    ['Review Penerbit', 'Pemeriksaan akhir dan persetujuan penulis.'],
    ['Review Perpusnas', 'Naskah diajukan ke Perpusnas untuk mendapatkan ISBN.'],
    ['Buku Terbit', 'ISBN terbit dan buku resmi diterbitkan.'],
    ['Proses Cetak', 'Buku dicetak sesuai paket.'],
    ['Pengiriman', 'Buku dikirim ke alamat penulis.'],
    ['Selesai', 'Buku telah diterima oleh penulis.'],
];

const BOOK_SIZES = [
    'A5' => ['label' => 'A5 · 14,8 × 21 cm', 'w' => 1200, 'h' => 1703],
    'B5' => ['label' => 'B5 · 17,6 × 25 cm', 'w' => 1200, 'h' => 1705],
    'Unesco' => ['label' => 'Unesco · 15,5 × 23 cm', 'w' => 1200, 'h' => 1781],
];

const ORDER_STATUSES = ['Baru', 'Diproses', 'Dikirim', 'Selesai', 'Batal'];
const POST_LABELS = ['Kiat', 'Panduan', 'Berita', 'Pengumuman'];

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE . '/' . $path;
}

function full_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'www.cvedusupport.com';
    return (IS_HTTPS ? 'https://' : 'http://') . $host . url($path);
}

/** Alamat yang ditampilkan ke pengunjung, mis. www.cvedusupport.com/judul-buku */
function display_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'www.cvedusupport.com';
    return $host . url($path);
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : '1';
    return url('assets/' . $path) . '?v=' . $v;
}

function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri = rawurldecode($uri);
    if (BASE !== '' && strpos($uri, BASE) === 0) {
        $uri = substr($uri, strlen(BASE));
    }
    $uri = trim($uri, '/');
    if ($uri === 'index.php') {
        $uri = '';
    }
    return $uri;
}

function redirect(string $to): void
{
    if (!preg_match('~^https?://~', $to)) {
        $to = url($to);
    }
    header('Location: ' . $to, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    if (is_string($v)) {
        $v = trim($v);
    }
    return $v;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $t = $_POST['_token'] ?? '';
    return is_string($t) && $t !== '' && hash_equals(csrf_token(), $t);
}

function require_csrf(): void
{
    if (!csrf_ok()) {
        http_response_code(419);
        flash('error', 'Sesi formulir sudah habis. Silakan coba lagi.');
        $back = $_SERVER['HTTP_REFERER'] ?? url();
        header('Location: ' . $back, true, 303);
        exit;
    }
}

function new_id(): string
{
    return bin2hex(random_bytes(6));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function slugify(string $text, string $fallback = 'tanpa-judul'): string
{
    $t = mb_strtolower($text, 'UTF-8');
    if (function_exists('iconv')) {
        $x = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t);
        if ($x !== false) {
            $t = $x;
        }
    }
    $t = preg_replace('/[^a-z0-9\s-]/', '', $t);
    $t = preg_replace('/[\s-]+/', '-', trim($t));
    $t = trim($t, '-');
    return $t !== '' ? $t : $fallback;
}

/**
 * Slug unik untuk buku & halaman (keduanya tinggal di www.cvedusupport.com/slug),
 * atau untuk artikel (di /blog/slug). Judul kembar diberi akhiran -2, -3, dst.
 */
function unique_slug(string $title, string $kind, string $exceptId = '', string $fallback = 'tanpa-judul'): string
{
    $base = slugify($title, $fallback);
    $taken = [];
    $tables = $kind === 'post' ? ['posts'] : ['books', 'pages'];
    foreach ($tables as $t) {
        foreach (db_all($t) as $row) {
            if (($row['id'] ?? '') !== $exceptId) {
                $taken[$row['slug'] ?? ''] = true;
            }
        }
    }
    if ($kind !== 'post') {
        foreach (RESERVED_SLUGS as $r) {
            $taken[$r] = true;
        }
    }
    $slug = $base;
    $n = 2;
    while (isset($taken[$slug])) {
        $slug = $base . '-' . $n++;
    }
    return $slug;
}

function rupiah($n): string
{
    return 'Rp' . number_format((int)$n, 0, ',', '.');
}

function digits(string $s): string
{
    return preg_replace('/\D+/', '', $s);
}

function tgl(string $date, bool $withTime = false): string
{
    if ($date === '' || $date === '-') {
        return '-';
    }
    $ts = strtotime($date);
    if (!$ts) {
        return $date;
    }
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September',
        'Oktober', 'November', 'Desember'];
    $s = date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $s .= ', ' . date('H.i', $ts);
    }
    return $s;
}

/** 0812xxxx → 62812xxxx untuk tautan wa.me */
function wa_number(string $raw): string
{
    $d = digits($raw);
    if ($d === '') {
        return '';
    }
    if (strpos($d, '0') === 0) {
        $d = '62' . substr($d, 1);
    } elseif (strpos($d, '8') === 0) {
        $d = '62' . $d;
    }
    return $d;
}

function wa_link(string $text = ''): string
{
    $n = wa_number(settings()['footer']['wa'] ?? '');
    if ($n === '') {
        return '';
    }
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function categories(): array
{
    $lines = preg_split('/\r\n|\r|\n/', settings()['general']['categories'] ?? '');
    return array_values(array_filter(array_map('trim', $lines), 'strlen'));
}

function book_url(array $b): string
{
    return url($b['slug']);
}

function page_url(array $p): string
{
    return url($p['slug']);
}

function post_url(array $p): string
{
    return url('blog/' . $p['slug']);
}

function logo_url(): string
{
    $custom = settings()['footer']['logo'] ?? '';
    if ($custom !== '' && is_file(ROOT . '/' . $custom)) {
        return url($custom) . '?v=' . filemtime(ROOT . '/' . $custom);
    }
    return asset('img/logo.png');
}

/** Warna kover cadangan (dipakai bila buku belum punya gambar kover). */
function cover_palette(string $key): array
{
    $p = [['#E3F2FB', '#1D6FA3'], ['#F6EBDD', '#9A3412'], ['#0F4C75', '#FFFFFF'], ['#E4EFE6', '#166534'],
        ['#831843', '#FFFFFF'], ['#EDE9FE', '#5B21B6'], ['#1E293B', '#FFFFFF'], ['#CF4A08', '#FFFFFF'],
        ['#ECFDF5', '#065F46'], ['#FEF3C7', '#92400E'], ['#E0F2FE', '#075985'], ['#1D6FA3', '#FFFFFF']];
    return $p[abs(crc32($key)) % count($p)];
}

function view(string $tpl, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    include VIEWS . '/' . $tpl . '.php';
}

function not_found(): void
{
    http_response_code(404);
    view('public/404', ['title' => 'Halaman tidak ditemukan']);
    exit;
}

function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function nl2p(string $text): string
{
    $parts = preg_split('/\n\s*\n/', str_replace("\r", '', trim($text)));
    $out = '';
    foreach ($parts as $p) {
        if (trim($p) !== '') {
            $out .= '<p>' . nl2br(e(trim($p))) . '</p>';
        }
    }
    return $out;
}

function excerpt(string $text, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags(markdown($text))));
    if (mb_strlen($t) <= $len) {
        return $t;
    }
    return rtrim(mb_substr($t, 0, $len)) . '…';
}

// ---------------------------------------------------------------------------
// Unggahan file
// ---------------------------------------------------------------------------

/**
 * Periksa file unggahan. $allowed = ['pdf' => ['application/pdf'], ...]
 * Mengembalikan ['ok'=>bool, 'error'=>string, 'ext'=>string, 'tmp'=>string]
 */
function check_upload(string $field, array $allowed, int $maxMb, bool $required): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => !$required, 'error' => $required ? 'wajib diunggah' : '', 'empty' => true];
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'ukurannya melebihi batas ' . upload_limit_mb() . ' MB'];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return ['ok' => false, 'error' => 'gagal diunggah, coba lagi'];
    }
    if ($f['size'] > $maxMb * 1024 * 1024) {
        return ['ok' => false, 'error' => 'ukurannya melebihi ' . $maxMb . ' MB'];
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if ($ext === 'jpeg') {
        $ext = 'jpg';
    }
    if (!isset($allowed[$ext])) {
        return ['ok' => false, 'error' => 'formatnya harus ' . strtoupper(implode('/', array_keys($allowed)))];
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string)finfo_file($fi, $f['tmp_name']);
        finfo_close($fi);
    }
    if ($mime !== '' && !in_array($mime, $allowed[$ext], true)) {
        return ['ok' => false, 'error' => 'isi file tidak sesuai formatnya'];
    }
    return ['ok' => true, 'error' => '', 'ext' => $ext, 'tmp' => $f['tmp_name'], 'name' => $f['name'],
        'size' => $f['size'], 'empty' => false];
}

function upload_limit_mb(): int
{
    $toMb = function ($v) {
        $v = trim((string)$v);
        if ($v === '') {
            return 0;
        }
        $n = (float)$v;
        $u = strtolower(substr($v, -1));
        if ($u === 'g') {
            return (int)($n * 1024);
        }
        if ($u === 'k') {
            return (int)max(1, $n / 1024);
        }
        if ($u === 'm') {
            return (int)$n;
        }
        return (int)max(1, $n / 1048576);
    };
    $a = $toMb(ini_get('upload_max_filesize'));
    $b = $toMb(ini_get('post_max_size'));
    $vals = array_filter([$a, $b]);
    return $vals ? min($vals) : 2;
}

const IMAGE_TYPES = ['jpg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']];

/** Simpan gambar unggahan ke folder publik uploads/{dir}. Gambar besar diperkecil bila GD tersedia. */
function save_image_upload(array $up, string $dir, string $base, int $maxW = 1600): string
{
    $name = $base . '-' . substr(new_id(), 0, 6);
    $target = UPLOADS . '/' . $dir . '/' . $name;
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring(file_get_contents($up['tmp']));
        if ($src) {
            $w = imagesx($src);
            $h = imagesy($src);
            if ($w > $maxW) {
                $nh = (int)round($h * $maxW / $w);
                $dst = imagecreatetruecolor($maxW, $nh);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $nh, $w, $h);
                imagedestroy($src);
                $src = $dst;
            }
            if ($up['ext'] === 'png') {
                imagepng($src, $target . '.png', 6);
                $file = $name . '.png';
            } else {
                imagejpeg($src, $target . '.jpg', 86);
                $file = $name . '.jpg';
            }
            imagedestroy($src);
            return 'uploads/' . $dir . '/' . $file;
        }
    }
    move_uploaded_file($up['tmp'], $target . '.' . $up['ext']);
    return 'uploads/' . $dir . '/' . $name . '.' . $up['ext'];
}

/** Simpan kover hasil potong (data:image/jpeg;base64,...) dari editor kover admin. */
function save_cover_data(string $dataUrl, string $slug): string
{
    if (!preg_match('~^data:image/(jpeg|png);base64,~', $dataUrl, $m)) {
        return '';
    }
    $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($bin === false || strlen($bin) > 8 * 1024 * 1024) {
        return '';
    }
    $info = @getimagesizefromstring($bin);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return '';
    }
    $name = $slug . '-' . substr(new_id(), 0, 6) . '.jpg';
    $path = UPLOADS . '/kover/' . $name;
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring($bin);
        if (!$img) {
            return '';
        }
        imagejpeg($img, $path, 88);
        imagedestroy($img);
    } elseif ($info[2] === IMAGETYPE_JPEG) {
        file_put_contents($path, $bin);
    } else {
        return '';
    }
    return 'uploads/kover/' . $name;
}

function delete_public_file(string $rel): void
{
    if ($rel !== '' && strpos($rel, 'uploads/') === 0 && strpos($rel, '..') === false) {
        @unlink(ROOT . '/' . $rel);
    }
}
