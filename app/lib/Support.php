<?php
/**
 * Alat bantu kecil: cache, catatan error, pembuat link dari judul, login admin, tampilan.
 */

final class Cache
{
    private static function path(string $key): string
    {
        return STORAGE_PATH . '/cache/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $key) . '.json';
    }

    /** Mengambil isi cache bila belum lebih tua dari $ttl detik. null bila tidak ada. */
    public static function get(string $key, int $ttl)
    {
        $f = self::path($key);
        if (!is_file($f) || filemtime($f) < time() - $ttl) {
            return null;
        }
        $d = json_decode((string) file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }

    public static function put(string $key, array $value): void
    {
        $f = self::path($key);
        $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, $f);
    }

    /** Menghapus cache yang namanya diawali $prefix (misalnya "db_" = semua tabel). */
    public static function forget(string $prefix): void
    {
        $safe = preg_replace('/[^A-Za-z0-9_\-]/', '_', $prefix);
        foreach (glob(STORAGE_PATH . '/cache/' . $safe . '*.json') ?: [] as $f) {
            @unlink($f);
        }
    }
}

final class Log
{
    public static function write(string $channel, string $message): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        @file_put_contents(STORAGE_PATH . '/logs/' . $channel . '-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}

final class Slug
{
    /** "Kurikulum & Asesmen: Edisi 2" → "kurikulum-asesmen-edisi-2" */
    public static function make(string $text): string
    {
        $t = trim($text);
        if (function_exists('transliterator_transliterate')) {
            $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $t);
        } else {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
        }
        $t = strtolower($t);
        $t = preg_replace('/[^a-z0-9\s-]/', '', $t);
        $t = preg_replace('/[\s-]+/', '-', trim($t));
        return trim($t, '-') ?: 'tanpa-judul';
    }

    /** Membuat slug yang belum dipakai: judul kembar diberi akhiran -2, -3, dst. */
    public static function unique(string $text, array $taken, string $ignore = ''): string
    {
        $base = self::make($text);
        $taken = array_flip(array_filter($taken, fn($s) => $s !== '' && $s !== $ignore));
        $reserved = array_flip(RESERVED_SLUGS);
        $slug = $base;
        $n = 2;
        while (isset($taken[$slug]) || isset($reserved[$slug])) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}

final class Auth
{
    public static function hasAdmin(): bool
    {
        return (bool) Store::get('admin_user');
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin']) && $_SESSION['admin'] === Store::get('admin_user');
    }

    public static function user(): string
    {
        return (string) ($_SESSION['admin'] ?? '');
    }

    public static function require(): void
    {
        if (!self::check()) {
            redirect('/admin/login');
        }
    }

    public static function attempt(string $user, string $pass): bool
    {
        $wait = (int) ($_SESSION['login_wait_until'] ?? 0);
        if ($wait > time()) {
            return false;
        }
        $ok = hash_equals((string) Store::get('admin_user'), $user)
            && password_verify($pass, (string) Store::get('admin_hash'));
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $user;
            unset($_SESSION['login_fail'], $_SESSION['login_wait_until']);
            return true;
        }
        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_wait_until'] = time() + 300;
            $_SESSION['login_fail'] = 0;
        }
        Log::write('login', 'Gagal login: ' . $user . ' dari ' . ($_SERVER['REMOTE_ADDR'] ?? '-'));
        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    public static function verifyCsrf(): void
    {
        if (!hash_equals(self::csrf(), (string) ($_POST['_csrf'] ?? ''))) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Auth::csrf()) . '">';
}

/** Menampilkan file tampilan di app/views, dibungkus tata letak. */
function view(string $name, array $vars = [], ?string $layout = null): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_PATH . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require APP_PATH . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
}
