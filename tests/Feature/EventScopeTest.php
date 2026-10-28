<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use Carbon\CarbonImmutable;

it('returns only published events from the published scope', function () {
    makeEvent([], EventStatus::Draft);
    $published = makeEvent([], EventStatus::Published);
    makeEvent([], EventStatus::Cancelled);

    expect(Event::published()->pluck('id')->all())->toBe([$published->id]);
});

it('excludes hidden and draft events from the visible scope', function () {
    $visible = makeEvent([], EventStatus::Published);
    makeEvent([], EventStatus::Draft);

    $hidden = makeEvent([], EventStatus::Published);
    $hidden->hidden_at = now();
    $hidden->save();

    expect(Event::visible()->pluck('id')->all())->toBe([$visible->id]);
});

it('separates upcoming, ongoing and past events', function () {
    $upcoming = makeEvent([
        'start_at' => now()->addWeek(),
        'end_at' => now()->addWeek()->addHours(3),
    ]);
    $ongoing = makeEvent([
        'start_at' => now()->subHour(),
        'end_at' => now()->addHour(),
    ]);
    makeEvent([
        'start_at' => now()->subWeek(),
        'end_at' => now()->subWeek()->addHours(3),
    ]);

    expect(Event::upcoming()->pluck('id')->all())->toBe([$upcoming->id])
        ->and(Event::ongoing()->pluck('id')->all())->toBe([$ongoing->id]);
});

it('searches title and summary', function () {
    $byTitle = makeEvent(['title' => 'Seminar Kecerdasan Artifisial']);
    $bySummary = makeEvent(['title' => 'Workshop Desain', 'summary' => 'Belajar Figma dari nol']);
    makeEvent(['title' => 'Lomba Debat Bahasa Indonesia']);

    expect(Event::search('kecerdasan')->pluck('id')->all())->toBe([$byTitle->id])
        ->and(Event::search('figma')->pluck('id')->all())->toBe([$bySummary->id])
        ->and(Event::search('')->count())->toBe(3)
        ->and(Event::search('   ')->count())->toBe(3);
});

it('treats percent and underscore literally when searching', function () {
    $discount = makeEvent(['title' => 'Diskon 100% untuk mahasiswa']);
    makeEvent(['title' => 'Kelas Fotografi Kampus']);

    expect(Event::search('%')->pluck('id')->all())->toBe([$discount->id])
        ->and(Event::search('_')->count())->toBe(0);
});

it('hides soft deleted events but keeps them recoverable', function () {
    $event = makeEvent();
    $event->delete();

    expect(Event::count())->toBe(0)
        ->and(Event::withTrashed()->count())->toBe(1);
});

it('counts only active registrations against the quota', function () {
    $event = makeEvent(['quota' => 3]);

    makeRegistration($event, makeUser(), RegistrationStatus::Confirmed);
    makeRegistration($event, makeUser(), RegistrationStatus::PendingVerification);
    makeRegistration($event, makeUser(), RegistrationStatus::NeedsRevision);
    makeRegistration($event, makeUser(), RegistrationStatus::Rejected);
    makeRegistration($event, makeUser(), RegistrationStatus::Cancelled);

    expect($event->registrationsCount)->toBe(3)
        ->and($event->registrations()->count())->toBe(5);
});

it('reuses a preloaded registrations count instead of querying again', function () {
    $event = makeEvent(['quota' => 5]);
    makeRegistration($event, makeUser(), RegistrationStatus::Confirmed);
    makeRegistration($event, makeUser(), RegistrationStatus::Cancelled);

    $counted = Event::withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
        ->findOrFail($event->id);

    expect($counted->registrationsCount)->toBe(1);
});

it('decides registrability from status, visibility and the registration window', function () {
    $now = CarbonImmutable::parse('2026-11-05 10:00:00');

    $open = makeEvent([
        'start_at' => '2026-11-10 09:00:00',
        'end_at' => '2026-11-10 12:00:00',
        'registration_open_at' => '2026-11-01 08:00:00',
        'registration_close_at' => '2026-11-09 23:59:00',
    ], EventStatus::Published);

    $draft = makeEvent([
        'start_at' => '2026-11-10 09:00:00',
        'end_at' => '2026-11-10 12:00:00',
    ], EventStatus::Draft);

    $hidden = makeEvent([
        'start_at' => '2026-11-10 09:00:00',
        'end_at' => '2026-11-10 12:00:00',
    ], EventStatus::Published);
    $hidden->hidden_at = CarbonImmutable::parse('2026-11-02 00:00:00');
    $hidden->save();

    $notYetOpen = makeEvent([
        'start_at' => '2026-11-20 09:00:00',
        'end_at' => '2026-11-20 12:00:00',
        'registration_open_at' => '2026-11-15 00:00:00',
    ], EventStatus::Published);

    $alreadyClosed = makeEvent([
        'start_at' => '2026-11-20 09:00:00',
        'end_at' => '2026-11-20 12:00:00',
        'registration_open_at' => '2026-10-01 00:00:00',
        'registration_close_at' => '2026-11-04 23:59:00',
    ], EventStatus::Published);

    $ended = makeEvent([
        'start_at' => '2026-11-01 09:00:00',
        'end_at' => '2026-11-01 12:00:00',
        'registration_close_at' => '2026-11-10 00:00:00',
    ], EventStatus::Published);

    expect($open->isRegistrable($now))->toBeTrue()
        ->and($draft->isRegistrable($now))->toBeFalse()
        ->and($hidden->isRegistrable($now))->toBeFalse()
        ->and($notYetOpen->isRegistrable($now))->toBeFalse()
        ->and($alreadyClosed->isRegistrable($now))->toBeFalse()
        ->and($ended->isRegistrable($now))->toBeFalse();
});

it('falls back to published_at and start_at for the registration window', function () {
    $event = makeEvent([
        'start_at' => '2026-11-10 09:00:00',
        'end_at' => '2026-11-10 12:00:00',
    ], EventStatus::Published);
    $event->published_at = CarbonImmutable::parse('2026-11-01 08:00:00');
    $event->save();

    expect($event->registrationOpensAt()->toDateTimeString())->toBe('2026-11-01 08:00:00')
        ->and($event->registrationClosesAt()->toDateTimeString())->toBe('2026-11-10 09:00:00')
        ->and($event->isRegistrable(CarbonImmutable::parse('2026-11-05 10:00:00')))->toBeTrue()
        // default tutup = start_at, jadi 5 menit setelah acara mulai sudah tidak bisa daftar
        ->and($event->isRegistrable(CarbonImmutable::parse('2026-11-10 09:05:00')))->toBeFalse();
});

it('keeps registration open during an ongoing event when the close time is explicit', function () {
    $event = makeEvent([
        'start_at' => '2026-11-10 09:00:00',
        'end_at' => '2026-11-12 17:00:00',
        'registration_close_at' => '2026-11-11 23:59:00',
    ], EventStatus::Published);

    expect($event->hasEnded(CarbonImmutable::parse('2026-11-11 10:00:00')))->toBeFalse()
        ->and($event->isRegistrable(CarbonImmutable::parse('2026-11-11 10:00:00')))->toBeTrue()
        ->and($event->hasEnded(CarbonImmutable::parse('2026-11-13 00:00:00')))->toBeTrue();
});
