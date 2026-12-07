<?php
/**
 * Google Drive: membuat folder, mengunggah file, mengunduh file, memindahkan ke sampah.
 */
final class Drive
{
    private const API = 'https://www.googleapis.com/drive/v3/files';
    private const UPLOAD = 'https://www.googleapis.com/upload/drive/v3/files';

    public static function createFolder(string $name, ?string $parentId = null): string
    {
        $meta = ['name' => $name, 'mimeType' => 'application/vnd.google-apps.folder'];
        if ($parentId) {
            $meta['parents'] = [$parentId];
        }
        $res = Google::api('POST', self::API, ['fields' => 'id'], $meta);
        return $res['id'];
    }

    public static function exists(string $fileId): bool
    {
        try {
            $f = Google::api('GET', self::API . '/' . rawurlencode($fileId), ['fields' => 'id,trashed']);
            return empty($f['trashed']);
        } catch (GoogleError $e) {
            if ($e->status === 404) {
                return false;
            }
            throw $e;
        }
    }

    /**
     * Mengunggah file dari hosting ke folder Drive (unggah bertahap, aman untuk file besar).
     * @return string ID file di Drive
     */
    public static function upload(string $localPath, string $name, string $mime, string $parentId): string
    {
        $size = filesize($localPath);
        $meta = json_encode(['name' => $name, 'parents' => [$parentId]], JSON_UNESCAPED_UNICODE);
        [$status, $body, $headers] = Google::raw(
            'POST',
            self::UPLOAD . '?uploadType=resumable&fields=id',
            [
                'Authorization: Bearer ' . Google::accessToken(),
                'Content-Type: application/json; charset=UTF-8',
                'X-Upload-Content-Type: ' . $mime,
                'X-Upload-Content-Length: ' . $size,
            ],
            $meta
        );
        if ($status !== 200 || empty($headers['location'])) {
            throw new GoogleError('Gagal memulai unggahan ke Drive (HTTP ' . $status . ').', $status);
        }
        $fh = fopen($localPath, 'rb');
        [$status, $body] = Google::raw('PUT', $headers['location'], ['Content-Type: ' . $mime], null, $fh, $size);
        fclose($fh);
        $res = json_decode($body, true) ?: [];
        if (($status !== 200 && $status !== 201) || empty($res['id'])) {
            throw new GoogleError('Gagal mengunggah file ke Drive (HTTP ' . $status . ').', $status);
        }
        return $res['id'];
    }

    /** Mengunduh isi file dari Drive ke hosting (misalnya salinan kover). */
    public static function download(string $fileId, string $saveTo): void
    {
        [$status, $body] = Google::raw(
            'GET',
            self::API . '/' . rawurlencode($fileId) . '?alt=media',
            ['Authorization: Bearer ' . Google::accessToken()]
        );
        if ($status !== 200) {
            throw new GoogleError('Gagal mengunduh file dari Drive (HTTP ' . $status . ').', $status);
        }
        file_put_contents($saveTo, $body, LOCK_EX);
    }

    /** Memindahkan file ke sampah Drive (masih bisa dipulihkan dari Drive). */
    public static function trash(string $fileId): void
    {
        Google::api('PATCH', self::API . '/' . rawurlencode($fileId), [], ['trashed' => true]);
    }

    public static function moveTo(string $fileId, string $parentId): void
    {
        $f = Google::api('GET', self::API . '/' . rawurlencode($fileId), ['fields' => 'parents']);
        Google::api('PATCH', self::API . '/' . rawurlencode($fileId), [
            'addParents' => $parentId,
            'removeParents' => implode(',', $f['parents'] ?? []),
        ], new stdClass());
    }

    public static function folderUrl(string $id): string
    {
        return 'https://drive.google.com/drive/folders/' . rawurlencode($id);
    }

    public static function fileUrl(string $id): string
    {
        return 'https://drive.google.com/file/d/' . rawurlencode($id) . '/view';
    }
}
