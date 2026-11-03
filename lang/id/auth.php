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
    'password_show_short' => 'Tampilkan',
    'password_hide_short' => 'Sembunyikan',
    'error_summary' => 'Ada yang perlu diperbaiki sebelum lanjut.',

    /*
    | Panel merek di sisi kiri halaman masuk & daftar.
    */
    'panel' => [
        'headline' => 'Satu akun untuk semua event kampus.',
        'body' => 'Isi data sekali. Daftar event berikutnya tinggal klik.',
        'ticket_label' => 'Tiket kamu',
    ],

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
        'title' => 'Masuk',
        'subtitle' => 'Lanjutkan mendaftar event kampus.',
        'email' => 'Email',
        'password' => 'Password',
        'remember' => 'Ingat saya',
        'forgot' => 'Lupa password?',
        'submit' => 'Masuk',
        'loading' => 'Memeriksa…',
        'no_account' => 'Belum punya akun?',
        'register_link' => 'Daftar',
        'help' => 'Akun ditangguhkan atau NIM bermasalah? Hubungi admin lewat halaman Bantuan.',
    ],

    'register' => [
        'title' => 'Buat akun',
        'subtitle' => 'Gratis, dan cukup sekali.',

        'account_type' => 'Jenis akun',
        'account_type_hint' => 'Pilih sesuai statusmu. Bisa diubah lewat admin kalau salah pilih.',
        'umb' => 'Mahasiswa UMB',
        'umb_hint' => 'NIM dipakai untuk mencocokkan program studi dan angkatan.',
        'external' => 'Peserta luar UMB',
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

        // V2.6: dua pintu masuk — peserta & perwakilan organisasi
        'peran' => 'Saya mendaftar sebagai',
        'peran_peserta' => 'Peserta',
        'peran_peserta_hint' => 'Ikut acara kampus dan simpan tiket.',
        'peran_penyelenggara' => 'Perwakilan ormawa',
        'peran_penyelenggara_hint' => 'Terbitkan acara untuk organisasi.',
        'organizer_notice' => 'Pengajuan organisasi ditinjau admin TemuKampus, biasanya 1–2 hari. Setelah disetujui, akun ini bisa menerbitkan acara dari panel panitia.',
        'organization_section' => 'Data organisasi',
        'organization_name' => 'Nama organisasi',
        'organization_name_placeholder' => 'Contoh: HIMA Teknik Informatika',
        'organization_type' => 'Jenis organisasi',
        'organization_type_placeholder' => 'Pilih jenis organisasi',
        'faculty' => 'Fakultas',
        'faculty_placeholder' => 'Pilih fakultas',
        'nim_optional' => 'NIM (opsional)',
        'nim_optional_hint' => 'Isi kalau kamu mahasiswa UMB — akun otomatis terhubung ke program studi.',
        'submit_organizer' => 'Daftarkan organisasi',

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
        'expiry_note' => 'Tautan berlaku 60 menit. Tidak terkirim? Cek folder spam atau tunggu sebentar sebelum mencoba lagi.',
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
        'security_note' => 'Password minimal 8 karakter, wajib memuat huruf dan angka. Setelah disimpan, kamu akan masuk kembali di perangkat ini.',
    ],

    'verify' => [
        'title' => 'Verifikasi emailmu',
        'subtitle' => 'Masukkan kode 6 angka yang kami kirim untuk mengaktifkan akunmu.',
        'notice' => 'Kami telah mengirimkan tautan verifikasi ke email kamu. Buka kotak masuk emailmu dan klik tautan tersebut untuk mengaktifkan akun secara penuh.',
        'check_spam' => 'Tidak menemukan email? Cek folder spam atau kirim ulang kode verifikasi.',
        'sent' => 'Tautan verifikasi baru sudah dikirim ke alamat email yang kamu daftarkan.',
        'resend_button' => 'Kirim ulang email verifikasi',
        'resend_loading' => 'Mengirim ulang…',
        'logout_button' => 'Keluar atau ganti akun',
        'banner' => 'Email kamu belum diverifikasi. Verifikasi emailmu untuk mendaftar acara dan mengajukan diri sebagai penyelenggara.',
        'banner_action' => 'Verifikasi sekarang',
        'success' => 'Email kamu berhasil diverifikasi. Selamat datang di TemuKampus!',

        // V2.4: verifikasi berbasis kode 6 angka
        'code_label' => 'Kode 6 angka',
        'code_placeholder' => 'Masukkan 6 angka',
        'code_sent_to' => 'Kode dikirim ke',
        'code_expiry_hint' => 'Kode berlaku 60 menit dan hanya bisa dipakai sekali.',
        'code_submit' => 'Verifikasi akun',
        'code_loading' => 'Memverifikasi…',
        'code_sent' => 'Kode verifikasi baru sudah dikirim ke emailmu.',
        'code_verified' => 'Email kamu berhasil diverifikasi. Selamat datang di TemuKampus!',
        'code_missing' => 'Belum ada kode terkirim. Kirim kode verifikasi dulu.',
        'code_expired' => 'Kode sudah kedaluwarsa. Kirim kode baru untuk mencoba lagi.',
        'code_invalid' => 'Kode yang kamu masukkan salah. Periksa kembali keenam angkanya.',
        'code_locked' => 'Terlalu banyak percobaan. Kirim kode baru untuk melanjutkan.',
        'code_resend' => 'Kirim ulang kode',
        'code_resend_loading' => 'Mengirim…',
        'code_cooldown' => 'Kirim ulang dalam :seconds detik',
        'code_fallback' => 'Atau klik tautan verifikasi di email yang sama.',
        'alternative' => 'Gunakan kode 6 angka atau tautan verifikasi yang ada di email — dua-duanya berlaku 60 menit.',
        'browse_note' => 'Sebelum verifikasi, kamu tetap bisa menjelajah event, tapi belum bisa mendaftar.',
    ],

];
