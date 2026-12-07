<?php
/**
 * Naskah masuk & nomor resi: menerima kiriman naskah, menyimpan file ke Drive,
 * mencatat 9 tahap proses penerbitan, dan menampilkan statusnya.
 */
final class Naskah
{
    public const TAHAP = [
        'Submit Naskah' => 'Naskah dan berkas pendukung diterima, sedang diperiksa admin.',
        'Editing Naskah' => 'Penyuntingan bahasa dan isi oleh tim editor.',
        'Layout & Desain' => 'Tata letak isi dan desain kover.',
        'Review Penerbit' => 'Pemeriksaan akhir dan persetujuan penulis.',
        'Review Perpusnas' => 'Naskah diajukan ke Perpusnas untuk mendapatkan ISBN.',
        'Buku Terbit' => 'ISBN terbit dan buku resmi diterbitkan.',
        'Proses Cetak' => 'Buku dicetak sesuai paket.',
        'Pengiriman' => 'Buku dikirim ke alamat penulis.',
        'Selesai' => 'Buku telah diterima oleh penulis.',
    ];
    public const BELUM_TAHU = 'Belum tahu, ingin konsultasi dulu';

    /** Pilihan paket di form: nama paket dari Pengaturan + "belum tahu". */
    public static function paketOptions(): array
    {
        $names = array_values(array_filter(array_map(fn($p) => trim((string) ($p['nama'] ?? '')), Site::packages())));
        $names[] = self::BELUM_TAHU;
        return $names;
    }

    public const FILES = [
        'naskah' => ['label' => 'Naskah', 'ext' => ['pdf', 'doc', 'docx'], 'wajib' => true, 'col' => 'file_naskah_id'],
        'ide_kover' => ['label' => 'Ide kover', 'ext' => ['jpg', 'jpeg', 'png', 'pdf'], 'wajib' => false, 'col' => 'file_ide_kover_id'],
        'surat' => ['label' => 'Surat pernyataan', 'ext' => ['pdf', 'jpg', 'jpeg', 'png'], 'wajib' => true, 'col' => 'file_surat_id'],
    ];

    /** Batas ukuran file (byte): 25 MB, atau lebih kecil bila hosting membatasi. */
    public static function maxBytes(): int
    {
        $toBytes = function (string $v): int {
            $n = (int) $v;
            $u = strtolower(substr(trim($v), -1));
            return $u === 'g' ? $n << 30 : ($u === 'm' ? $n << 20 : ($u === 'k' ? $n << 10 : $n));
        };
        return min(25 << 20, $toBytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX, $toBytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX);
    }

    public static function newResi(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $r = 'TRB-' . date('ym') . '-';
            for ($i = 0; $i < 6; $i++) {
                $r .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (Db::first('Naskah', 'resi', $r));
        return $r;
    }

    public static function normalizeResi(string $r): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', trim($r)));
    }

    public static function find(string $resi): ?array
    {
        return Db::first('Naskah', 'resi', self::normalizeResi($resi));
    }

    public static function history(string $resi): array
    {
        $rows = Db::where('Riwayat_Resi', 'resi', $resi);
        usort($rows, fn($a, $b) => strcmp($a['waktu'], $b['waktu']));
        return $rows;
    }

    /** Status tiap tahap untuk ditampilkan: selesai / proses / menunggu, beserta catatan terakhirnya. */
    public static function timeline(array $n): array
    {
        $names = array_keys(self::TAHAP);
        $cur = array_search($n['tahap'], $names, true);
        $cur = $cur === false ? 0 : $cur;
        $allDone = $n['tahap'] === 'Selesai';
        $hist = [];
        foreach (self::history($n['resi']) as $h) {
            $hist[$h['tahap']] = $h;
        }
        $out = [];
        foreach ($names as $i => $name) {
            $state = ($i < $cur || $allDone) ? 'selesai' : ($i === $cur ? 'proses' : 'menunggu');
            $out[] = [
                'nama' => $name,
                'state' => $state,
                'ket' => self::TAHAP[$name],
                'waktu' => $hist[$name]['waktu'] ?? '',
                'catatan' => $hist[$name]['catatan'] ?? '',
            ];
        }
        return $out;
    }

    public static function percent(array $n): int
    {
        $names = array_keys(self::TAHAP);
        if ($n['tahap'] === 'Selesai') {
            return 100;
        }
        $i = array_search($n['tahap'], $names, true);
        return (int) round(((int) $i) / count($names) * 100);
    }

    /** Batas kiriman per alamat IP supaya formulir tidak dipakai spam: 5 kiriman per jam. */
    public static function rateLimited(): bool
    {
        $key = 'kirim_' . md5($_SERVER['REMOTE_ADDR'] ?? '-');
        $hits = array_filter(Cache::get($key, 3600) ?? [], fn($t) => $t > time() - 3600);
        return count($hits) >= 5;
    }

    private static function hit(): void
    {
        $key = 'kirim_' . md5($_SERVER['REMOTE_ADDR'] ?? '-');
        $hits = array_filter(Cache::get($key, 3600) ?? [], fn($t) => $t > time() - 3600);
        $hits[] = time();
        Cache::put($key, array_values($hits));
    }

    /**
     * Memeriksa isian & file dari formulir.
     * @return array{0:array,1:array} [data bersih, daftar kesalahan]
     */
    public static function validate(array $post, array $files): array
    {
        $penulis = array_values(array_filter(array_map('trim', (array) ($post['penulis'] ?? []))));
        $d = [
            'nama' => trim((string) ($post['nama'] ?? '')),
            'email' => trim((string) ($post['email'] ?? '')),
            'whatsapp' => preg_replace('/[^0-9+]/', '', (string) ($post['whatsapp'] ?? '')),
            'alamat' => trim((string) ($post['alamat'] ?? '')),
            'judul' => trim((string) ($post['judul'] ?? '')),
            'penulis' => implode(', ', $penulis),
            'paket' => in_array($post['paket'] ?? '', self::paketOptions(), true) ? $post['paket'] : self::BELUM_TAHU,
        ];
        $err = [];
        if (mb_strlen($d['nama']) < 3) { $err[] = 'Nama pengirim wajib diisi.'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $err[] = 'Email belum benar.'; }
        if (strlen(preg_replace('/\D/', '', $d['whatsapp'])) < 9) { $err[] = 'Nomor WhatsApp belum benar.'; }
        if (mb_strlen($d['alamat']) < 10) { $err[] = 'Alamat lengkap wajib diisi untuk pengiriman buku.'; }
        if ($d['judul'] === '') { $err[] = 'Judul buku wajib diisi.'; }
        if ($d['penulis'] === '') { $d['penulis'] = $d['nama']; }
        if (empty($post['setuju'])) { $err[] = 'Centang pernyataan keaslian naskah dan persetujuan syarat.'; }
        foreach ([$d['nama'], $d['judul'], $d['penulis']] as $v) {
            if (mb_strlen($v) > 200) { $err[] = 'Isian terlalu panjang.'; break; }
        }
        foreach (self::FILES as $key => $rule) {
            $f = $files[$key] ?? null;
            $has = $f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if (!$has) {
                if ($rule['wajib']) { $err[] = $rule['label'] . ' wajib diunggah.'; }
                continue;
            }
            if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > self::maxBytes()) {
                $err[] = $rule['label'] . ' terlalu besar. Maksimal ' . round(self::maxBytes() / 1048576) . ' MB.';
                continue;
            }
            if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                $err[] = $rule['label'] . ' gagal diunggah. Coba lagi.';
                continue;
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $rule['ext'], true)) {
                $err[] = $rule['label'] . ' harus berformat ' . strtoupper(implode('/', $rule['ext'])) . '.';
            }
        }
        return [$d, $err];
    }

    /** Menyimpan naskah: folder Drive per naskah, 3 file, baris di Sheet, riwayat pertama. */
    public static function submit(array $d, array $files): string
    {
        $resi = self::newResi();
        $folder = Drive::createFolder($resi . ' - ' . mb_substr($d['judul'], 0, 80), (string) Store::get('drive_naskah'));
        $row = $d + [
            'resi' => $resi,
            'tanggal_kirim' => Db::now(),
            'tahap' => 'Submit Naskah',
            'status' => 'Sedang proses',
            'catatan_admin' => '',
            'diubah' => Db::now(),
            'folder_drive_id' => $folder,
        ];
        foreach (self::FILES as $key => $rule) {
            $f = $files[$key] ?? null;
            if (!$f || ($f['error'] ?? 4) !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = [
                'pdf' => 'application/pdf', 'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            ][$ext] ?? 'application/octet-stream';
            $row[$rule['col']] = Drive::upload($f['tmp_name'], $rule['label'] . ' - ' . $resi . '.' . $ext, $mime, $folder);
        }
        Db::insert('Naskah', $row);
        Db::insert('Riwayat_Resi', ['resi' => $resi, 'tahap' => 'Submit Naskah', 'status' => 'Sedang proses', 'catatan' => 'Naskah diterima.', 'waktu' => Db::now(), 'admin' => 'sistem']);
        self::hit();
        self::mailAuthor($row, 'Naskah Anda kami terima', "Terima kasih, naskah \"{$row['judul']}\" sudah kami terima.\n\nNomor resi: {$resi}\nPantau prosesnya di: " . url('/lacak-resi?resi=' . $resi));
        $admin = Site::setting('email');
        if ($admin) {
            self::mail($admin, 'Naskah baru: ' . $resi, "Naskah baru masuk.\n\nResi: {$resi}\nJudul: {$row['judul']}\nPengirim: {$row['nama']} ({$row['email']}, {$row['whatsapp']})\nPaket: {$row['paket']}\n\nBuka panel admin: " . url('/admin/naskah/lihat?resi=' . $resi));
        }
        return $resi;
    }

    /** Admin memindahkan naskah ke tahap tertentu dan menulis catatan. */
    public static function update(array $n, string $tahap, string $catatan, string $admin, bool $email): ?bool
    {
        if (!isset(self::TAHAP[$tahap])) {
            throw new RuntimeException('Tahap tidak dikenal.');
        }
        $status = $tahap === 'Selesai' ? 'Selesai' : 'Sedang proses';
        Db::update('Naskah', 'resi', $n['resi'], ['tahap' => $tahap, 'status' => $status, 'catatan_admin' => $catatan, 'diubah' => Db::now()]);
        Db::insert('Riwayat_Resi', ['resi' => $n['resi'], 'tahap' => $tahap, 'status' => $status, 'catatan' => $catatan, 'waktu' => Db::now(), 'admin' => $admin]);
        Db::insert('Log', ['waktu' => Db::now(), 'admin' => $admin, 'aksi' => 'update resi', 'detail' => $n['resi'] . ' → ' . $tahap]);
        if (!$email) {
            return null;
        }
        return self::mailAuthor($n, 'Status naskah: ' . $tahap, "Naskah \"{$n['judul']}\" sekarang berada di tahap: {$tahap}." . ($catatan !== '' ? "\n\nCatatan admin: {$catatan}" : '') . "\n\nNomor resi: {$n['resi']}\nPantau prosesnya di: " . url('/lacak-resi?resi=' . $n['resi']));
    }

    private static function mailAuthor(array $n, string $subject, string $body): bool
    {
        return self::mail($n['email'], $subject . ' (' . $n['resi'] . ')', "Halo {$n['nama']},\n\n{$body}\n\nSalam,\nEduSupport");
    }

    private static function mail(string $to, string $subject, string $body): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $host = parse_url(BASE_URL, PHP_URL_HOST) ?: 'localhost';
        $headers = "From: EduSupport <noreply@{$host}>\r\nContent-Type: text/plain; charset=UTF-8";
        $reply = Site::setting('email');
        if ($reply && filter_var($reply, FILTER_VALIDATE_EMAIL)) {
            $headers .= "\r\nReply-To: {$reply}";
        }
        // Sebagian hosting mematikan fungsi mail(). Kirim email tidak boleh menggagalkan penyimpanan naskah.
        if (!function_exists('mail')) {
            Log::write('mail', 'Fungsi mail() dimatikan hosting. Email tidak terkirim ke ' . $to . ': ' . $subject);
            return false;
        }
        try {
            $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        } catch (Throwable $e) {
            $ok = false;
        }
        if (!$ok) {
            Log::write('mail', 'Gagal kirim email ke ' . $to . ': ' . $subject);
        }
        return $ok;
    }
}
