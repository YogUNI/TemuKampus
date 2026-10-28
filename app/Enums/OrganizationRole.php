<?php

namespace App\Enums;

enum OrganizationRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Staff => 'Staf',
        };
    }
}
