<?php
/**
 * Website Penerbit EduSupport — bootstrap.
 * PHP 7.4+ (disarankan PHP 8.1 ke atas). Tanpa database MySQL: data disimpan
 * sebagai file JSON di folder storage/, dan bisa disalin otomatis ke Google Sheet.
 */

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('VIEWS', ROOT . '/views');
define('STORAGE', ROOT . '/storage');
define('DATA', STORAGE . '/data');
define('PRIVATE_DIR', STORAGE . '/private');
define('UPLOADS', ROOT . '/uploads');

date_default_timezone_set('Asia/Jakarta');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

error_reporting(E_ALL);
ini_set('display_errors', getenv('EDUSUPPORT_DEBUG') ? '1' : '0');
ini_set('log_errors', '1');

// Folder kerja dibuat otomatis saat pertama kali website dibuka.
foreach ([STORAGE, DATA, PRIVATE_DIR, STORAGE . '/logs', STORAGE . '/cache', STORAGE . '/backup',
          UPLOADS, UPLOADS . '/kover', UPLOADS . '/blog', UPLOADS . '/gambar'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}
// Pengaman folder: dibuat otomatis bila belum ada.
$deny = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
foreach ([STORAGE, APP, VIEWS] as $dir) {
    if (!is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', $deny);
    }
}
if (!is_file(UPLOADS . '/.htaccess')) {
    @file_put_contents(UPLOADS . '/.htaccess', "Options -Indexes\n"
        . "<FilesMatch \"\\.(php\\d?|phtml|phar|pl|py|cgi|sh|shtml|htm|html|js|svg)$\">\n" . $deny . "</FilesMatch>\n"
        . "<IfModule mod_mime.c>\n  RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar\n</IfModule>\n");
}
ini_set('error_log', STORAGE . '/logs/php-error.log');

// Aturan server (.htaccess) dibuat/diperbarui otomatis dari app/htaccess.txt.
// Baris lain di .htaccess (mis. tambahan dari cPanel) tetap dipertahankan.
(function () {
    $tpl = APP . '/htaccess.txt';
    $file = ROOT . '/.htaccess';
    if (!is_file($tpl)) {
        return;
    }
    $block = trim((string)file_get_contents($tpl));
    $cur = is_file($file) ? (string)file_get_contents($file) : '';
    if (strpos($cur, $block) !== false) {
        return;
    }
    $rest = trim(preg_replace('/# BEGIN EduSupport.*?# END EduSupport\R?/s', '', $cur));
    @file_put_contents($file, $block . "\n" . ($rest !== '' ? "\n" . $rest . "\n" : ''));
})();


require APP . '/helpers.php';
require APP . '/store.php';
require APP . '/defaults.php';
require APP . '/markdown.php';
require APP . '/google.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
define('IS_HTTPS', $https);

session_name('edusupport');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => BASE === '' ? '/' : BASE . '/',
    'secure' => IS_HTTPS,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

seed_if_empty();
register_shutdown_function('google_run_pending_sync');
