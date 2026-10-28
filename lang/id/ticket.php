<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tiket saya (F-21)
    |--------------------------------------------------------------------------
    */

    'title' => 'Tiket saya',
    'subtitle' => 'Semua pendaftaranmu ada di sini. Tunjukkan kode tiket saat masuk acara.',
    'tabs_label' => 'Kelompok tiket',

    'tabs' => [
        'akan-datang' => 'Akan datang',
        'menunggu' => 'Menunggu',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ],

    'revision' => 'Panitia minta bukti baru: :note',
    'revision_badge' => ':count perlu revisi',
    'revision_note' => 'Panitia minta bukti baru untuk pendaftaranmu.',
    'count_label' => ':count tiket',

    'empty' => [
        'akan-datang' => [
            'title' => 'Belum ada tiket yang akan datang',
            'body' => 'Cari event yang seru dulu. Tiket muncul di sini setelah panitia memverifikasi pendaftaranmu.',
        ],
        'menunggu' => [
            'title' => 'Tidak ada yang menunggu verifikasi',
            'body' => 'Pendaftaran yang masih diperiksa panitia akan muncul di sini.',
        ],
        'selesai' => [
            'title' => 'Belum ada acara yang selesai',
            'body' => 'Tiket acara yang sudah lewat tersimpan di sini, lengkap dengan riwayat statusnya.',
        ],
        'dibatalkan' => [
            'title' => 'Tidak ada pendaftaran yang dibatalkan',
            'body' => 'Pendaftaran yang kamu batalkan atau ditolak panitia akan tercatat di sini.',
        ],
    ],

    'browse' => 'Cari event',

    'detail_heading' => 'Tiket :title',

    'placeholder' => [
        'title' => 'Halaman tiket lengkap segera hadir',
        'body' => 'Stepper status, tombol gabung grup WhatsApp, dan pembatalan pendaftaran dibangun di fase pendaftaran (F-20).',
        'back' => 'Kembali ke tiket saya',
    ],

];
