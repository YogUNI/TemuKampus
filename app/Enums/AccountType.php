<?php

namespace App\Enums;

enum AccountType: string
{
    case Umb = 'umb';
    case External = 'external';
    case Organisasi = 'organisasi';

    public function label(): string
    {
        return match ($this) {
            self::Umb => 'Mahasiswa UMB',
            self::External => 'Peserta luar UMB',
            self::Organisasi => 'Perwakilan organisasi',
        };
    }

    public function isUmb(): bool
    {
        return $this === self::Umb;
    }
}
