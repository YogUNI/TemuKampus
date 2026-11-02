<?php

namespace App\Enums;

enum AccountType: string
{
    case Umb = 'umb';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Umb => 'Mahasiswa UMB',
            self::External => 'Peserta luar UMB',
        };
    }

    public function isUmb(): bool
    {
        return $this === self::Umb;
    }
}
