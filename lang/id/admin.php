<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Panel superadmin — ringkasan (F-29)
    |--------------------------------------------------------------------------
    */

    'dashboard' => [
        'context' => 'Superadmin',
        'title' => 'Ringkasan',
        'as_of' => 'Data per :date WIB',
        'cache_note' => 'Angka diperbarui otomatis setiap 60 detik.',
        'system' => 'Sistem',
        'by_actor' => 'oleh :name',

        'cards' => [
            'users' => 'Pengguna',
            'users_hint' => '+:count dalam 7 hari terakhir',
            'organizations' => 'Organisasi aktif',
            'organizations_hint' => 'Tidak termasuk yang ditangguhkan',
            'events' => 'Event terbit mendatang',
            'events_hint' => 'Terbit, tidak disembunyikan, belum berakhir',
            'applications' => 'Pengajuan menunggu',
            'applications_hint' => 'Perlu ditinjau',
            'registrations' => 'pendaftaran dalam 30 hari terakhir',
        ],

        'panels' => [
            'applications' => 'Pengajuan terbaru',
            'applications_empty' => 'Tidak ada pengajuan yang menunggu.',
            'applications_empty_hint' => 'Pengajuan penyelenggara baru akan muncul di sini.',
            'applications_all' => 'Lihat semua pengajuan',
            'review' => 'Tinjau',
            'activity' => 'Aktivitas terbaru',
            'activity_empty' => 'Belum ada aktivitas moderasi.',
            'activity_empty_hint' => 'Sembunyikan acara atau tangguhkan akun untuk melihat catatannya di sini.',
            'activity_all' => 'Lihat semua log moderasi',
            'unknown' => 'Akun dengan prodi tak dikenal',
            'unknown_hint' => 'NIM terisi tetapi tidak cocok dengan program studi mana pun. Koreksi NIM lewat halaman pengguna.',
            'unknown_empty' => 'Semua NIM dikenali sistem.',
            'unknown_all' => 'Buka daftar pengguna',
        ],

        'target' => [
            'event' => 'Acara',
            'user' => 'Akun',
            'organization' => 'Organisasi',
            'application' => 'Pengajuan',
        ],
    ],

];
