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
    ],
];
