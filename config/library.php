<?php

// Aturan sirkulasi perpustakaan. Semua angka bisa diubah lewat environment
// tanpa mengubah kode; nominal dalam rupiah (bilangan bulat).
return [
    // Zona waktu perpustakaan untuk menghitung hari kalender keterlambatan.
    'timezone' => env('LIBRARY_TIMEZONE', 'Asia/Jakarta'),

    // Lama pinjam buku fisik.
    'loan_days' => (int) env('LIBRARY_LOAN_DAYS', 7),

    // Denda keterlambatan per hari kalender lewat tenggat.
    'fine_per_day' => (int) env('LIBRARY_FINE_PER_DAY', 1000),

    // Biaya penggantian bila buku dinyatakan hilang (ditambah denda terlambat).
    'lost_book_fee' => (int) env('LIBRARY_LOST_BOOK_FEE', 50000),

    // Berapa hari buku disimpan untuk pemesan pertama setelah buku kembali.
    'hold_days' => (int) env('LIBRARY_HOLD_DAYS', 3),

    // Batas reservasi aktif (menunggu + siap diambil) per anggota.
    'max_active_reservations' => (int) env('LIBRARY_MAX_RESERVATIONS', 3),

    // Berapa kali satu pinjaman boleh diperpanjang (tiap kali menambah loan_days).
    'max_renewals' => (int) env('LIBRARY_MAX_RENEWALS', 1),

    // Kirim salinan notifikasi ke email anggota (butuh MAIL_* terisi).
    'mail_notifications' => (bool) env('LIBRARY_MAIL_NOTIFICATIONS', false),
];
