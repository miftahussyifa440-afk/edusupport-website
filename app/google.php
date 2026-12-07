<?php
/**
 * Salinan otomatis ke Google Sheet ("Database Buku EduSupport").
 *
 * Cara kerja: website memakai akun layanan (service account) Google. Admin
 * mengunggah file kunci JSON akun layanan di Pengaturan → Google Sheet, lalu
 * membagikan Google Sheet ke email akun layanan itu sebagai Editor. Setiap kali
 * data buku, naskah, pesanan, atau artikel berubah, isi tab-tab Sheet diperbarui.
 */

const GOOGLE_SA_FILE = PRIVATE_DIR . '/google-service-account.json';
const GOOGLE_STATUS_FILE = DATA . '/google_status.json';

$GLOBALS['__google_pending'] = false;

function google_sa(): ?array
{
    if (!is_file(GOOGLE_SA_FILE)) {
        return null;
    }
    $j = json_decode((string)file_get_contents(GOOGLE_SA_FILE), true);
    if (!is_array($j) || empty($j['client_email']) || empty($j['private_key'])) {
        return null;
    }
    return $j;
}

function google_sheet_id(): string
{
    return (string)(settings()['google']['sheet_id'] ?? '');
}

function google_ready(): bool
{
    return google_sa() !== null && google_sheet_id() !== '';
}

function google_status(): array
{
    $s = ['last_sync' => '', 'last_error' => ''];
    if (is_file(GOOGLE_STATUS_FILE)) {
        $j = json_decode((string)file_get_contents(GOOGLE_STATUS_FILE), true);
        if (is_array($j)) {
            $s = array_merge($s, $j);
        }
    }
    return $s;
}

function google_set_status(string $error): void
{
    $s = google_status();
    if ($error === '') {
        $s['last_sync'] = now();
        $s['last_error'] = '';
    } else {
        $s['last_error'] = $error;
        $s['last_error_at'] = now();
    }
    @file_put_contents(GOOGLE_STATUS_FILE, json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/** Tandai bahwa data berubah; salinan ke Sheet dikirim setelah halaman selesai dimuat. */
function google_queue_sync(): void
{
    $GLOBALS['__google_pending'] = true;
}

function google_run_pending_sync(): void
{
    if (empty($GLOBALS['__google_pending']) || !google_ready()) {
        return;
    }
    $GLOBALS['__google_pending'] = false;
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
    ignore_user_abort(true);
    @set_time_limit(60);
    try {
        google_sync_all();
    } catch (Throwable $e) {
        google_set_status($e->getMessage());
        error_log('Google Sheet: ' . $e->getMessage());
    }
}

function b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function google_http(string $method, string $url, $body = null, string $token = '', bool $form = false): array
{
    $headers = [];
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    $payload = null;
    if ($body !== null) {
        if ($form) {
            $payload = http_build_query($body);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        } else {
            $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json; charset=utf-8';
        }
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) {
            throw new RuntimeException('Tidak bisa menghubungi Google: ' . $err);
        }
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $payload ?? '',
            'ignore_errors' => true, 'timeout' => 25]]);
        $res = @file_get_contents($url, false, $ctx);
        $code = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) {
                $code = (int)$m[1];
            }
        }
        if ($res === false) {
            throw new RuntimeException('Tidak bisa menghubungi Google.');
        }
    }
    $json = json_decode((string)$res, true);
    return [$code, is_array($json) ? $json : []];
}

function google_token(): string
{
    $cache = STORAGE . '/cache/google-token.json';
    if (is_file($cache)) {
        $c = json_decode((string)file_get_contents($cache), true);
        if (!empty($c['token']) && ($c['exp'] ?? 0) > time() + 60) {
            return $c['token'];
        }
    }
    $sa = google_sa();
    if (!$sa) {
        throw new RuntimeException('File kunci akun layanan Google belum diunggah.');
    }
    $now = time();
    $head = b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claim = b64url(json_encode([
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]));
    $sig = '';
    if (!openssl_sign($head . '.' . $claim, $sig, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Kunci akun layanan tidak valid.');
    }
    [$code, $res] = google_http('POST', 'https://oauth2.googleapis.com/token', [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $head . '.' . $claim . '.' . b64url($sig),
    ], '', true);
    if ($code !== 200 || empty($res['access_token'])) {
        throw new RuntimeException('Login ke Google gagal: ' . ($res['error_description'] ?? $res['error'] ?? 'HTTP ' . $code));
    }
    @file_put_contents($cache, json_encode(['token' => $res['access_token'], 'exp' => $now + (int)($res['expires_in'] ?? 3600)]));
    return $res['access_token'];
}

function google_tables(): array
{
    $yn = function ($v) {
        return $v ? 'Ya' : 'Tidak';
    };
    $books = [['ID', 'Judul', 'Link', 'Penulis', 'ISBN', 'Jumlah halaman', 'Harga', 'Kategori', 'Sinopsis',
        'Ukuran', 'Kover', 'Tampil di Toko Buku', 'Buku terbaru', 'Dibuat', 'Diperbarui']];
    foreach (sort_newest(db_all('books')) as $b) {
        $books[] = [$b['id'], $b['title'], full_url($b['slug']), $b['authors'], $b['isbn'], (string)$b['pages'],
            (int)$b['price'], $b['category'], $b['synopsis'], $b['size'] ?? '',
            !empty($b['cover']) ? full_url($b['cover']) : '', $yn(!empty($b['show_shop'])), $yn(!empty($b['show_new'])),
            $b['created_at'] ?? '', $b['updated_at'] ?? ''];
    }
    $ms = [['Nomor resi', 'Tanggal kirim', 'Nama pengirim', 'Email', 'WhatsApp', 'Alamat', 'Judul naskah',
        'Penulis', 'Paket', 'Tahap saat ini', 'Editor', 'Catatan tahap ini', 'Masuk sistem']];
    foreach (sort_newest(db_all('manuscripts')) as $m) {
        $st = (int)($m['stage'] ?? 0);
        $ms[] = [$m['resi'], $m['date'], $m['sender_name'], $m['email'], $m['wa'], $m['address'], $m['title'],
            implode(', ', $m['authors'] ?? []), $m['package'], manuscript_stage_label($m), $m['editor'] ?? '',
            $m['stages'][min($st, 8)]['note'] ?? '', $m['created_at'] ?? ''];
    }
    $orders = [['Kode pesanan', 'Tanggal', 'Nama', 'WhatsApp', 'Alamat', 'Buku', 'Total', 'Status', 'Catatan']];
    foreach (sort_newest(db_all('orders')) as $o) {
        $items = array_map(function ($it) {
            return $it['qty'] . '× ' . $it['title'];
        }, $o['items'] ?? []);
        $orders[] = [$o['code'], $o['created_at'], $o['name'], $o['wa'], $o['address'], implode('; ', $items),
            (int)$o['total'], $o['status'], $o['note'] ?? ''];
    }
    $posts = [['Judul', 'Link', 'Label', 'Tanggal terbit', 'Status', 'Tampil di beranda']];
    foreach (sort_newest(db_all('posts')) as $p) {
        $posts[] = [$p['title'], full_url('blog/' . $p['slug']), $p['label'], $p['date'],
            ($p['status'] ?? '') === 'terbit' ? 'Terbit' : 'Draf', $yn(!empty($p['home']))];
    }
    return ['Buku' => $books, 'Naskah' => $ms, 'Pesanan' => $orders, 'Artikel' => $posts];
}

function google_sync_all(): void
{
    $id = google_sheet_id();
    $token = google_token();
    $base = 'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($id);
    [$code, $meta] = google_http('GET', $base . '?fields=sheets.properties.title', null, $token);
    if ($code === 404) {
        throw new RuntimeException('Google Sheet tidak ditemukan. Periksa ID/link Sheet.');
    }
    if ($code === 403) {
        $sa = google_sa();
        throw new RuntimeException('Akses ditolak. Bagikan Google Sheet ke ' . ($sa['client_email'] ?? 'akun layanan') . ' sebagai Editor.');
    }
    if ($code !== 200) {
        throw new RuntimeException('Google Sheet tidak bisa dibuka (HTTP ' . $code . '): ' . ($meta['error']['message'] ?? ''));
    }
    $existing = [];
    foreach ($meta['sheets'] ?? [] as $s) {
        $existing[$s['properties']['title']] = true;
    }
    $tables = google_tables();
    $add = [];
    foreach (array_keys($tables) as $name) {
        if (!isset($existing[$name])) {
            $add[] = ['addSheet' => ['properties' => ['title' => $name]]];
        }
    }
    if ($add) {
        [$c, $r] = google_http('POST', $base . ':batchUpdate', ['requests' => $add], $token);
        if ($c !== 200) {
            throw new RuntimeException('Gagal membuat tab di Google Sheet: ' . ($r['error']['message'] ?? 'HTTP ' . $c));
        }
    }
    $ranges = array_map(function ($n) {
        return "'" . $n . "'!A:Z";
    }, array_keys($tables));
    [$c, $r] = google_http('POST', $base . '/values:batchClear', ['ranges' => $ranges], $token);
    if ($c !== 200) {
        throw new RuntimeException('Gagal mengosongkan tab lama: ' . ($r['error']['message'] ?? 'HTTP ' . $c));
    }
    $data = [];
    foreach ($tables as $name => $rows) {
        $data[] = ['range' => "'" . $name . "'!A1", 'values' => $rows];
    }
    [$c, $r] = google_http('POST', $base . '/values:batchUpdate', ['valueInputOption' => 'RAW', 'data' => $data], $token);
    if ($c !== 200) {
        throw new RuntimeException('Gagal menulis ke Google Sheet: ' . ($r['error']['message'] ?? 'HTTP ' . $c));
    }
    google_set_status('');
}

function manuscript_stage_label(array $m): string
{
    $st = (int)($m['stage'] ?? 0);
    if ($st >= count(STAGES)) {
        return 'Selesai';
    }
    return STAGES[$st][0];
}
