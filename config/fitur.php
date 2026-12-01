<?php

/*
|--------------------------------------------------------------------------
| Feature flag tampilan (mode sederhana untuk UMKM kecil)
|--------------------------------------------------------------------------
|
| Semua flag default false = tampilan sederhana. Kode, route, dan tabel fitur yang
| disembunyikan tetap ada; route-nya memakai middleware fitur:{nama} yang
| mengembalikan 404 selama flag false. Tidak ada toggle di UI: aktifkan lewat .env
| lalu jalankan `php artisan config:clear`.
|
*/

return [
    // Menu dan halaman Validasi Kas (rekonsiliasi uang laci). False: dashboard cukup menampilkan saldo kas.
    'validasi_kas' => (bool) env('FITUR_VALIDASI_KAS', false),

    // Stok opname bertahap draft → diajukan → disetujui. False: satu langkah, disimpan langsung final (khusus Administrator).
    'opname_approval' => (bool) env('FITUR_OPNAME_APPROVAL', false),

    // Menu "Kartu Stok" di sidebar. False: kartu stok dibuka lewat tombol di daftar Monitoring Stok.
    'kartu_stok_menu' => (bool) env('FITUR_KARTU_STOK_MENU', false),

    // Halaman riwayat dan detail AI Assistant. False: hanya halaman tanya-jawab.
    'ai_riwayat' => (bool) env('FITUR_AI_RIWAYAT', false),

    // Halaman kelola kategori pengeluaran. False: dropdown + tambah cepat di form pengeluaran.
    'kategori_pengeluaran_menu' => (bool) env('FITUR_KATEGORI_PENGELUARAN_MENU', false),

    // Daftar notifikasi stok minimum (lonceng + tandai dibaca). False: cukup badge jumlah stok menipis di header.
    'halaman_notifikasi' => (bool) env('FITUR_HALAMAN_NOTIFIKASI', false),

    // Menu Perhitungan HPP (hitung manual). False: HPP periodik dihitung otomatis saat laporan laba rugi dibuka.
    'hpp_manual' => (bool) env('FITUR_HPP_MANUAL', false),
];
