<?php

namespace App\Support;

/**
 * Label Indonesia untuk aksi moderasi (kolom `moderation_logs.action`).
 * Tabel lengkap dengan filter + ekspor datang bersama halaman log (F-33);
 * dashboard superadmin (F-29) memakai pemetaan ini supaya labelnya satu sumber.
 */
final class ModerationAction
{
    /** @var array<string, string> */
    private const LABELS = [
        'event.hide' => 'Menyembunyikan acara',
        'event.unhide' => 'Menampilkan acara kembali',
        'user.suspend' => 'Menangguhkan akun',
        'user.unsuspend' => 'Mengaktifkan akun',
        'org.suspend' => 'Menangguhkan organisasi',
        'nim.correct' => 'Mengoreksi NIM',
        'application.approve' => 'Menyetujui pengajuan',
        'application.reject' => 'Menolak pengajuan',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }
}
