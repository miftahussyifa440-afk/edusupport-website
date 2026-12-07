# Website Penerbit EduSupport

Website **www.cvedusupport.com**: beranda penerbit, Toko Buku, halaman tiap buku
(`www.cvedusupport.com/judul-buku`), Kirim Naskah dengan nomor resi, Lacak Resi,
Blog & berita, halaman info, keranjang + pesanan lewat WhatsApp, dan Panel Admin.

Dibuat dengan PHP biasa (tanpa framework, tanpa MySQL). Data disimpan sebagai file
JSON di folder `storage/` di hosting, dan bisa disalin otomatis ke Google Sheet
"Database Buku EduSupport".

## Kebutuhan hosting

- PHP 7.4 atau lebih baru (disarankan 8.1+), ekstensi `openssl`, `curl`, `gd`, `fileinfo`, `mbstring`
- Apache atau LiteSpeed dengan `.htaccess` aktif (cPanel biasa sudah memenuhi)

## Memasang di cPanel (Arenhost)

1. **Git™ Version Control** → *Create* → aktifkan *Clone a Repository*:
   - Clone URL: `https://github.com/miftahussyifa440-afk/edusupport-website.git`
   - Repository Path: `cvedusupport.com` (folder baru di home, mis. `/home/USER/cvedusupport.com`)
2. **Domains** → *Create A New Domain* → `cvedusupport.com`, matikan *Share document root*,
   isi Document Root dengan folder yang sama (`cvedusupport.com`).
3. Buka `https://www.cvedusupport.com/admin` dan buat akun admin (langkah ini hanya muncul sekali).
4. Isi **Pengaturan → Footer** (alamat, WhatsApp, email) dan **Pengaturan → Umum** (harga paket, angka pencapaian).

### Memperbarui website setelah ada perubahan di GitHub

cPanel → **Git™ Version Control** → *Manage* → tab *Pull or Deploy* → **Update from Remote**.
Data (buku, naskah, pesanan, gambar) tidak ikut terhapus karena tersimpan di `storage/` dan `uploads/`
yang tidak dikelola Git.

## Folder

| Folder | Isi |
|---|---|
| `app/` | Logika website (rute, penyimpanan, Google Sheet) |
| `views/` | Tampilan halaman pengunjung & admin |
| `assets/` | CSS, JavaScript, logo |
| `storage/` | **Data** (JSON), berkas naskah, cadangan harian — dibuat otomatis, tidak bisa dibuka dari internet |
| `uploads/` | Gambar kover, sampul artikel, gambar isi — dibuat otomatis |

**Cadangan:** salin folder `storage/` dan `uploads/` secara berkala (cPanel → File Manager → Compress).
Website juga menyimpan cadangan harian file data di `storage/backup/` (30 hari terakhir).

## Menyambungkan Google Sheet (opsional)

Panel Admin → **Pengaturan → Google Sheet** berisi langkah lengkapnya:
buat Google Sheet, buat akun layanan (service account) di Google Cloud dengan Google Sheets API aktif,
unggah file kunci JSON-nya, lalu bagikan Sheet ke email akun layanan sebagai Editor.
Setelah itu tab **Buku**, **Naskah**, **Pesanan**, dan **Artikel** diperbarui otomatis setiap ada perubahan.

## Alamat halaman

| Alamat | Halaman |
|---|---|
| `/` | Beranda |
| `/toko-buku` | Toko Buku (cari, kategori, urutkan) |
| `/judul-buku` | Halaman buku |
| `/kirim-naskah` | Form kirim naskah → nomor resi |
| `/lacak-resi?resi=TRB-…` | Lacak proses naskah |
| `/blog`, `/blog/judul-artikel` | Blog & berita |
| `/judul-halaman` | Halaman info (Tentang Kami, Pertanyaan Umum, dll.) |
| `/keranjang` | Keranjang & pesanan |
| `/admin` | Panel admin |

## HTTPS & file .htaccess

- File `.htaccess` di folder utama **dibuat otomatis** oleh website dari `app/htaccess.txt`
  (tidak disimpan di GitHub), jadi tambahan dari cPanel tidak mengganggu *Update from Remote*.
  Ubah aturan server lewat `app/htaccess.txt`.
- Setelah sertifikat SSL aktif (cPanel → SSL/TLS Status → AutoSSL), nyalakan
  **Force HTTPS Redirect** untuk `cvedusupport.com` di cPanel → Domains.
