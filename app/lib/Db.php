<?php
/**
 * Database di Google Sheet. Setiap tab = tabel, baris pertama = nama kolom.
 *
 * Membaca memakai salinan (cache) di hosting supaya website cepat dan tidak melewati
 * batas permintaan Google. Setiap kali admin menyimpan, salinan tabel itu diperbarui.
 */
final class Db
{
    public const YA = 'YA';
    public const TIDAK = 'TIDAK';
    private const SHEETS = 'https://sheets.googleapis.com/v4/spreadsheets';

    public static function schema(): array
    {
        static $schema = null;
        return $schema ??= require APP_PATH . '/schema.php';
    }

    public static function id(): string
    {
        $id = Store::get('db_spreadsheet_id');
        if (!$id) {
            throw new RuntimeException('Database belum dibuat. Buka Admin → Setup.');
        }
        return $id;
    }

    public static function isReady(): bool
    {
        return (bool) Store::get('db_spreadsheet_id') && Google::isConnected();
    }

    // ------------------------------------------------------------------ membaca

    /** Semua baris sebuah tabel, sebagai daftar array [kolom => nilai]. */
    public static function all(string $table, bool $fresh = false): array
    {
        $key = 'db_' . $table;
        if (!$fresh) {
            $cached = Cache::get($key, CACHE_TTL);
            if ($cached !== null) {
                return $cached;
            }
        }
        $res = Google::api('GET', self::SHEETS . '/' . self::id() . '/values/' . rawurlencode(self::q($table) . '!A1:ZZ'));
        $values = $res['values'] ?? [];
        $header = array_shift($values) ?? [];
        $rows = [];
        foreach ($values as $i => $v) {
            if (!array_filter($v, fn($x) => $x !== '' && $x !== null)) {
                continue;
            }
            $row = ['_row' => $i + 2];
            foreach ($header as $c => $name) {
                $row[$name] = isset($v[$c]) ? (string) $v[$c] : '';
            }
            $rows[] = $row;
        }
        Cache::put($key, $rows);
        return $rows;
    }

    public static function where(string $table, string $col, string $val): array
    {
        return array_values(array_filter(self::all($table), fn($r) => ($r[$col] ?? '') === $val));
    }

    public static function first(string $table, string $col, string $val): ?array
    {
        foreach (self::all($table) as $r) {
            if (($r[$col] ?? '') === $val) {
                return $r;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ menulis

    public static function insert(string $table, array $data): void
    {
        self::insertMany($table, [$data]);
    }

    /** Menambah beberapa baris sekaligus dalam satu permintaan ke Google. */
    public static function insertMany(string $table, array $rows): void
    {
        if (!$rows) {
            return;
        }
        self::locked(function () use ($table, $rows) {
            $header = self::header($table);
            $values = [];
            foreach ($rows as $data) {
                $row = [];
                foreach ($header as $col) {
                    $row[] = self::cell($data[$col] ?? '');
                }
                $values[] = $row;
            }
            Google::api(
                'POST',
                self::SHEETS . '/' . self::id() . '/values/' . rawurlencode(self::q($table) . '!A1') . ':append',
                ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS'],
                ['values' => $values]
            );
            Cache::forget('db_' . $table);
        });
    }

    /** Mengubah baris pertama yang kolom $col-nya bernilai $val. */
    public static function update(string $table, string $col, string $val, array $changes): bool
    {
        return self::locked(function () use ($table, $col, $val, $changes) {
            $header = self::header($table);
            foreach (self::all($table, true) as $r) {
                if (($r[$col] ?? '') !== $val) {
                    continue;
                }
                $row = [];
                foreach ($header as $name) {
                    $row[] = self::cell(array_key_exists($name, $changes) ? $changes[$name] : ($r[$name] ?? ''));
                }
                $range = self::q($table) . '!A' . $r['_row'] . ':' . self::col(count($header)) . $r['_row'];
                Google::api('PUT', self::SHEETS . '/' . self::id() . '/values/' . rawurlencode($range), ['valueInputOption' => 'RAW'], ['values' => [$row]]);
                Cache::forget('db_' . $table);
                return true;
            }
            return false;
        });
    }

    /** Menghapus baris pertama yang kolom $col-nya bernilai $val. */
    public static function delete(string $table, string $col, string $val): bool
    {
        return self::locked(function () use ($table, $col, $val) {
            foreach (self::all($table, true) as $r) {
                if (($r[$col] ?? '') !== $val) {
                    continue;
                }
                $sheetId = (Store::get('db_sheet_ids') ?? [])[$table] ?? null;
                if ($sheetId === null) {
                    throw new RuntimeException('ID tab ' . $table . ' tidak ditemukan. Jalankan "Periksa database" di Admin → Setup.');
                }
                Google::api('POST', self::SHEETS . '/' . self::id() . ':batchUpdate', [], ['requests' => [[
                    'deleteDimension' => ['range' => [
                        'sheetId' => $sheetId, 'dimension' => 'ROWS',
                        'startIndex' => $r['_row'] - 1, 'endIndex' => $r['_row'],
                    ]],
                ]]]);
                Cache::forget('db_' . $table);
                return true;
            }
            return false;
        });
    }

    /**
     * Menyimpan banyak pasangan kunci => nilai (misalnya tab Pengaturan) dalam 2–3 permintaan saja.
     * Kunci yang sudah ada diperbarui, kunci baru ditambahkan di bawah.
     */
    public static function setValues(string $table, string $keyCol, string $valCol, array $values): void
    {
        self::locked(function () use ($table, $keyCol, $valCol, $values) {
            $header = self::header($table);
            $vIdx = array_search($valCol, $header, true);
            $data = [];
            foreach (self::all($table, true) as $r) {
                $k = $r[$keyCol] ?? '';
                if (array_key_exists($k, $values)) {
                    $data[] = ['range' => self::q($table) . '!' . self::col($vIdx + 1) . $r['_row'], 'values' => [[self::cell($values[$k])]]];
                    unset($values[$k]);
                }
            }
            if ($data) {
                Google::api('POST', self::SHEETS . '/' . self::id() . '/values:batchUpdate', [], ['valueInputOption' => 'RAW', 'data' => $data]);
            }
            if ($values) {
                $rows = [];
                foreach ($values as $k => $v) {
                    $row = array_fill(0, count($header), '');
                    $row[array_search($keyCol, $header, true)] = $k;
                    $row[$vIdx] = self::cell($v);
                    $rows[] = $row;
                }
                Google::api('POST', self::SHEETS . '/' . self::id() . '/values/' . rawurlencode(self::q($table) . '!A1') . ':append', ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS'], ['values' => $rows]);
            }
            Cache::forget('db_' . $table);
        });
    }

    // ------------------------------------------------------------------ membuat & memeriksa database

    /** Membuat Google Sheet baru di folder Drive, lengkap dengan semua tab dan nama kolom. */
    public static function createSpreadsheet(string $title, string $folderId): string
    {
        $sheets = [];
        foreach (array_keys(self::schema()) as $tab) {
            $sheets[] = ['properties' => ['title' => $tab, 'gridProperties' => ['frozenRowCount' => 1]]];
        }
        $res = Google::api('POST', self::SHEETS, [], [
            'properties' => ['title' => $title, 'timeZone' => 'Asia/Jakarta'],
            'sheets' => $sheets,
        ]);
        $id = $res['spreadsheetId'];
        Drive::moveTo($id, $folderId);
        Store::set(['db_spreadsheet_id' => $id]);
        self::ensureSchema();
        return $id;
    }

    /**
     * Memastikan semua tab dan kolom di schema.php ada di Sheet.
     * Tab yang hilang dibuat, kolom yang kurang ditambahkan di ujung kanan. Data lama tidak diubah.
     * @return string[] daftar perubahan
     */
    public static function ensureSchema(): array
    {
        $changes = [];
        $id = self::id();
        $meta = Google::api('GET', self::SHEETS . '/' . $id, ['fields' => 'sheets.properties(sheetId,title)']);
        $existing = [];
        foreach ($meta['sheets'] ?? [] as $s) {
            $existing[$s['properties']['title']] = $s['properties']['sheetId'];
        }
        $add = [];
        foreach (array_keys(self::schema()) as $tab) {
            if (!isset($existing[$tab])) {
                $add[] = ['addSheet' => ['properties' => ['title' => $tab, 'gridProperties' => ['frozenRowCount' => 1]]]];
                $changes[] = 'Tab ' . $tab . ' dibuat';
            }
        }
        if ($add) {
            $res = Google::api('POST', self::SHEETS . '/' . $id . ':batchUpdate', [], ['requests' => $add]);
            foreach ($res['replies'] ?? [] as $r) {
                $p = $r['addSheet']['properties'];
                $existing[$p['title']] = $p['sheetId'];
            }
        }

        $ranges = array_map(fn($t) => self::q($t) . '!1:1', array_keys(self::schema()));
        $got = Google::api('GET', self::SHEETS . '/' . $id . '/values:batchGet', ['ranges' => $ranges]);
        $data = [];
        $headers = [];
        $format = [];
        foreach (array_keys(self::schema()) as $i => $tab) {
            $current = $got['valueRanges'][$i]['values'][0] ?? [];
            $want = self::schema()[$tab];
            $missing = array_values(array_diff($want, $current));
            $final = array_merge($current, $missing);
            if ($missing) {
                $data[] = ['range' => self::q($tab) . '!A1', 'values' => [$final]];
                $changes[] = $current ? ('Kolom ditambahkan di ' . $tab . ': ' . implode(', ', $missing)) : ('Nama kolom ditulis di ' . $tab);
            }
            $headers[$tab] = $final;
            $format[] = ['repeatCell' => [
                'range' => ['sheetId' => $existing[$tab], 'startRowIndex' => 1],
                'cell' => ['userEnteredFormat' => new stdClass()],
                'fields' => 'userEnteredFormat',
            ]];
            $format[] = ['repeatCell' => [
                'range' => ['sheetId' => $existing[$tab], 'startRowIndex' => 0, 'endRowIndex' => 1],
                'cell' => ['userEnteredFormat' => ['textFormat' => ['bold' => true], 'backgroundColor' => ['red' => 0.89, 'green' => 0.95, 'blue' => 0.98]]],
                'fields' => 'userEnteredFormat(textFormat,backgroundColor)',
            ]];
        }
        if ($data) {
            Google::api('POST', self::SHEETS . '/' . $id . '/values:batchUpdate', [], ['valueInputOption' => 'RAW', 'data' => $data]);
        }
        Google::api('POST', self::SHEETS . '/' . $id . ':batchUpdate', [], ['requests' => $format]);
        Store::set(['db_sheet_ids' => $existing, 'db_headers' => $headers]);
        Cache::forget('db_');
        return $changes;
    }

    // ------------------------------------------------------------------ bantuan

    public static function header(string $table): array
    {
        $headers = Store::get('db_headers') ?? [];
        // Kolom baru di schema.php (setelah pembaruan website) otomatis ditambahkan ke Sheet.
        if (!isset($headers[$table]) || array_diff(self::schema()[$table] ?? [], $headers[$table])) {
            self::ensureSchema();
            $headers = Store::get('db_headers') ?? [];
        }
        return $headers[$table] ?? self::schema()[$table];
    }

    public static function newId(string $prefix): string
    {
        return $prefix . '-' . strtoupper(base_convert((string) time(), 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function bool($v): string
    {
        return $v ? self::YA : self::TIDAK;
    }

    public static function isYes(?string $v): bool
    {
        return strtoupper(trim((string) $v)) === self::YA;
    }

    private static function cell($v): string
    {
        if (is_bool($v)) {
            return self::bool($v);
        }
        if (is_array($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return (string) $v;
    }

    private static function q(string $tab): string
    {
        return "'" . str_replace("'", "''", $tab) . "'";
    }

    private static function col(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - 1, 26);
        }
        return $s;
    }

    /** Mencegah dua penyimpanan berjalan bersamaan dan saling menimpa baris. */
    private static function locked(callable $fn)
    {
        $fp = fopen(STORAGE_PATH . '/db.lock', 'c');
        flock($fp, LOCK_EX);
        try {
            return $fn();
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}
