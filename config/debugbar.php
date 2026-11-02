<?php

/*
|--------------------------------------------------------------------------
| Override kecil untuk Debugbar
|--------------------------------------------------------------------------
|
| Halaman autentikasi dirancang pas satu layar tanpa gulir, sedangkan toolbar
| Debugbar menambahkan padding-bottom pada <body> yang memunculkan scrollbar.
| Di sini hanya kunci `except` yang ditimpa; kunci lain tetap memakai bawaan
| paket karena Laravel me-merge config ini dengan config vendor.
|
*/

return [
    /*
     * Toolbar cukup untuk halaman yang sedang dikembangkan (panel, profil, auth).
     * Halaman publik dibaca semua orang setiap saat — di sana Debugbar hanya
     * menambah biaya koleksi dan memperlambat TTFB beranda ±1,5 detik di dev,
     * tanpa ada manfaat debugging. Perbaiki daftar ini bila menggarap halaman ini.
     */
    'except' => [
        'telescope*',
        'horizon*',
        '_boost/browser-logs',
        'livewire-*/livewire.js',
        'login',
        'register',
        'forgot-password',
        'reset-password',
        'email/*',

        // Halaman publik: beranda, katalog, detail acara, organisasi, tiket, info.
        '/',
        'acara',
        'acara/*',
        'e/*',
        'organisasi',
        'organisasi/*',
        'o/*',
        'tiket',
        'tiket/*',
        'bantuan',
        'privasi',
        'syarat',
        'tentang',
        'panduan-penyelenggara',
    ],
];
