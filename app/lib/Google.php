<?php
/**
 * Penghubung ke Google (OAuth 2.0 + permintaan API) memakai cURL, tanpa library tambahan.
 *
 * Akses yang diminta hanya "drive.file": website hanya bisa membuka file dan folder
 * yang dibuat oleh website ini sendiri, bukan seluruh isi Google Drive EduSupport.
 */
final class GoogleError extends RuntimeException
{
    public int $status;

    public function __construct(string $message, int $status = 0)
    {
        parent::__construct($message, $status);
        $this->status = $status;
    }
}

final class Google
{
    public const SCOPE = 'https://www.googleapis.com/auth/drive.file';
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public static function redirectUri(): string
    {
        return rtrim(BASE_URL, '/') . '/admin/google-callback';
    }

    public static function hasClient(): bool
    {
        return (bool) Store::get('google_client_id') && (bool) Store::get('google_client_secret');
    }

    public static function isConnected(): bool
    {
        return (bool) Store::get('google_refresh_token');
    }

    public static function authUrl(string $state): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id' => Store::get('google_client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /** Menukar kode dari Google dengan token, lalu menyimpannya. */
    public static function exchangeCode(string $code): void
    {
        $res = self::tokenRequest([
            'code' => $code,
            'client_id' => Store::get('google_client_id'),
            'client_secret' => Store::get('google_client_secret'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);
        if (empty($res['refresh_token'])) {
            throw new GoogleError('Google tidak mengirim refresh token. Cabut akses aplikasi di myaccount.google.com/permissions, lalu hubungkan ulang.');
        }
        Store::set([
            'google_refresh_token' => $res['refresh_token'],
            'google_access_token' => $res['access_token'],
            'google_token_expires' => time() + (int) $res['expires_in'] - 60,
        ]);
        try {
            $about = self::api('GET', 'https://www.googleapis.com/drive/v3/about', ['fields' => 'user(emailAddress,displayName)']);
            Store::set(['google_email' => $about['user']['emailAddress'] ?? '']);
        } catch (Throwable $e) {
            // Email hanya untuk ditampilkan di admin; tidak wajib.
        }
    }

    public static function disconnect(): void
    {
        $token = Store::get('google_refresh_token');
        if ($token) {
            self::raw('POST', 'https://oauth2.googleapis.com/revoke', ['Content-Type: application/x-www-form-urlencoded'], http_build_query(['token' => $token]));
        }
        Store::set(['google_refresh_token' => null, 'google_access_token' => null, 'google_token_expires' => null, 'google_email' => null]);
    }

    public static function accessToken(): string
    {
        $token = Store::get('google_access_token');
        if ($token && (int) Store::get('google_token_expires', 0) > time()) {
            return $token;
        }
        $refresh = Store::get('google_refresh_token');
        if (!$refresh) {
            throw new GoogleError('Google Drive belum dihubungkan. Buka Admin → Setup.');
        }
        $res = self::tokenRequest([
            'client_id' => Store::get('google_client_id'),
            'client_secret' => Store::get('google_client_secret'),
            'refresh_token' => $refresh,
            'grant_type' => 'refresh_token',
        ]);
        Store::set([
            'google_access_token' => $res['access_token'],
            'google_token_expires' => time() + (int) $res['expires_in'] - 60,
        ]);
        return $res['access_token'];
    }

    private static function tokenRequest(array $fields): array
    {
        [$status, $body] = self::raw('POST', self::TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($fields));
        $json = json_decode($body, true) ?: [];
        if ($status !== 200) {
            $err = $json['error'] ?? 'tidak diketahui';
            if ($err === 'invalid_grant') {
                throw new GoogleError('Izin Google sudah tidak berlaku. Buka Admin → Setup lalu hubungkan ulang Google Drive. Pastikan status aplikasi di Google Cloud sudah "In production".', $status);
            }
            throw new GoogleError('Gagal mengambil token Google: ' . $err . ' ' . ($json['error_description'] ?? ''), $status);
        }
        return $json;
    }

    /**
     * Permintaan JSON ke API Google. Mengulang otomatis bila Google sedang sibuk (429/5xx).
     */
    public static function api(string $method, string $url, array $query = [], $json = null): array
    {
        if ($query) {
            // Google meminta kunci berulang (ranges=a&ranges=b), bukan ranges[0]=a.
            $qs = preg_replace('/%5B\d+%5D=/', '=', http_build_query($query));
            $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
        }
        $headers = ['Authorization: Bearer ' . self::accessToken(), 'Accept: application/json'];
        $body = null;
        if ($json !== null) {
            $headers[] = 'Content-Type: application/json; charset=utf-8';
            $body = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $wait = 1;
        for ($try = 0; ; $try++) {
            [$status, $resp] = self::raw($method, $url, $headers, $body);
            if (($status === 429 || $status >= 500) && $try < 3) {
                sleep($wait);
                $wait *= 2;
                continue;
            }
            break;
        }
        $data = $resp === '' ? [] : (json_decode($resp, true) ?? []);
        if ($status < 200 || $status >= 300) {
            $msg = $data['error']['message'] ?? ('HTTP ' . $status);
            Log::write('google', $method . ' ' . $url . ' → ' . $status . ' ' . $msg);
            throw new GoogleError('Google menolak permintaan: ' . $msg, $status);
        }
        return $data;
    }

    /** @return array{0:int,1:string,2:array} status, isi, header balasan */
    public static function raw(string $method, string $url, array $headers = [], $body = null, $fileHandle = null, int $fileSize = 0): array
    {
        $respHeaders = [];
        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $respHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
        ];
        if ($fileHandle !== null) {
            $opts[CURLOPT_UPLOAD] = true;
            $opts[CURLOPT_INFILE] = $fileHandle;
            $opts[CURLOPT_INFILESIZE] = $fileSize;
        } elseif ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new GoogleError('Tidak bisa terhubung ke Google: ' . $err);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$status, (string) $resp, $respHeaders];
    }
}
