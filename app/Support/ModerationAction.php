<?php

namespace App\Support;

/**
 * Label Indonesia untuk aksi moderasi (kolom `moderation_logs.action`).
 * Tabel lengkap dengan filter + ekspor datang bersama halaman log (F-33);
 * dashboard superadmin (F-29) dan log moderasi (F-33) memakai pemetaan ini.
 */
final class ModerationAction
{
    /** @var array<string, string> */
    private const LABELS = [
        'event.hide' => 'Menyembunyikan acara',
        'event.unhide' => 'Menampilkan acara kembali',
        'user.suspend' => 'Menangguhkan akun pengguna',
        'user.unsuspend' => 'Mengaktifkan akun pengguna',
        'organization.suspend' => 'Menangguhkan organisasi',
        'org.suspend' => 'Menangguhkan organisasi',
        'organization.unsuspend' => 'Mengaktifkan organisasi',
        'nim.correct' => 'Mengoreksi NIM pengguna',
        'nim.release' => 'Merilis NIM pengguna',
        'application.approve' => 'Menyetujui pengajuan organisasi',
        'organizer_application.approve' => 'Menyetujui pengajuan organisasi',
        'application.reject' => 'Menolak pengajuan organisasi',
        'organizer_application.reject' => 'Menolak pengajuan organisasi',
        'faculty.create' => 'Menambahkan fakultas',
        'faculty.update' => 'Memperbarui fakultas',
        'faculty.delete' => 'Menghapus fakultas',
        'study_program.create' => 'Menambahkan program studi',
        'study_program.update' => 'Memperbarui program studi',
        'study_program.delete' => 'Menghapus program studi',
        'category.create' => 'Menambahkan kategori acara',
        'category.update' => 'Memperbarui kategori acara',
        'category.delete' => 'Menghapus kategori acara',
    ];

    /**
     * Dapatkan label bahasa Indonesia untuk aksi moderasi.
     */
    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? ucfirst(str_replace('.', ' ', $action));
    }

    /**
     * Dapatkan tone warna badge untuk aksi moderasi.
     */
    public static function tone(string $action): string
    {
        return match ($action) {
            'event.hide',
            'user.suspend',
            'org.suspend',
            'organization.suspend',
            'application.reject',
            'organizer_application.reject',
            'faculty.delete',
            'study_program.delete',
            'category.delete' => 'danger',

            'event.unhide',
            'user.unsuspend',
            'organization.unsuspend',
            'application.approve',
            'organizer_application.approve',
            'faculty.create',
            'study_program.create',
            'category.create' => 'mint',

            'nim.correct',
            'nim.release',
            'faculty.update',
            'study_program.update',
            'category.update' => 'cobalt',

            default => 'neutral',
        };
    }

    /**
     * Dapatkan label jenis target dalam bahasa Indonesia.
     */
    public static function targetTypeLabel(string $type): string
    {
        return match ($type) {
            'event' => 'Acara',
            'user' => 'Pengguna',
            'organization' => 'Organisasi',
            'organizer_application' => 'Pengajuan Organisasi',
            'faculty' => 'Fakultas',
            'study_program' => 'Program Studi',
            'category' => 'Kategori Acara',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    /**
     * Seluruh daftar aksi untuk filter.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::LABELS;
    }
}
