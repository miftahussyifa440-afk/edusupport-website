<?php
/**
 * Data yang dipakai halaman website: pengaturan, kategori, buku, halaman info, artikel.
 * Semua membaca dari Google Sheet lewat Db (dengan salinan/cache di hosting).
 */
final class Site
{
    public const MAX_TERBARU = 6;
    public const UKURAN = [
        'A5' => ['label' => 'A5 · 14,8 × 21 cm', 'w' => 14.8, 'h' => 21],
        'B5' => ['label' => 'B5 · 17,6 × 25 cm', 'w' => 17.6, 'h' => 25],
        'Unesco' => ['label' => 'Unesco · 15,5 × 23 cm', 'w' => 15.5, 'h' => 23],
    ];

    /** Pengaturan (tab Pengaturan) sebagai array kunci => nilai. */
    public static function settings(): array
    {
        static $s = null;
        if ($s !== null) {
            return $s;
        }
        $s = [];
        try {
            foreach (Db::all('Pengaturan') as $r) {
                $s[$r['kunci']] = $r['nilai'];
            }
        } catch (Throwable $e) {
            Log::write('error', 'Pengaturan: ' . $e->getMessage());
        }
        return $s;
    }

    public static function setting(string $key, string $default = ''): string
    {
        $v = self::settings()[$key] ?? '';
        return $v !== '' ? $v : $default;
    }

    public static function json(string $key): array
    {
        $d = json_decode(self::setting($key, '[]'), true);
        return is_array($d) ? $d : [];
    }

    public static function categories(): array
    {
        $rows = Db::all('Kategori');
        usort($rows, fn($a, $b) => (int) $a['urutan'] <=> (int) $b['urutan']);
        return array_values(array_filter(array_map(fn($r) => trim($r['nama']), $rows)));
    }

    /** Buku yang tampil di toko, terbaru di depan. */
    public static function books(bool $onlyShop = true): array
    {
        $rows = Db::all('Buku');
        if ($onlyShop) {
            $rows = array_filter($rows, fn($b) => Db::isYes($b['tampil_toko']));
        }
        usort($rows, fn($a, $b) => strcmp($b['dibuat'], $a['dibuat']));
        return array_values($rows);
    }

    public static function newest(): array
    {
        $rows = array_filter(self::books(), fn($b) => Db::isYes($b['tampil_terbaru']));
        return array_slice(array_values($rows), 0, self::MAX_TERBARU);
    }

    public static function book(string $slug): ?array
    {
        foreach (self::books() as $b) {
            if ($b['slug'] === $slug) {
                return $b;
            }
        }
        return null;
    }

    public static function page(string $slug): ?array
    {
        foreach (Db::all('Halaman') as $p) {
            if ($p['slug'] === $slug && $p['status'] === 'Terbit') {
                return $p;
            }
        }
        return null;
    }

    public static function menuPages(): array
    {
        $rows = array_filter(Db::all('Halaman'), fn($p) => $p['status'] === 'Terbit' && Db::isYes($p['menu_atas']));
        usort($rows, fn($a, $b) => (int) $a['urutan'] <=> (int) $b['urutan']);
        return array_values($rows);
    }

    public static function homeArticles(): array
    {
        $rows = array_filter(Db::all('Artikel'), fn($a) => $a['status'] === 'Terbit' && Db::isYes($a['tampil_beranda']));
        usort($rows, fn($a, $b) => strcmp($b['tanggal_terbit'], $a['tanggal_terbit']));
        return array_slice(array_values($rows), 0, 3);
    }

    /** Semua slug yang sudah dipakai buku dan halaman, supaya link tidak bentrok. */
    public static function takenSlugs(): array
    {
        return array_merge(
            array_column(Db::all('Buku'), 'slug'),
            array_column(Db::all('Halaman'), 'slug')
        );
    }

    public static function rupiah($n): string
    {
        $n = preg_replace('/\D/', '', (string) $n);
        return $n === '' ? 'Hubungi kami' : 'Rp' . number_format((int) $n, 0, ',', '.');
    }

    public static function coverUrl(array $book): ?string
    {
        $f = $book['kover_lokal'] ?? '';
        if ($f !== '' && is_file(PUBLIC_PATH . '/' . $f)) {
            return url($f) . '?v=' . substr(md5($book['diubah'] ?? ''), 0, 6);
        }
        // Salinan di hosting hilang (misalnya pindah hosting): ambil ulang dari Drive sekali.
        if (!empty($book['kover_drive_id']) && $f !== '') {
            try {
                @mkdir(dirname(PUBLIC_PATH . '/' . $f), 0755, true);
                Drive::download($book['kover_drive_id'], PUBLIC_PATH . '/' . $f);
                return url($f);
            } catch (Throwable $e) {
                Log::write('error', 'Kover ' . $book['slug'] . ': ' . $e->getMessage());
            }
        }
        return null;
    }

    /** Warna cadangan untuk kover yang belum diunggah, dipilih tetap berdasarkan judul. */
    public static function placeholderColor(string $title): array
    {
        $palette = [['#E3F2FB', '#0F4C75'], ['#FDE7D6', '#9A3412'], ['#0F4C75', '#FFFFFF'], ['#E4EFE6', '#166534'], ['#CF4A08', '#FFFFFF'], ['#FEF3C7', '#92400E']];
        return $palette[crc32($title) % count($palette)];
    }

    /** Teks isian admin → HTML aman: paragraf, baris "## " jadi subjudul, baris "- " jadi daftar. */
    public static function prose(string $text): string
    {
        $out = '';
        $list = false;
        foreach (preg_split('/\R/', trim($text)) as $line) {
            $t = trim($line);
            if (str_starts_with($t, '- ')) {
                if (!$list) {
                    $out .= '<ul>';
                    $list = true;
                }
                $out .= '<li>' . e(substr($t, 2)) . '</li>';
                continue;
            }
            if ($list) {
                $out .= '</ul>';
                $list = false;
            }
            if ($t === '') {
                continue;
            }
            $out .= str_starts_with($t, '## ') ? '<h2>' . e(substr($t, 3)) . '</h2>' : '<p>' . e($t) . '</p>';
        }
        return $out . ($list ? '</ul>' : '');
    }

    /** Paket terbit yang tampil di beranda dan pilihan di form Kirim Naskah (diatur di Admin → Pengaturan → Paket terbit). */
    public static function packages(): array
    {
        $saved = self::json('paket');
        if ($saved) {
            return $saved;
        }
        return [
            ['nama' => 'Paket Dasar', 'keterangan' => 'Naskah sudah siap terbit', 'harga' => self::setting('harga_paket_dasar'), 'satuan' => '',
             'fasilitas' => ['ISBN dan barcode', 'Desain kover dan layout isi', 'Sertifikat penulis', 'Buku cetak sesuai paket'], 'unggulan' => false, 'pita' => '', 'tombol' => 'Pilih paket'],
            ['nama' => 'Paket Standar', 'keterangan' => 'Naskah perlu dirapikan', 'harga' => self::setting('harga_paket_standar'), 'satuan' => '',
             'fasilitas' => ['Semua isi Paket Dasar', 'Penyuntingan bahasa', 'E-book', 'Buku cetak sesuai paket'], 'unggulan' => true, 'pita' => 'Paling banyak dipilih', 'tombol' => 'Pilih paket'],
            ['nama' => 'Paket Lengkap', 'keterangan' => 'Dari naskah mentah sampai dijual', 'harga' => self::setting('harga_paket_lengkap'), 'satuan' => '',
             'fasilitas' => ['Semua isi Paket Standar', 'Cek plagiasi dan pengurusan HKI', 'Dijual di toko online penerbit', 'Buku cetak sesuai paket'], 'unggulan' => false, 'pita' => '', 'tombol' => 'Pilih paket'],
        ];
    }

    /** Harga paket: angka saja → "Rp2.500.000"; teks bebas (mis. "Mulai Rp1,5 juta") tampil apa adanya; kosong → "Hubungi kami". */
    public static function priceLabel(string $v): string
    {
        $v = trim($v);
        if ($v === '') {
            return 'Hubungi kami';
        }
        return preg_match('/^[\d.\s]+$/', $v) ? self::rupiah($v) : $v;
    }

    /** Tiga angka di bawah hero beranda (Admin → Pengaturan → Umum). */
    public static function stats(): array
    {
        $saved = self::json('statistik');
        if ($saved) {
            return $saved;
        }
        return [
            ['angka' => '250+', 'teks' => 'buku telah terbit'],
            ['angka' => '250+', 'teks' => 'ISBN diterbitkan'],
            ['angka' => (string) max(1, count(self::categories())), 'teks' => 'kategori buku'],
        ];
    }

    public static function saveSettings(array $values): void
    {
        Db::setValues('Pengaturan', 'kunci', 'nilai', $values);
    }

    /** Tujuan link yang bisa dipilih di editor footer: halaman sistem + halaman info yang terbit. */
    public static function linkTargets(): array
    {
        $t = [
            '/' => 'Beranda', '/toko-buku' => 'Toko Buku', '/kirim-naskah' => 'Kirim Naskah',
            '/lacak-resi' => 'Lacak Resi', '/blog' => 'Blog', '/#paket' => 'Paket Terbit (beranda)',
        ];
        foreach (Db::all('Halaman') as $p) {
            $t['/' . $p['slug']] = $p['judul'] . ($p['status'] === 'Terbit' ? '' : ' (draf)');
        }
        return $t;
    }

    public static function articles(bool $onlyPublished = true): array
    {
        $rows = Db::all('Artikel');
        if ($onlyPublished) {
            $rows = array_filter($rows, fn($a) => $a['status'] === 'Terbit');
        }
        usort($rows, fn($a, $b) => strcmp($b['tanggal_terbit'] . $b['dibuat'], $a['tanggal_terbit'] . $a['dibuat']));
        return array_values($rows);
    }

    public static function article(string $slug): ?array
    {
        foreach (self::articles() as $a) {
            if ($a['slug'] === $slug) {
                return $a;
            }
        }
        return null;
    }

    public static function tanggal(string $ymd): string
    {
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime($ymd);
        return $t ? date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t) : '';
    }

    public static function waLink(string $text = '', string $key = 'whatsapp'): ?string
    {
        $wa = preg_replace('/\D/', '', self::setting($key, $key !== 'whatsapp' ? self::setting('whatsapp') : ''));
        if ($wa === '') {
            return null;
        }
        if (str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }
        return 'https://wa.me/' . $wa . ($text !== '' ? '?text=' . rawurlencode($text) : '');
    }
}

/**
 * Menyimpan kover buku: salinan di hosting (untuk ditampilkan) + arsip di folder Drive "Kover Buku".
 */
final class Cover
{
    public const DIR = 'media/kover';

    /**
     * @param string $dataUrl gambar hasil potong dari browser (data:image/jpeg;base64,...)
     * @return array{kover_lokal:string, kover_drive_id:string}
     */
    public static function save(string $dataUrl, string $slug, ?array $old = null): array
    {
        if (!preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            throw new RuntimeException('Format gambar kover tidak dikenali. Pilih ulang gambarnya.');
        }
        $bin = base64_decode($m[1], true);
        if ($bin === false || strlen($bin) > 8 * 1024 * 1024) {
            throw new RuntimeException('Gambar kover terlalu besar.');
        }
        $info = @getimagesizefromstring($bin);
        if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 300) {
            throw new RuntimeException('Gambar kover tidak valid.');
        }
        $dir = PUBLIC_PATH . '/' . self::DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            throw new RuntimeException('Folder ' . self::DIR . ' tidak bisa dibuat di hosting.');
        }
        $name = $slug . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.jpg';
        $local = self::DIR . '/' . $name;
        file_put_contents(PUBLIC_PATH . '/' . $local, $bin, LOCK_EX);

        $driveId = Drive::upload(PUBLIC_PATH . '/' . $local, $slug . '.jpg', 'image/jpeg', (string) Store::get('drive_kover'));

        if ($old) {
            self::remove($old);
        }
        return ['kover_lokal' => $local, 'kover_drive_id' => $driveId];
    }

    /** Membuang kover lama: file di hosting dihapus, file di Drive dipindah ke sampah. */
    public static function remove(array $book): void
    {
        $f = $book['kover_lokal'] ?? '';
        if ($f !== '' && str_starts_with($f, self::DIR . '/') && is_file(PUBLIC_PATH . '/' . $f)) {
            @unlink(PUBLIC_PATH . '/' . $f);
        }
        if (!empty($book['kover_drive_id'])) {
            try {
                Drive::trash($book['kover_drive_id']);
            } catch (Throwable $e) {
                Log::write('error', 'Buang kover Drive: ' . $e->getMessage());
            }
        }
    }
}

/**
 * Gambar & dokumen unggahan admin (sampul blog, template surat): disimpan di hosting
 * dan diarsipkan ke Google Drive.
 */
final class Media
{
    /** Menyimpan gambar unggahan (JPG/PNG), dikecilkan ke lebar maksimal 1600 px bila GD tersedia. */
    public static function saveImage(array $file, string $dir, string $name, string $driveFolderKey): array
    {
        if (($file['error'] ?? 4) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Gambar gagal diunggah.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new RuntimeException('Gambar harus berformat JPG atau PNG.');
        }
        $abs = PUBLIC_PATH . '/' . $dir;
        if (!is_dir($abs) && !@mkdir($abs, 0755, true)) {
            throw new RuntimeException('Folder ' . $dir . ' tidak bisa dibuat.');
        }
        $local = $dir . '/' . $name . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.jpg';
        $saved = false;
        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                $nw = min($w, 1600);
                $nh = (int) round($h * $nw / $w);
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $saved = imagejpeg($dst, PUBLIC_PATH . '/' . $local, 85);
            }
        }
        if (!$saved) {
            if ($info[2] !== IMAGETYPE_JPEG) {
                $local = substr($local, 0, -4) . '.png';
            }
            move_uploaded_file($file['tmp_name'], PUBLIC_PATH . '/' . $local);
        }
        $driveId = Drive::upload(PUBLIC_PATH . '/' . $local, basename($local), $info['mime'] ?? 'image/jpeg', (string) Store::get($driveFolderKey));
        return ['lokal' => $local, 'drive' => $driveId];
    }

    public static function removeLocal(string $local): void
    {
        if ($local !== '' && str_starts_with($local, 'media/') && !str_contains($local, '..') && is_file(PUBLIC_PATH . '/' . $local)) {
            @unlink(PUBLIC_PATH . '/' . $local);
        }
    }

    /** Template surat pernyataan (DOCX/PDF) untuk diunduh penulis: disimpan di media/dokumen. */
    public static function saveTemplate(array $file): string
    {
        if (($file['error'] ?? 4) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('File template gagal diunggah.');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['docx', 'doc', 'pdf'], true)) {
            throw new RuntimeException('Template harus berformat DOCX, DOC, atau PDF.');
        }
        $dir = PUBLIC_PATH . '/media/dokumen';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        foreach (glob($dir . '/template-surat-pernyataan.*') ?: [] as $old) {
            @unlink($old);
        }
        $local = 'media/dokumen/template-surat-pernyataan.' . $ext;
        move_uploaded_file($file['tmp_name'], PUBLIC_PATH . '/' . $local);
        try {
            $mime = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'][$ext];
            Drive::upload(PUBLIC_PATH . '/' . $local, 'Template surat pernyataan.' . $ext, $mime, (string) Store::get('drive_root'));
        } catch (Throwable $e) {
            Log::write('error', 'Arsip template ke Drive: ' . $e->getMessage());
        }
        return $local;
    }
}
