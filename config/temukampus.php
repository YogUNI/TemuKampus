<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Domain configuration
    |--------------------------------------------------------------------------
    |
    | Values from docs/02-ARCHITECTURE.md §16.2. Upload limits are in kilobytes
    | because Laravel's "max" validation rule works in kilobytes.
    |
    */

    /*
    | Cobalt-500 (DESIGN §2). Dipakai untuk <meta name="theme-color">, karena
    | atribut HTML tidak bisa memakai variabel CSS.
    */
    'brand_color' => '#2447f5',

    /*
    |--------------------------------------------------------------------------
    | Palet untuk email
    |--------------------------------------------------------------------------
    |
    | Klien email (Gmail, Outlook) membuang <style> dan variabel CSS, jadi warna
    | harus ditulis inline sebagai hex. Nilai di sini disalin dari token
    | resources/css/app.css supaya tetap satu sumber: view email memakai
    | config('temukampus.palette.*') dan tidak menyimpan hex sendiri.
    |
    */
    'palette' => [
        'paper' => '#f4f6fb',
        'surface' => '#ffffff',
        'cobalt' => '#2447f5',
        'cobalt_dark' => '#1a36d1',
        'cobalt_soft' => '#dce4fd',
        'signal' => '#ff7a2f',
        'signal_soft' => '#fff4ec',
        'ink' => '#12162b',
        'ink_muted' => '#5c6482',
        'ink_faint' => '#8189a3',
        'border' => '#e9ecf4',
    ],

    /*
    | Alamat bantuan yang tampil di halaman Bantuan, Privasi, dan Ketentuan.
    | Jangan hard-code di view supaya bisa diganti tanpa deploy ulang kode.
    */
    'support_email' => env('SUPPORT_EMAIL', 'halo@temukampus.test'),

    'support_reply_days' => 2,

    'proof_retention_days' => (int) env('PROOF_RETENTION_DAYS', 90),

    'max_proof_kb' => 4096,

    'max_poster_kb' => 3072,

    'must_verify_email' => true,

    'unique_code_max' => 999,

    'unique_code_ttl_minutes' => 120,

    'ticket_code_prefix' => 'TK',

    'unverified_prune_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | Seeding
    |--------------------------------------------------------------------------
    |
    | SuperadminSeeder reads these; never hard-code credentials in the seeder.
    |
    */

    'seed' => [
        'superadmin_email' => env('SEED_SUPERADMIN_EMAIL'),
        'superadmin_password' => env('SEED_SUPERADMIN_PASSWORD'),
    ],

];
