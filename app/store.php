<?php
/**
 * Penyimpanan data sederhana berbasis file JSON (storage/data/*.json).
 * Setiap tabel = satu file. Penulisan memakai kunci file agar aman bila dua
 * admin menyimpan bersamaan, dan cadangan harian disimpan di storage/backup.
 */

$GLOBALS['__db_cache'] = [];

function db_file(string $table): string
{
    return DATA . '/' . preg_replace('/[^a-z_]/', '', $table) . '.json';
}

function db_all(string $table): array
{
    if (isset($GLOBALS['__db_cache'][$table])) {
        return $GLOBALS['__db_cache'][$table];
    }
    $f = db_file($table);
    $rows = [];
    if (is_file($f)) {
        $j = json_decode((string)file_get_contents($f), true);
        if (is_array($j)) {
            $rows = $j;
        }
    }
    $GLOBALS['__db_cache'][$table] = $rows;
    return $rows;
}

function db_exists(string $table): bool
{
    return is_file(db_file($table));
}

function db_write(string $table, array $rows): void
{
    $f = db_file($table);
    if (is_file($f)) {
        $bk = STORAGE . '/backup/' . basename($f, '.json') . '-' . date('Ymd') . '.json';
        if (!is_file($bk)) {
            @copy($f, $bk);
            db_prune_backups(basename($f, '.json'));
        }
    }
    $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, $json);
    @chmod($tmp, 0640);
    rename($tmp, $f);
    $GLOBALS['__db_cache'][$table] = $rows;
}

function db_prune_backups(string $name): void
{
    $files = glob(STORAGE . '/backup/' . $name . '-*.json') ?: [];
    sort($files);
    while (count($files) > 30) {
        @unlink(array_shift($files));
    }
}

/** Baca–ubah–tulis dengan kunci file. $fn menerima array baris dan mengembalikan array baris baru. */
function db_update(string $table, callable $fn)
{
    $lock = fopen(DATA . '/' . $table . '.lock', 'c');
    flock($lock, LOCK_EX);
    unset($GLOBALS['__db_cache'][$table]);
    $rows = db_all($table);
    $result = null;
    $new = $fn($rows, $result);
    if (is_array($new)) {
        db_write($table, $new);
    }
    flock($lock, LOCK_UN);
    fclose($lock);
    return $result;
}

function find_by(string $table, string $field, $value): ?array
{
    foreach (db_all($table) as $row) {
        if (isset($row[$field]) && (string)$row[$field] === (string)$value) {
            return $row;
        }
    }
    return null;
}

/** Simpan satu baris (tambah baru bila id belum ada). */
function db_upsert(string $table, array $row): array
{
    db_update($table, function ($rows) use ($row) {
        $found = false;
        foreach ($rows as $i => $r) {
            if (($r['id'] ?? '') === $row['id']) {
                $rows[$i] = $row;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $rows[] = $row;
        }
        return $rows;
    });
    return $row;
}

function db_delete(string $table, string $id): void
{
    db_update($table, function ($rows) use ($id) {
        return array_values(array_filter($rows, function ($r) use ($id) {
            return ($r['id'] ?? '') !== $id;
        }));
    });
}

// ---------------------------------------------------------------------------
// Pengaturan website (settings.json berisi satu objek, bukan daftar)
// ---------------------------------------------------------------------------

function settings(): array
{
    static $merged = null;
    if ($merged !== null && empty($GLOBALS['__settings_dirty'])) {
        return $merged;
    }
    $saved = [];
    $f = DATA . '/settings.json';
    if (is_file($f)) {
        $j = json_decode((string)file_get_contents($f), true);
        if (is_array($j)) {
            $saved = $j;
        }
    }
    $merged = settings_merge(default_settings(), $saved);
    $GLOBALS['__settings_dirty'] = false;
    return $merged;
}

function settings_merge(array $def, array $saved): array
{
    foreach ($saved as $k => $v) {
        if (is_array($v) && isset($def[$k]) && is_array($def[$k]) && !array_is_list_compat($def[$k])) {
            $def[$k] = settings_merge($def[$k], $v);
        } else {
            $def[$k] = $v;
        }
    }
    return $def;
}

function array_is_list_compat(array $a): bool
{
    return $a === [] || array_keys($a) === range(0, count($a) - 1);
}

/** Ubah sebagian pengaturan, mis. save_settings(['footer' => [...]]). */
function save_settings(array $patch): void
{
    $f = DATA . '/settings.json';
    $lock = fopen(DATA . '/settings.lock', 'c');
    flock($lock, LOCK_EX);
    $saved = [];
    if (is_file($f)) {
        $j = json_decode((string)file_get_contents($f), true);
        if (is_array($j)) {
            $saved = $j;
        }
    }
    foreach ($patch as $section => $values) {
        if (is_array($values) && isset($saved[$section]) && is_array($saved[$section])) {
            $saved[$section] = array_merge($saved[$section], $values);
        } else {
            $saved[$section] = $values;
        }
    }
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, json_encode($saved, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    @chmod($tmp, 0640);
    rename($tmp, $f);
    flock($lock, LOCK_UN);
    fclose($lock);
    $GLOBALS['__settings_dirty'] = true;
}

// ---------------------------------------------------------------------------
// Kueri yang sering dipakai
// ---------------------------------------------------------------------------

function sort_newest(array $rows, string $field = 'created_at'): array
{
    usort($rows, function ($a, $b) use ($field) {
        return strcmp($b[$field] ?? '', $a[$field] ?? '');
    });
    return $rows;
}

function shop_books(): array
{
    return sort_newest(array_values(array_filter(db_all('books'), function ($b) {
        return !empty($b['show_shop']);
    })));
}

function newest_books(): array
{
    return array_slice(array_values(array_filter(shop_books(), function ($b) {
        return !empty($b['show_new']);
    })), 0, 6);
}

function published_posts(): array
{
    $rows = array_values(array_filter(db_all('posts'), function ($p) {
        return ($p['status'] ?? '') === 'terbit';
    }));
    usort($rows, function ($a, $b) {
        return strcmp(($b['date'] ?? '') . ($b['created_at'] ?? ''), ($a['date'] ?? '') . ($a['created_at'] ?? ''));
    });
    return $rows;
}

function published_pages(): array
{
    return array_values(array_filter(db_all('pages'), function ($p) {
        return ($p['status'] ?? '') === 'terbit';
    }));
}

function menu_pages(): array
{
    return array_values(array_filter(published_pages(), function ($p) {
        return !empty($p['menu']);
    }));
}

/** Tujuan tautan footer → [href, aktif?] */
function link_target(array $l): ?string
{
    $to = $l['to'] ?? 'beranda';
    $routes = ['beranda' => '', 'toko' => 'toko-buku', 'kirim' => 'kirim-naskah', 'lacak' => 'lacak-resi',
        'blog' => 'blog', 'keranjang' => 'keranjang', 'paket' => '#paket'];
    if (isset($routes[$to])) {
        return $to === 'paket' ? url('') . '#paket' : url($routes[$to]);
    }
    if (strpos($to, 'page:') === 0) {
        $p = find_by('pages', 'id', substr($to, 5));
        if (!$p || ($p['status'] ?? '') !== 'terbit') {
            return null;
        }
        return page_url($p);
    }
    if ($to === 'lain') {
        $u = trim($l['url'] ?? '');
        return preg_match('~^(https?://|mailto:|tel:)~i', $u) ? $u : null;
    }
    return null;
}

function link_target_options(): array
{
    $opts = ['beranda' => 'Beranda', 'paket' => 'Paket terbit (beranda)', 'kirim' => 'Kirim Naskah',
        'lacak' => 'Lacak Resi', 'toko' => 'Toko Buku', 'blog' => 'Blog & berita', 'keranjang' => 'Keranjang'];
    foreach (db_all('pages') as $p) {
        $opts['page:' . $p['id']] = 'Halaman: ' . ($p['title'] ?: '(tanpa judul)')
            . (($p['status'] ?? '') === 'terbit' ? '' : ' (draf)');
    }
    $opts['lain'] = 'Link lain (isi sendiri)';
    return $opts;
}
