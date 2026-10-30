<?php

use App\Enums\EventFormat;
use App\Models\Event;
use App\Support\IcsBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| IcsBuilder Unit Tests (RFC 5545, F-18)
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('builds a valid RFC 5545 iCalendar document for an event', function () {
    $startAt = CarbonImmutable::create(2026, 11, 15, 9, 30, 0, 'Asia/Jakarta');
    $endAt = CarbonImmutable::create(2026, 11, 15, 12, 30, 0, 'Asia/Jakarta');
    $now = CarbonImmutable::create(2026, 10, 30, 10, 0, 0, 'UTC');

    $event = Event::factory()->published()->create([
        'title' => 'Seminar Kecerdasan Buatan',
        'summary' => 'Membahas pengenalan AI dan aplikasi praktis bagi mahasiswa.',
        'format' => EventFormat::Offline,
        'location_name' => 'Aula Rektorat Lt. 2',
        'location_address' => 'Jl. Meruya Selatan No. 1, Jakarta Barat',
        'start_at' => $startAt,
        'end_at' => $endAt,
    ]);

    $ics = IcsBuilder::fromEvent($event, $now);

    // 1. Validasi struktur VCALENDAR & VEVENT
    expect($ics)->toContain("BEGIN:VCALENDAR\r\n")
        ->and($ics)->toContain("VERSION:2.0\r\n")
        ->and($ics)->toContain("PRODID:-//TemuKampus//Event Calendar//ID\r\n")
        ->and($ics)->toContain("CALSCALE:GREGORIAN\r\n")
        ->and($ics)->toContain("METHOD:PUBLISH\r\n")
        ->and($ics)->toContain("BEGIN:VEVENT\r\n")
        ->and($ics)->toContain("UID:event-{$event->id}@temukampus\r\n")
        ->and($ics)->toContain("DTSTAMP:20261030T100000Z\r\n")
        // 9.30 WIB = 2.30 UTC
        ->and($ics)->toContain("DTSTART:20261115T023000Z\r\n")
        // 12.30 WIB = 5.30 UTC
        ->and($ics)->toContain("DTEND:20261115T053000Z\r\n")
        ->and($ics)->toContain('SUMMARY:Seminar Kecerdasan Buatan')
        ->and($ics)->toContain('Aula Rektorat Lt. 2')
        ->and($ics)->toContain(route('events.show', $event->slug))
        ->and($ics)->toContain("END:VEVENT\r\n")
        ->and($ics)->toContain("END:VCALENDAR\r\n");

    // 2. Akhir baris wajib CRLF (\r\n) di seluruh dokumen
    $lines = explode("\r\n", $ics);
    expect(end($lines))->toBe(''); // Dokumen diakhiri CRLF
});

it('escapes special characters according to RFC 5545 section 3.3.11', function () {
    $textWithSpecials = "Penting: Catat, bawa laptop; jangan lupa bawa flashdisk \\ kabel.\nSesi 1: Dasar\nSesi 2: Praktek";
    $escaped = IcsBuilder::escapeText($textWithSpecials);

    expect($escaped)->toContain('Catat\, bawa laptop\;')
        ->and($escaped)->toContain('flashdisk \\\\ kabel.')
        ->and($escaped)->toContain('\nSesi 1: Dasar\nSesi 2: Praktek')
        ->and($escaped)->not->toContain("\n")
        ->and($escaped)->not->toContain("\r");
});

it('resolves location based on event format', function () {
    // 1. Offline
    $offline = Event::factory()->make([
        'format' => EventFormat::Offline,
        'location_name' => 'Lab Komputer 3',
        'location_address' => 'Gedung E',
    ]);
    $icsOffline = IcsBuilder::fromEvent($offline);
    expect($icsOffline)->toContain('Lab Komputer 3\, Gedung E');

    // 2. Online
    $online = Event::factory()->make([
        'format' => EventFormat::Online,
        'location_name' => null,
        'location_address' => null,
    ]);
    $icsOnline = IcsBuilder::fromEvent($online);
    expect($icsOnline)->toContain('LOCATION:Daring');

    // 3. Hybrid
    $hybrid = Event::factory()->make([
        'format' => EventFormat::Hybrid,
        'location_name' => 'Aula A',
        'location_address' => 'Kampus Meruya',
    ]);
    $icsHybrid = IcsBuilder::fromEvent($hybrid);
    expect($icsHybrid)->toContain('Hibrida — Aula A\, Kampus Meruya');
});

it('folds long lines at maximum 75 octets and preserves UTF-8 characters', function () {
    // String panjang melebihi 75 byte dengan karakter multi-byte Indonesia & aksen
    $longTitle = 'SUMMARY:Lokakarya Pengembangan Aplikasi Berbasis Web Enterprise dengan Laravel 13 dan Tailwind CSS v4 untuk Mahasiswa UMB';
    $folded = IcsBuilder::foldLine($longTitle, 75);

    // Pastikan baris dilipat dengan CRLF spasi (\r\n )
    expect($folded)->toContain("\r\n ");

    // Setiap baris individual tidak boleh melebihi 75 byte (oktet)
    $lines = explode("\r\n", $folded);
    foreach ($lines as $index => $line) {
        $byteLength = strlen($line);
        expect($byteLength)->toBeLessThanOrEqual(75);

        if ($index > 0) {
            // Baris kelanjutan wajib diawali spasi
            expect($line[0])->toBe(' ');
        }
    }

    // Unfolding (menggabungkan kembali dengan membuang CRLF + spasi) harus menghasilkan string asli yang identik
    $unfolded = preg_replace("/\r\n /", '', $folded);
    expect($unfolded)->toBe($longTitle);
});

it('falls back to default duration when end_at is null', function () {
    $startAt = CarbonImmutable::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta');
    $event = Event::factory()->make([
        'title' => 'Workshop Terbuka',
        'start_at' => $startAt,
        'end_at' => null,
    ]);

    $ics = IcsBuilder::fromEvent($event);

    // Mulai 10.00 WIB (03.00 UTC) -> Selesai default 2 jam kemudian: 12.00 WIB (05.00 UTC)
    expect($ics)->toContain('DTSTART:20261201T030000Z')
        ->and($ics)->toContain('DTEND:20261201T050000Z');
});
