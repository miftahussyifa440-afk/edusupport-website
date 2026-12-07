<?php
/**
 * Dijalankan di awal setiap permintaan: memuat pengaturan, library, dan sesi.
 */
declare(strict_types=1);

define('APP_PATH', __DIR__);
define('STORAGE_PATH', __DIR__ . '/storage');

$config = require APP_PATH . '/config.php';
define('BASE_URL', rtrim($config['base_url'], '/'));
define('SETUP_CODE', (string) $config['kode_setup']);
define('CACHE_TTL', (int) $config['cache_ttl']);
define('DEBUG', (bool) $config['debug']);

// Alamat yang tidak boleh dipakai sebagai link buku/halaman karena sudah dipakai sistem.
define('RESERVED_SLUGS', [
    'admin', 'assets', 'media', 'blog', 'toko-buku', 'kirim-naskah', 'lacak-resi', 'buku',
    'cari', 'keranjang', 'masuk', 'login', 'api', 'sitemap', 'robots', 'index',
]);

date_default_timezone_set($config['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    exit('Website ini butuh PHP 8.1 atau lebih baru. Ubah di cPanel → Select PHP Version.');
}
foreach (['curl', 'json', 'mbstring'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit('Ekstensi PHP "' . $ext . '" belum aktif. Aktifkan di cPanel → Select PHP Version → Extensions.');
    }
}

require APP_PATH . '/lib/Store.php';
require APP_PATH . '/lib/Support.php';
if (!class_exists('Google')) {
    require APP_PATH . '/lib/Google.php';
}
require APP_PATH . '/lib/Drive.php';
require APP_PATH . '/lib/Db.php';
require APP_PATH . '/lib/Site.php';
require APP_PATH . '/lib/Naskah.php';

// Folder website (public_html) untuk menyimpan salinan gambar yang ditampilkan ke pengunjung.
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', dirname(APP_PATH) . '/public_html');
}

foreach (['cache', 'logs', 'uploads'] as $dir) {
    if (!is_dir(STORAGE_PATH . '/' . $dir)) {
        @mkdir(STORAGE_PATH . '/' . $dir, 0755, true);
    }
}

$https = str_starts_with(BASE_URL, 'https://');
session_name('edusupport_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

set_exception_handler(function (Throwable $e) {
    Log::write('error', get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (DEBUG) {
        echo '<pre>' . e($e) . '</pre>';
    } else {
        echo 'Maaf, terjadi kesalahan. Silakan coba beberapa saat lagi.';
    }
});
