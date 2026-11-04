<?php

return [
    'title' => 'Organisasi',
    'public_profile' => 'Profil Organisasi',
    'edit_profile' => 'Ubah Profil Organisasi',
    'edit_subtitle' => 'Perbarui identitas, kontak publik, dan logo organisasi.',
    'view_public' => 'Lihat profil publik',
    'updated_success' => 'Profil organisasi berhasil diperbarui.',

    'tabs' => [
        'upcoming' => 'Acara Mendatang',
        'past' => 'Arsip Acara',
    ],

    'empty' => [
        'upcoming_title' => 'Belum ada acara mendatang',
        'upcoming_desc' => 'Organisasi ini belum mempublikasikan acara baru dalam waktu dekat.',
        'past_title' => 'Belum ada arsip acara',
        'past_desc' => 'Belum ada acara yang telah selesai diselenggarakan oleh organisasi ini.',
    ],

    'fields' => [
        'name' => 'Nama Organisasi',
        'type' => 'Tipe Organisasi',
        'slug' => 'Tautan / Slug Publik',
        'faculty' => 'Fakultas',
        'study_program' => 'Program Studi',
        'description' => 'Deskripsi Singkat',
        'instagram' => 'Akun Instagram',
        'contact_email' => 'Email Kontak Publik',
        'logo' => 'Logo Organisasi',
    ],

    'members' => [
        'heading' => 'Anggota Organisasi',
        'subtitle' => 'Kelola staf yang dapat mengelola acara organisasi ini. Owner tidak bisa dihapus lewat alur ini.',
        'add_title' => 'Undang Staf',
        'add_hint' => 'Masukkan email akun yang sudah terdaftar di TemuKampus. Anggota baru otomatis menjadi panitia (admin) dan tercatat sebagai staf.',
        'email_label' => 'Email akun TemuKampus',
        'email_placeholder' => 'nama@example.test',
        'add_button' => 'Undang',
        'table_head_member' => 'Anggota',
        'table_head_role' => 'Peran',
        'table_head_since' => 'Bergabung sejak',
        'owner_label' => 'Owner',
        'staff_label' => 'Staf',
        'empty' => 'Organisasi ini belum memiliki anggota.',
        'remove' => 'Hapus',
        'remove_confirm' => 'Hapus anggota ini dari organisasi?',
        'back' => 'Kembali ke profil organisasi',
        'learn_more' => 'Kelola anggota',
    ],

    'member_added' => ':name ditambahkan sebagai staf organisasi.',
    'member_removed' => ':name dihapus dari organisasi.',

    'hints' => [
        'slug' => 'Slug tautan publik tidak dapat diubah sendiri demi kestabilan tautan yang telah dibagikan.',
        'type' => 'Tipe organisasi hanya dapat diubah oleh administrator TemuKampus.',
        'description' => 'Maksimal 1.000 karakter teks biasa.',
        'instagram' => 'Tulis tanpa tanda @ (contoh: bemfasilkom_umb).',
        'contact_email' => 'Email resmi yang ditampilkan di profil publik agar peserta dapat menghubungi panitia.',
        'logo' => 'Format JPG, PNG, atau WebP. Maks 1 MB, dimensi min 256x256 px. Otomatis dipotong persegi dan dikonversi ke WebP.',
    ],
];
