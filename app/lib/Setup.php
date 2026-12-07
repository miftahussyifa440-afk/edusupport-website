<?php
/**
 * Langkah-langkah menyiapkan website pertama kali: akun admin, Google, dan database di Drive.
 */
final class Setup
{
    public const FOLDERS = [
        'drive_kover' => 'Kover Buku',
        'drive_naskah' => 'Naskah Masuk',
        'drive_blog' => 'Gambar Blog',
        'drive_halaman' => 'Gambar Halaman',
    ];

    /** Status tiap langkah, untuk ditampilkan di halaman Setup. */
    public static function steps(): array
    {
        return [
            'akun' => Auth::hasAdmin(),
            'google_client' => Google::hasClient(),
            'google_connect' => Google::isConnected(),
            'database' => (bool) Store::get('db_spreadsheet_id'),
            'uji' => (bool) Store::get('setup_tested_at'),
        ];
    }

    public static function isComplete(): bool
    {
        return !in_array(false, self::steps(), true);
    }

    public static function createAdmin(string $user, string $pass): void
    {
        Store::set([
            'admin_user' => $user,
            'admin_hash' => password_hash($pass, PASSWORD_DEFAULT),
        ]);
    }

    /**
     * Membuat folder "Website EduSupport" beserta isinya dan Google Sheet database.
     * Aman dijalankan ulang: yang sudah ada tidak dibuat dua kali.
     */
    public static function createDatabase(): array
    {
        $done = [];
        $root = Store::get('drive_root');
        if (!$root || !Drive::exists($root)) {
            $root = Drive::createFolder('Website EduSupport');
            Store::set(['drive_root' => $root]);
            $done[] = 'Folder "Website EduSupport" dibuat di Google Drive';
        }
        foreach (self::FOLDERS as $key => $name) {
            $id = Store::get($key);
            if (!$id || !Drive::exists($id)) {
                Store::set([$key => Drive::createFolder($name, $root)]);
                $done[] = 'Folder "' . $name . '" dibuat';
            }
        }
        $sheet = Store::get('db_spreadsheet_id');
        if (!$sheet || !Drive::exists($sheet)) {
            Store::set(['db_spreadsheet_id' => null, 'db_headers' => null, 'db_sheet_ids' => null]);
            Db::createSpreadsheet('Database Website EduSupport', $root);
            $done[] = 'Google Sheet "Database Website EduSupport" dibuat dengan ' . count(Db::schema()) . ' tab';
            self::fillDefaults();
            $done[] = 'Data awal diisi: kategori buku dan isi footer';
        } else {
            $done = array_merge($done, Db::ensureSchema());
        }
        return $done ?: ['Semua folder dan database sudah lengkap. Tidak ada yang perlu dibuat.'];
    }

    private static function fillDefaults(): void
    {
        $kategori = ['Pendidikan', 'PAUD dan TK', 'Agama', 'Hukum', 'Ekonomi', 'Kesehatan', 'Sains dan Teknologi', 'Buku Anak'];
        Db::insertMany('Kategori', array_map(fn($nama, $i) => ['nama' => $nama, 'urutan' => $i + 1], $kategori, array_keys($kategori)));
        $footer = [
            ['judul' => 'Layanan', 'tautan' => [
                ['teks' => 'Menerbitkan Buku', 'tujuan' => '/layanan'],
                ['teks' => 'Skripsi/Tesis jadi Buku', 'tujuan' => '/layanan'],
                ['teks' => 'Editing dan Layout', 'tujuan' => '/layanan'],
                ['teks' => 'Pengurusan HKI', 'tujuan' => '/layanan'],
            ]],
            ['judul' => 'Toko Buku', 'tautan' => [
                ['teks' => 'Buku Terbaru', 'tujuan' => '/toko-buku'],
                ['teks' => 'Promo', 'tujuan' => '/promo'],
                ['teks' => 'E-book Gratis', 'tujuan' => '/ebook-gratis'],
                ['teks' => 'Daftar Reseller', 'tujuan' => '/reseller'],
            ]],
            ['judul' => 'Bantuan', 'tautan' => [
                ['teks' => 'Lacak Resi Naskah', 'tujuan' => '/lacak-resi'],
                ['teks' => 'Pertanyaan Umum', 'tujuan' => '/pertanyaan-umum'],
                ['teks' => 'Syarat dan Ketentuan', 'tujuan' => '/syarat-ketentuan'],
                ['teks' => 'Kebijakan Privasi', 'tujuan' => '/kebijakan-privasi'],
            ]],
        ];
        $pengaturan = [
            ['alamat', '[Alamat kantor CV EduSupport]', 'Alamat di footer'],
            ['whatsapp', '', 'Nomor WhatsApp admin, format 628xxxxxxxxxx'],
            ['email', '', 'Email di footer'],
            ['hak_cipta', '© ' . date('Y') . ' CV EduSupport', 'Teks hak cipta di footer'],
            ['sosial', json_encode(['Instagram' => '', 'Facebook' => '', 'YouTube' => '', 'LinkedIn' => '', 'TikTok' => '']), 'Link media sosial'],
            ['footer_kolom', json_encode($footer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Kolom tautan footer (diatur dari Admin → Pengaturan)'],
            ['info_promo', 'Konsultasi naskah gratis', 'Teks di garis atas website'],
        ];
        Db::insertMany('Pengaturan', array_map(fn($p) => ['kunci' => $p[0], 'nilai' => $p[1], 'keterangan' => $p[2]], $pengaturan));
    }

    /**
     * Uji coba: menulis & membaca baris di Sheet, lalu mengunggah file kecil ke Drive dan membuangnya.
     * @return string[] hasil tiap pengujian
     */
    public static function test(string $admin): array
    {
        $out = [];
        $t = microtime(true);
        $marker = 'Uji koneksi ' . bin2hex(random_bytes(3));
        Db::insert('Log', ['waktu' => Db::now(), 'admin' => $admin, 'aksi' => 'uji', 'detail' => $marker]);
        $found = array_values(array_filter(Db::all('Log', true), fn($r) => ($r['detail'] ?? '') === $marker))[0] ?? null;
        if (!$found) {
            throw new RuntimeException('Baris uji tertulis tetapi tidak terbaca kembali dari Google Sheet.');
        }
        $out[] = 'Menulis dan membaca Google Sheet berhasil (' . round((microtime(true) - $t) * 1000) . ' ms)';

        $t = microtime(true);
        $tmp = STORAGE_PATH . '/uploads/uji-' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents($tmp, 'File uji dari website EduSupport, ' . Db::now());
        $id = Drive::upload($tmp, 'uji-koneksi.txt', 'text/plain', (string) Store::get('drive_root'));
        @unlink($tmp);
        Drive::trash($id);
        $out[] = 'Mengunggah file ke Google Drive berhasil (' . round((microtime(true) - $t) * 1000) . ' ms), file uji sudah dibuang';

        Store::set(['setup_tested_at' => Db::now()]);
        return $out;
    }
}
