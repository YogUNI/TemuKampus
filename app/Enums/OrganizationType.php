<?php

namespace App\Enums;

enum OrganizationType: string
{
    case BemUniversitas = 'bem_universitas';
    case Dpm = 'dpm';
    case BemFakultas = 'bem_fakultas';
    case Hima = 'hima';
    case Ukm = 'ukm';
    case Ukk = 'ukk';
    case Kampus = 'kampus';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::BemUniversitas => 'BEM Universitas',
            self::Dpm => 'DPM',
            self::BemFakultas => 'BEM Fakultas',
            self::Hima => 'Himpunan Mahasiswa',
            self::Ukm => 'UKM',
            self::Ukk => 'UKK',
            self::Kampus => 'Kampus',
            self::Lainnya => 'Lainnya',
        };
    }
}
