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
    'suspended' => 'Akunmu ditangguhkan. Alasan: :reason. Hubungi admin untuk bantuan.',
    'suspended_without_reason' => 'Akunmu ditangguhkan. Hubungi admin untuk bantuan.',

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

    'forgot' => [
        'title' => 'Atur ulang password',
        'subtitle' => 'Masukkan email akunmu. Kami akan mengirimkan tautan untuk membuat password baru.',
        'email' => 'Email',
        'submit' => 'Kirim tautan atur ulang',
        'loading' => 'Mengirim tautan…',
        'back_to_login' => 'Kembali ke halaman masuk',
    ],

    'reset' => [
        'title' => 'Buat password baru',
        'subtitle' => 'Pilih password baru yang aman untuk akun TemuKampus kamu.',
        'email' => 'Email',
        'password' => 'Password baru',
        'password_confirmation' => 'Ulangi password baru',
        'submit' => 'Simpan password baru',
        'loading' => 'Menyimpan…',
        'back_to_login' => 'Kembali ke halaman masuk',
    ],

    'verify' => [
        'title' => 'Verifikasi emailmu',
        'subtitle' => 'Satu langkah lagi untuk mulai mendaftar dan mengikuti berbagai acara kampus.',
        'notice' => 'Kami telah mengirimkan tautan verifikasi ke email kamu. Buka kotak masuk emailmu dan klik tautan tersebut untuk mengaktifkan akun secara penuh.',
        'check_spam' => 'Tidak menemukan email? Cek folder spam atau kirim ulang tautan verifikasi.',
        'sent' => 'Tautan verifikasi baru sudah dikirim ke alamat email yang kamu daftarkan.',
        'resend_button' => 'Kirim ulang email verifikasi',
        'resend_loading' => 'Mengirim ulang…',
        'logout_button' => 'Keluar atau ganti akun',
        'banner' => 'Email kamu belum diverifikasi. Verifikasi emailmu untuk mendaftar acara dan mengajukan diri sebagai penyelenggara.',
        'banner_action' => 'Verifikasi sekarang',
        'success' => 'Email kamu berhasil diverifikasi. Selamat datang di TemuKampus!',
    ],

];
