<?php
/** Nilai awal pengaturan. Semua bisa diubah di Panel Admin → Pengaturan. */
function default_settings(): array
{
    $l = function ($text, $to) {
        return ['text' => $text, 'to' => $to, 'url' => ''];
    };
    return [
        'general' => [
            'topbar' => 'Konsultasi naskah gratis · Promo paket terbit',
            'hero_title' => 'Wujudkan Buku Impianmu Bersama',
            'hero_highlight' => 'EduSupport',
            'hero_text' => 'Layanan penerbitan lengkap dari naskah mentah hingga buku cetak di tangan pembaca. Kami urus editing, layout, hingga ISBN.',
            'stat_terbit' => '',
            'stat_penulis' => '',
            'stat_mitra' => '',
            'template_surat' => '',
            'categories' => "Pendidikan\nPAUD dan TK\nAgama\nHukum\nEkonomi\nKesehatan\nSains dan Teknologi\nBuku Anak",
            'packages' => [
                ['name' => 'Paket Dasar', 'desc' => 'Naskah sudah siap terbit', 'price' => '', 'featured' => false,
                    'features' => "ISBN dan barcode\nDesain kover dan layout isi\nSertifikat penulis"],
                ['name' => 'Paket Standar', 'desc' => 'Naskah perlu dirapikan', 'price' => '', 'featured' => true,
                    'features' => "Semua isi Paket Dasar\nPenyuntingan bahasa\nE-book"],
                ['name' => 'Paket Lengkap', 'desc' => 'Dari naskah mentah sampai dijual', 'price' => '', 'featured' => false,
                    'features' => "Semua isi Paket Standar\nCek plagiasi dan pengurusan HKI\nDijual di toko online penerbit"],
            ],
        ],
        'footer' => [
            'logo' => '',
            'alamat' => '',
            'wa' => '',
            'email' => '',
            'copy' => '© ' . date('Y') . ' CV EduSupport',
            'socials' => ['Instagram' => '', 'Facebook' => '', 'YouTube' => '', 'LinkedIn' => '', 'TikTok' => ''],
            'cols' => [
                ['title' => 'Layanan', 'links' => [
                    $l('Menerbitkan Buku', 'page:p-layanan'), $l('Skripsi/Tesis jadi Buku', 'page:p-layanan'),
                    $l('Editing dan Layout', 'page:p-layanan'), $l('Pengurusan HKI', 'page:p-layanan')]],
                ['title' => 'Toko Buku', 'links' => [
                    $l('Buku Terbaru', 'toko'), $l('Promo', 'page:p-promo'),
                    $l('E-book Gratis', 'page:p-ebook'), $l('Daftar Reseller', 'page:p-reseller')]],
                ['title' => 'Bantuan', 'links' => [
                    $l('Lacak Resi Naskah', 'lacak'), $l('Pertanyaan Umum', 'page:p-faq'),
                    $l('Syarat dan Ketentuan', 'page:p-syarat'), $l('Kebijakan Privasi', 'page:p-privasi')]],
            ],
        ],
        'admin' => ['username' => '', 'password_hash' => ''],
        'google' => ['sheet_id' => ''],
    ];
}

/** Isi awal halaman info saat website pertama kali dibuka. */
function seed_if_empty(): void
{
    if (db_exists('pages')) {
        return;
    }
    $t = now();
    $page = function ($id, $title, $slug, $status, $menu, $body = '', $type = 'teks', $faqs = []) use ($t) {
        return ['id' => $id, 'title' => $title, 'slug' => $slug, 'type' => $type, 'body' => $body,
            'faqs' => $faqs, 'status' => $status, 'menu' => $menu, 'created_at' => $t, 'updated_at' => $t];
    };
    $draft = "Tulis isi halaman di sini, lalu tekan Terbitkan.";
    $layanan = "EduSupport mendampingi penulis dari naskah mentah hingga buku cetak di tangan pembaca. Kami mengurus editing, layout, desain kover, hingga ISBN.\n\n"
        . "## Yang kami kerjakan\n\n"
        . "- Penerbitan buku dengan ISBN resmi dari Perpusnas\n- Skripsi, tesis, atau disertasi diolah menjadi buku\n"
        . "- Penyuntingan bahasa, tata letak isi, dan desain kover\n- Cek plagiasi dan pengurusan HKI\n"
        . "- Cetak buku dan penjualan di toko online penerbit\n\n"
        . "## Cara memulai\n\n"
        . "1. Isi formulir di halaman [Kirim Naskah](/kirim-naskah) dan unggah naskah Anda.\n"
        . "2. Simpan nomor resi yang muncul setelah naskah terkirim.\n"
        . "3. Pantau setiap tahap, dari editing sampai pengiriman, di halaman [Lacak Resi](/lacak-resi).\n\n"
        . "Pilihan paket ada di bagian [Paket Terbit](/#paket) halaman awal. Masih ragu memilih paket? Konsultasikan naskah Anda dulu, gratis.";
    $faqs = [
        ['q' => 'Berapa lama proses menerbitkan buku?', 'a' => ''],
        ['q' => 'Apakah skripsi atau tesis bisa diterbitkan menjadi buku?',
            'a' => 'Bisa. EduSupport melayani penerbitan skripsi, tesis, dan disertasi menjadi buku. Kirim naskahnya lewat halaman Kirim Naskah, lalu tim kami menghubungi Anda untuk membahas paket yang sesuai.'],
        ['q' => 'Bagaimana cara memantau proses naskah saya?',
            'a' => 'Masukkan nomor resi di halaman Lacak Resi untuk melihat tahap naskah Anda.'],
        ['q' => 'Apa saja yang didapat penulis setelah buku terbit?',
            'a' => 'Tergantung paket yang dipilih. Semua paket sudah termasuk ISBN dan barcode, desain kover dan layout isi, sertifikat penulis, serta buku cetak. Rincian tiap paket ada di bagian Paket Terbit halaman awal.'],
        ['q' => 'Bagaimana cara membayar paket terbit?', 'a' => ''],
    ];
    db_write('pages', [
        $page('p-layanan', 'Layanan Penerbitan', 'layanan-penerbitan', 'terbit', true, $layanan),
        $page('p-promo', 'Promo', 'promo', 'draf', true, $draft),
        $page('p-ebook', 'E-book Gratis', 'e-book-gratis', 'draf', false, $draft),
        $page('p-reseller', 'Daftar Reseller', 'daftar-reseller', 'draf', false, $draft),
        $page('p-faq', 'Pertanyaan Umum', 'pertanyaan-umum', 'terbit', false, '', 'faq', $faqs),
        $page('p-syarat', 'Syarat dan Ketentuan', 'syarat-dan-ketentuan', 'draf', false, $draft),
        $page('p-privasi', 'Kebijakan Privasi', 'kebijakan-privasi', 'draf', false, $draft),
        $page('p-tentang', 'Tentang Kami', 'tentang-kami', 'draf', true, $draft),
    ]);
    foreach (['books', 'posts', 'manuscripts', 'orders'] as $tbl) {
        if (!db_exists($tbl)) {
            db_write($tbl, []);
        }
    }
}
