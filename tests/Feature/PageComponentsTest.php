<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Blade;

/*
|--------------------------------------------------------------------------
| x-event-card
|--------------------------------------------------------------------------
*/

it('renders an event card with price, quota and poster placeholder', function () {
    $event = Event::factory()->published()->paid(25_000)->create([
        'title' => 'Workshop UI/UX untuk Pemula',
        'quota' => 12,
    ]);
    $event->load('organization');
    $event->registrations_count = 10;

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)
        ->toContain('Workshop UI/UX untuk Pemula')
        ->toContain('Rp 25.000')
        ->toContain('Sisa 2')
        ->toContain('aspect-[4/5]')
        ->toContain('/e/'.$event->slug)
        ->toContain($event->organization->name);
});

it('marks a full event and hides the remaining-seat badge', function () {
    $event = Event::factory()->published()->free()->create(['quota' => 3]);
    $event->load('organization');
    $event->registrations_count = 3;

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('Penuh')
        ->toContain('Gratis')
        ->not->toContain('Sisa 0');
});

it('shows the SKP and restricted badges only when relevant', function () {
    $event = Event::factory()->published()->create([
        'skp_points' => 2,
        'audience' => Audience::Restricted,
    ]);
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('SKP 2')->toContain('Khusus');
});

it('adds the sticker shadow only to the featured card', function () {
    $event = Event::factory()->published()->create();
    $event->load('organization');

    $plain = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);
    $featured = Blade::render('<x-event-card :event="$event" :featured="true" />', ['event' => $event]);

    expect($plain)->not->toContain('shadow-sticker')
        ->and($featured)->toContain('shadow-sticker');
});

it('displays Ditutup when registration close date has passed', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
        'registration_close_at' => now()->subHour(),
    ]);
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('Ditutup');
});

it('displays Dibuka with date when registration open date is in the future', function () {
    $openAt = now()->addDays(5);
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(10),
        'end_at' => now()->addDays(10)->addHours(2),
        'registration_open_at' => $openAt,
    ]);
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('Dibuka '.$openAt->translatedFormat('j M'));
});

it('displays Selesai when the event has ended', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->subDays(2),
        'end_at' => now()->subDay(),
    ]);
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('Selesai');
});

it('displays Dibatalkan when the event status is cancelled', function () {
    $event = Event::factory()->cancelled()->create();
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('Dibatalkan');
});

it('displays Terdaftar when user registration is provided', function () {
    $event = Event::factory()->published()->create();
    $event->load('organization');
    $registration = Registration::factory()->confirmed()->create(['event_id' => $event->id]);

    $html = Blade::render('<x-event-card :event="$event" :registration="$registration" />', [
        'event' => $event,
        'registration' => $registration,
    ]);

    expect($html)->toContain('Terdaftar');
});

it('renders online and hybrid format badges and labels correctly', function () {
    $onlineEvent = Event::factory()->published()->create([
        'format' => EventFormat::Online,
    ]);
    $onlineEvent->load('organization');

    $hybridEvent = Event::factory()->published()->create([
        'format' => EventFormat::Hybrid,
        'location_name' => 'Auditorium Tower',
    ]);
    $hybridEvent->load('organization');

    $onlineHtml = Blade::render('<x-event-card :event="$event" />', ['event' => $onlineEvent]);
    $hybridHtml = Blade::render('<x-event-card :event="$event" />', ['event' => $hybridEvent]);

    expect($onlineHtml)->toContain('Online (Daring)')
        ->and($hybridHtml)->toContain('Auditorium Tower (Hybrid)');
});

it('renders actual poster image and alt text when poster path is present', function () {
    $event = Event::factory()->published()->create([
        'poster_path' => 'posters/2026/test_card_poster.webp',
        'title' => 'Webinar Keamanan Siber',
    ]);
    $event->load('organization');

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->toContain('posters/2026/test_card_poster.webp')
        ->toContain('alt="Poster Webinar Keamanan Siber"')
        ->toContain('object-cover');
});

it('handles unlimited quota without showing remaining or full badge', function () {
    $event = Event::factory()->published()->create([
        'quota' => null,
    ]);
    $event->load('organization');
    $event->registrations_count = 50;

    $html = Blade::render('<x-event-card :event="$event" />', ['event' => $event]);

    expect($html)->not->toContain('Penuh')
        ->not->toContain('Sisa');
});

/*
|--------------------------------------------------------------------------
| x-ticket & x-stamp
|--------------------------------------------------------------------------
*/

it('renders a perforated ticket with the status stamp', function () {
    $registration = Registration::factory()->confirmed()->create();
    $registration->load('event.organization');

    $html = Blade::render('<x-ticket :registration="$registration" />', ['registration' => $registration]);

    expect($html)
        ->toContain('ticket-shape')
        ->toContain('shadow-ticket')
        ->toContain('border-dashed')
        ->toContain('Kode tiket')
        ->toContain($registration->ticket_code)
        ->toContain('Terkonfirmasi')
        ->toContain('data-status="confirmed"');
});

it('stamps every registration status with its own label', function (RegistrationStatus $status, string $label) {
    $html = Blade::render('<x-stamp :status="$status" />', ['status' => $status]);

    expect($html)->toContain($label)->toContain('data-status="'.$status->value.'"');
})->with([
    [RegistrationStatus::PendingVerification, 'Menunggu verifikasi'],
    [RegistrationStatus::NeedsRevision, 'Perlu revisi'],
    [RegistrationStatus::Confirmed, 'Terkonfirmasi'],
    [RegistrationStatus::Rejected, 'Ditolak'],
    [RegistrationStatus::Cancelled, 'Dibatalkan'],
]);

/*
|--------------------------------------------------------------------------
| x-stepper & x-stat
|--------------------------------------------------------------------------
*/

it('marks the current step and ticks the finished ones', function () {
    $html = Blade::render(
        '<x-stepper :steps="$steps" :current="2" />',
        ['steps' => ['Terkirim', 'Diverifikasi', 'Terkonfirmasi', 'Hadir']],
    );

    expect($html)
        ->toContain('aria-current="step"')
        ->toContain('Terkonfirmasi')
        ->toContain('Hadir')
        ->toContain('<svg');
});

it('renders a statistic card with a tabular display number', function () {
    $html = Blade::render('<x-stat label="Pendaftaran aktif" value="264" hint="Dihitung terhadap kuota" icon="ticket" />');

    expect($html)
        ->toContain('Pendaftaran aktif')
        ->toContain('264')
        ->toContain('Dihitung terhadap kuota')
        ->toContain('tabular');
});

/*
|--------------------------------------------------------------------------
| x-table & x-td
|--------------------------------------------------------------------------
*/

it('renders a table that becomes cards on mobile', function () {
    $html = Blade::render(<<<'BLADE'
        <x-table :columns="[['label' => 'Peserta'], ['label' => 'Nominal', 'align' => 'right']]">
            <tr>
                <x-td label="Peserta">Raka Pratama</x-td>
                <x-td label="Nominal" align="right">Rp 25.137</x-td>
            </tr>
        </x-table>
    BLADE);

    expect($html)
        ->toContain('table-cards')
        ->toContain('data-label="Peserta"')
        ->toContain('data-label="Nominal"')
        ->toContain('text-right')
        ->toContain('Rp 25.137');
});

/*
|--------------------------------------------------------------------------
| x-tabs
|--------------------------------------------------------------------------
*/

it('renders an accessible tablist with panels', function () {
    $html = Blade::render(<<<'BLADE'
        <x-tabs :tabs="[['id' => 'semua', 'label' => 'Semua', 'count' => 300], ['id' => 'menunggu', 'label' => 'Menunggu', 'count' => 58]]" default="menunggu">
            <x-tabs.panel id="semua">Semua isi</x-tabs.panel>
            <x-tabs.panel id="menunggu">Isi menunggu</x-tabs.panel>
        </x-tabs>
    BLADE);

    expect($html)
        ->toContain('role="tablist"')
        ->toContain('role="tab"')
        ->toContain('role="tabpanel"')
        ->toContain('aria-controls="panel-semua"')
        ->toContain('aria-labelledby="tab-semua"')
        ->toContain("x-data=\"tabs('menunggu')\"")
        ->toContain('x-show="active === \'semua\'"')
        ->toContain('300');
});

/*
|--------------------------------------------------------------------------
| x-pagination
|--------------------------------------------------------------------------
*/

it('renders pagination with the current page marked', function () {
    $event = Event::factory()->create();

    foreach (range(1, 5) as $index) {
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
        ]);
    }

    $paginator = Registration::query()->paginate(2);

    $html = Blade::render('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

    expect($html)
        ->toContain('aria-label="Navigasi halaman"')
        ->toContain('aria-current="page"')
        ->toContain('Halaman 1 dari 3');
});

it('renders nothing when there is a single page', function () {
    $paginator = Registration::query()->paginate(10);

    $html = Blade::render('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

    expect(trim($html))->toBe('');
});

/*
|--------------------------------------------------------------------------
| x-chip, x-textarea, x-skeleton
|--------------------------------------------------------------------------
*/

it('renders chips as links or toggles with the right aria state', function () {
    $link = Blade::render('<x-chip href="/acara?harga=gratis" :active="true">Gratis</x-chip>');
    $toggle = Blade::render('<x-chip :active="false">Ber-SKP</x-chip>');

    expect($link)->toContain('aria-current="true"')
        ->and($link)->toContain('href="/acara?harga=gratis"')
        ->and($toggle)->toContain('aria-pressed="false"')
        ->and($toggle)->toContain('<button');
});

it('renders a textarea with label, hint and error wiring', function () {
    $html = Blade::render('<x-textarea label="Catatan" name="catatan" hint="Maksimal 500 karakter." error="Terlalu panjang." required />');

    expect($html)
        ->toContain('<textarea')
        ->toContain('name="catatan"')
        ->toContain('aria-describedby="catatan-hint catatan-error"')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-required="true"')
        ->toContain('Maksimal 500 karakter.')
        ->toContain('Terlalu panjang.');
});

it('renders skeleton lines hidden from assistive tech', function () {
    $html = Blade::render('<x-skeleton :lines="3" />');

    expect($html)->toContain('aria-hidden="true"')
        ->and(substr_count($html, 'skeleton'))->toBe(3);
});
