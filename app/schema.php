<?php
/**
 * Susunan "tabel" database. Setiap tabel = satu tab di Google Sheet "Database Website EduSupport".
 * Baris pertama setiap tab berisi nama kolom di bawah ini. Jangan ubah nama kolom langsung di Sheet.
 * Kolom baru boleh ditambahkan di sini; tombol "Periksa database" di Admin → Setup akan melengkapinya.
 */
return [
    'Buku' => [
        'id', 'slug', 'judul', 'penulis', 'isbn', 'jumlah_halaman', 'harga', 'kategori', 'sinopsis',
        'ukuran_buku', 'kover_drive_id', 'kover_lokal', 'tampil_toko', 'tampil_terbaru', 'dibuat', 'diubah',
    ],
    'Naskah' => [
        'resi', 'tanggal_kirim', 'nama', 'email', 'whatsapp', 'alamat', 'judul', 'penulis', 'paket',
        'file_naskah_id', 'file_ide_kover_id', 'file_surat_id', 'tahap', 'status', 'catatan_admin', 'diubah', 'folder_drive_id',
    ],
    'Riwayat_Resi' => [
        'resi', 'tahap', 'status', 'catatan', 'waktu', 'admin',
    ],
    'Artikel' => [
        'id', 'slug', 'judul', 'label', 'tanggal_terbit', 'ringkasan', 'isi', 'sampul_drive_id', 'sampul_lokal',
        'status', 'tampil_beranda', 'dibuat', 'diubah',
    ],
    'Halaman' => [
        'id', 'slug', 'judul', 'jenis', 'isi', 'tanya_jawab', 'status', 'menu_atas', 'urutan', 'dibuat', 'diubah',
    ],
    'Kategori' => [
        'nama', 'urutan',
    ],
    'Pengaturan' => [
        'kunci', 'nilai', 'keterangan',
    ],
    'Log' => [
        'waktu', 'admin', 'aksi', 'detail',
    ],
];
