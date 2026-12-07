<?php
/**
 * PENGATURAN WEBSITE EDUSUPPORT
 * Hanya baris bertanda "UBAH" yang perlu disesuaikan.
 */
return [
    // UBAH bila alamat website berbeda. Tanpa garis miring di akhir.
    'base_url' => 'https://cvedusupport.com',

    // Kode sekali pakai untuk membuat akun admin pertama di /admin/setup.
    // Setelah akun admin dibuat, kode ini tidak dipakai lagi.
    'kode_setup' => 'GANTI-DENGAN-KODE-RAHASIA',

    // Lama salinan data disimpan di hosting sebelum dibaca ulang dari Google Sheet (detik).
    // Perubahan dari panel admin selalu langsung tampil, tidak menunggu angka ini.
    'cache_ttl' => 600,

    // Tampilkan pesan error lengkap di layar. Biarkan false saat website sudah online.
    'debug' => false,

    'timezone' => 'Asia/Jakarta',
];
