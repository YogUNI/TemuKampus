<?php

namespace App\Enums;

enum EventFormat: string
{
    case Offline = 'offline';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Offline => 'Tatap muka',
            self::Online => 'Daring',
            self::Hybrid => 'Hibrida',
        };
    }
}
