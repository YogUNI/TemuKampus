<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa Autentikasi
    |--------------------------------------------------------------------------
    */

    'failed' => 'Email atau password yang kamu masukkan salah.',
    'password' => 'Password yang kamu masukkan salah.',
    'throttle' => 'Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.',

    'email_placeholder' => 'nama@example.com',
    'password_show' => 'Tampilkan password',
    'password_hide' => 'Sembunyikan password',
    'error_summary' => 'Ada yang perlu diperbaiki sebelum lanjut.',

    /*
    |--------------------------------------------------------------------------
    | Teks halaman masuk & daftar (F-01, F-02)
    |--------------------------------------------------------------------------
    */

    'switch' => [
        'label' => 'Pilih halaman',
        'login' => 'Masuk',
        'register' => 'Daftar',
    ],

    'login' => [
        'title' => 'Masuk ke TemuKampus',
        'subtitle' => 'Pakai email dan password akunmu untuk lanjut.',
        'email' => 'Email',
        'password' => 'Password',
        'remember' => 'Ingat saya di perangkat ini',
        'forgot' => 'Lupa password?',
        'submit' => 'Masuk',
        'loading' => 'Memeriksa…',
        'no_account' => 'Belum punya akun?',
        'register_link' => 'Daftar sekarang',
        'help' => 'Akun ditangguhkan atau NIM bermasalah? Hubungi admin lewat halaman Bantuan.',
    ],

    'register' => [
        'title' => 'Buat akun TemuKampus',
        'subtitle' => 'Cukup sekali daftar untuk semua acara kampus.',

        'account_type' => 'Jenis akun',
        'account_type_hint' => 'Pilih sesuai statusmu. Bisa diubah lewat admin kalau salah pilih.',
        'umb' => 'Mahasiswa UMB',
        'umb_hint' => 'NIM dipakai untuk mencocokkan program studi dan angkatan.',
        'external' => 'Umum',
        'external_hint' => 'Untuk peserta dari luar UMB yang ikut acara terbuka.',

        'name' => 'Nama lengkap',
        'name_placeholder' => 'Sesuai KTM, tanpa gelar',
        'email' => 'Email',
        'email_hint' => 'Email kampus atau pribadi. Tautan verifikasi dikirim ke sini.',
        'nim' => 'NIM',
        'nim_hint' => '11 digit, tanpa spasi atau tanda hubung.',
        'institution' => 'Asal institusi',
        'institution_placeholder' => 'Universitas, sekolah, atau komunitas',
        'phone' => 'Nomor WhatsApp',
        'phone_optional' => 'Opsional sekarang, wajib sebelum mendaftar acara.',
        'phone_placeholder' => '0812xxxxxxx',
        'password' => 'Password',
        'password_confirmation' => 'Ulangi password',
        'password_hint' => 'Minimal 8 karakter, harus ada huruf dan angka.',
        'rule_length' => 'Minimal 8 karakter',
        'rule_letter' => 'Ada huruf',
        'rule_number' => 'Ada angka',
        'terms' => 'Saya setuju dengan :terms dan :privacy.',
        'terms_link' => 'Syarat penggunaan',
        'privacy_link' => 'Kebijakan privasi',
        'submit' => 'Buat akun',
        'loading' => 'Membuat akun…',
        'have_account' => 'Sudah punya akun?',
        'login_link' => 'Masuk',

        'nim_unknown' => 'Program studi belum dikenali, tidak apa-apa. Admin akan meninjau.',
        'nim_future' => 'Angkatan tidak boleh melebihi tahun ini.',
        'nim_preview' => ':program, angkatan :year',
    ],

];
