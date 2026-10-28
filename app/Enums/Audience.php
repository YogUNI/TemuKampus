<?php

namespace App\Enums;

enum Audience: string
{
    case Public = 'public';
    case UmbOnly = 'umb_only';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Terbuka untuk umum',
            self::UmbOnly => 'Khusus mahasiswa UMB',
            self::Restricted => 'Terbatas',
        };
    }
}
