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
