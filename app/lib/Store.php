<?php
/**
 * Penyimpanan pengaturan sistem (file JSON di app/storage, di luar public_html).
 * Berisi: akun admin, Client ID/Secret Google, token Google, ID folder & Sheet di Drive.
 */
final class Store
{
    private static ?array $data = null;

    private static function file(): string
    {
        return STORAGE_PATH . '/settings.json';
    }

    private static function load(): array
    {
        if (self::$data === null) {
            $f = self::file();
            self::$data = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$data;
    }

    public static function get(string $key, $default = null)
    {
        $d = self::load();
        return array_key_exists($key, $d) ? $d[$key] : $default;
    }

    public static function set(array $values): void
    {
        $f = self::file();
        $fp = fopen($f, 'c+');
        if (!$fp) {
            throw new RuntimeException('Folder app/storage tidak bisa ditulisi. Ubah izinnya menjadi 755.');
        }
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $d = $raw ? (json_decode($raw, true) ?: []) : [];
        foreach ($values as $k => $v) {
            if ($v === null) {
                unset($d[$k]);
            } else {
                $d[$k] = $v;
            }
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        @chmod($f, 0600);
        self::$data = $d;
    }
}
