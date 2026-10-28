<?php

namespace App\Support;

use App\Enums\Audience;
use App\Models\Event;

/**
 * Kalimat syarat peserta (docs/05-FEATURE-SPECS-B.md F-17, BR-04).
 * Dipakai halaman detail dan pratinjau wizard event agar kalimatnya tunggal.
 */
final class EligibilitySummary
{
    public static function for(Event $event): string
    {
        return match ($event->audience) {
            Audience::Public => 'Terbuka untuk umum, termasuk peserta dari luar UMB.',
            Audience::UmbOnly => 'Khusus mahasiswa Universitas Mercu Buana.',
            Audience::Restricted => self::restricted($event),
        };
    }

    private static function restricted(Event $event): string
    {
        $targets = $event->studyPrograms
            ->pluck('name')
            ->merge($event->faculties->pluck('name'))
            ->unique()
            ->values();

        $parts = [];

        if ($targets->isNotEmpty()) {
            $parts[] = $targets->implode(', ');
        }

        $cohort = self::cohort($event);

        if ($cohort !== null) {
            $parts[] = $cohort;
        }

        if ($parts === []) {
            return 'Khusus mahasiswa Universitas Mercu Buana.';
        }

        return 'Khusus: '.implode(', ', $parts).'.';
    }

    private static function cohort(Event $event): ?string
    {
        $min = $event->cohort_min;
        $max = $event->cohort_max;

        if ($min === null && $max === null) {
            return null;
        }

        if ($min !== null && $max !== null) {
            return $min === $max ? 'angkatan '.$min : 'angkatan '.$min.'–'.$max;
        }

        return $min !== null ? 'angkatan '.$min.' ke atas' : 'angkatan '.$max.' ke bawah';
    }
}
