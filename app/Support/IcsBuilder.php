<?php

namespace App\Support;

use App\Enums\EventFormat;
use App\Models\Event;
use Carbon\CarbonInterface;

/**
 * Pembuat dokumen iCalendar (.ics) berstandar RFC 5545 (F-18, FR-CAT).
 */
class IcsBuilder
{
    /**
     * Bangun konten berkas .ics dari satu Event.
     */
    public static function fromEvent(Event $event, ?CarbonInterface $timestamp = null): string
    {
        return (new self)->build($event, $timestamp);
    }

    /**
     * Bangun dokumen iCalendar lengkap berstandar RFC 5545.
     */
    public function build(Event $event, ?CarbonInterface $timestamp = null): string
    {
        $now = $timestamp ?? now();
        $dtstamp = $now->copy()->setTimezone('UTC')->format('Ymd\THis\Z');

        $startAt = $event->start_at;
        $endAt = $event->end_at ?? ($startAt ? $startAt->copy()->addHours(2) : null);

        $dtstart = $startAt ? $startAt->copy()->setTimezone('UTC')->format('Ymd\THis\Z') : $dtstamp;
        $dtend = $endAt ? $endAt->copy()->setTimezone('UTC')->format('Ymd\THis\Z') : $dtstart;

        $canonicalUrl = route('events.show', $event->slug);

        $uid = "event-{$event->id}@temukampus";

        $summary = self::escapeText((string) $event->title);

        $descriptionParts = [];
        if (filled($event->summary)) {
            $descriptionParts[] = trim((string) $event->summary);
        }
        $descriptionParts[] = 'Daftar di: '.$canonicalUrl;
        $description = self::escapeText(implode("\n\n", $descriptionParts));

        $locationText = $this->resolveLocation($event);
        $location = self::escapeText($locationText);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//TemuKampus//Event Calendar//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$dtstamp,
            'DTSTART:'.$dtstart,
            'DTEND:'.$dtend,
            'SUMMARY:'.$summary,
            'DESCRIPTION:'.$description,
            'LOCATION:'.$location,
            'URL:'.$canonicalUrl,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $foldedLines = array_map(fn (string $line): string => self::foldLine($line), $lines);

        return implode("\r\n", $foldedLines)."\r\n";
    }

    /**
     * Resolusi teks lokasi sesuai format acara (Offline, Online, Hybrid).
     */
    protected function resolveLocation(Event $event): string
    {
        return match ($event->format) {
            EventFormat::Online => 'Daring',
            EventFormat::Hybrid => filled($event->location_name)
                ? 'Hibrida — '.trim($event->location_name.($event->location_address ? ', '.$event->location_address : ''))
                : 'Hibrida',
            default => trim(($event->location_name ?: 'TemuKampus').($event->location_address ? ', '.$event->location_address : '')),
        };
    }

    /**
     * Escape karakter khusus teks sesuai RFC 5545 §3.3.11:
     * Backslash (\), semicolon (;), comma (,), dan baris baru (\n).
     */
    public static function escapeText(string $text): string
    {
        // 1. Backslash duluan agar tidak meng-escape backslash hasil escape berikutnya
        $escaped = str_replace('\\', '\\\\', $text);

        // 2. Semicolon & comma
        $escaped = str_replace(';', '\;', $escaped);
        $escaped = str_replace(',', '\,', $escaped);

        // 3. Newlines (CRLF, CR, LF) menjadi literal \n
        $escaped = str_replace(["\r\n", "\r", "\n"], '\n', $escaped);

        return $escaped;
    }

    /**
     * Lipat baris (line folding) jika melebihi 75 oktet (byte) sesuai RFC 5545 §3.1.
     * Baris kelanjutan diawali dengan spasi tunggal ("\r\n ").
     * Multi-byte UTF-8 safe (tidak memotong di tengah byte karakter multi-byte).
     */
    public static function foldLine(string $line, int $maxBytes = 75): string
    {
        if (strlen($line) <= $maxBytes) {
            return $line;
        }

        $folded = '';
        $remaining = $line;
        $isFirst = true;

        while (strlen($remaining) > 0) {
            $limit = $isFirst ? $maxBytes : ($maxBytes - 1);

            if (strlen($remaining) <= $limit) {
                $folded .= ($isFirst ? '' : "\r\n ").$remaining;
                break;
            }

            // Potong pada batas byte yang aman (jangan memotong di tengah byte multi-byte UTF-8)
            $cutLength = $limit;
            while ($cutLength > 0 && (ord($remaining[$cutLength]) & 0xC0) === 0x80) {
                $cutLength--;
            }

            if ($cutLength === 0) {
                $cutLength = $limit;
            }

            $chunk = substr($remaining, 0, $cutLength);
            $remaining = substr($remaining, $cutLength);

            $folded .= ($isFirst ? '' : "\r\n ").$chunk;
            $isFirst = false;
        }

        return $folded;
    }
}
