# Website EduSupport (cvedusupport.com)

Website penerbit CV EduSupport: beranda dengan maskot ayam, toko buku, layanan penerbitan,
kirim naskah, lacak resi, blog, dan panel admin. Data buku, artikel, dan naskah disimpan di
Google Drive (Google Sheet "Database Website EduSupport") milik akun EduSupport.

## Susunan folder

- `public/` → isi folder website di hosting (`/home/cakramaj/cvedusupport.com`)
- `app/` → kode dan pengaturan, diletakkan **di luar** folder website (`/home/cakramaj/edusupport-app`)
- `app/storage/` → dibuat otomatis di hosting. Berisi akun admin dan izin Google Drive. **Jangan diunggah ke GitHub.**

## Memasang di hosting

1. Salin isi `public/` ke folder domain, dan folder `app/` ke `/home/cakramaj/edusupport-app`.
2. Di `public/index.php`, pastikan `$APP_DIR` menunjuk ke folder `app`.
3. Di `app/config.php`, isi `base_url` dan ganti `kode_setup` dengan kode rahasia sendiri.
4. Pastikan PHP 8.1 atau lebih baru (ekstensi curl, json, mbstring aktif).
5. Buka `/admin/setup` untuk membuat akun admin dan menghubungkan Google Drive.

Alamat kembali (redirect URI) Google untuk dicatat di Google Cloud Console:
`https://cvedusupport.com/admin/google-callback`
