<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\EligibilityChecker;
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

it('searches organization name as well as title and summary', function () {
    $orgRobo = makeOrganization(['name' => 'UKM Robotika Mercu']);
    $orgMusik = makeOrganization(['name' => 'UKM Paduan Suara']);
    $event = makeEvent(['organization_id' => $orgRobo->id, 'title' => 'Tech Gathering']);
    $other = makeEvent(['organization_id' => $orgMusik->id, 'title' => 'Music Fest']);

    expect(Event::search('Robotika')->pluck('id')->all())->toBe([$event->id])
        ->and(Event::search('Gathering')->pluck('id')->all())->toBe([$event->id])
        ->and(Event::search('Paduan Suara')->pluck('id')->all())->toBe([$other->id]);
});

it('truncates search term exceeding 80 characters safely', function () {
    $longTerm = str_repeat('a', 100);
    expect(Event::search($longTerm)->count())->toBe(0);
});

it('filters free and paid events', function () {
    $free = makeEvent(['is_paid' => false, 'price' => 0]);
    $paid = makeEvent(['is_paid' => true, 'price' => 25000]);

    expect(Event::freeOnly()->pluck('id')->all())->toBe([$free->id])
        ->and(Event::paidOnly()->pluck('id')->all())->toBe([$paid->id]);
});

it('filters events with SKP points', function () {
    $withSkp = makeEvent(['skp_points' => 2]);
    $noSkp = makeEvent(['skp_points' => null]);
    $zeroSkp = makeEvent(['skp_points' => 0]);

    expect(Event::withSkp()->pluck('id')->all())->toBe([$withSkp->id]);
});

it('filters events by category via model, id, or slug', function () {
    $catA = Category::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi-'.uniqid()]);
    $catB = Category::factory()->create(['name' => 'Seni Budaya', 'slug' => 'seni-budaya-'.uniqid()]);

    $eventA = makeEvent(['category_id' => $catA->id]);
    $eventB = makeEvent(['category_id' => $catB->id]);

    expect(Event::inCategory($catA)->pluck('id')->all())->toBe([$eventA->id])
        ->and(Event::inCategory($catA->id)->pluck('id')->all())->toBe([$eventA->id])
        ->and(Event::inCategory((string) $catA->id)->pluck('id')->all())->toBe([$eventA->id])
        ->and(Event::inCategory($catA->slug)->pluck('id')->all())->toBe([$eventA->id])
        ->and(Event::inCategory($catB->slug)->pluck('id')->all())->toBe([$eventB->id]);
});

it('filters events by format via enum or string', function () {
    $offline = makeEvent(['format' => EventFormat::Offline]);
    $online = makeEvent(['format' => EventFormat::Online]);
    $hybrid = makeEvent(['format' => EventFormat::Hybrid]);

    expect(Event::format(EventFormat::Offline)->pluck('id')->all())->toBe([$offline->id])
        ->and(Event::format('offline')->pluck('id')->all())->toBe([$offline->id])
        ->and(Event::format(EventFormat::Online)->pluck('id')->all())->toBe([$online->id])
        ->and(Event::format('online')->pluck('id')->all())->toBe([$online->id])
        ->and(Event::format(EventFormat::Hybrid)->pluck('id')->all())->toBe([$hybrid->id])
        ->and(Event::format('hybrid')->pluck('id')->all())->toBe([$hybrid->id]);
});

it('filters events by organization via model, id, or slug', function () {
    $org1 = makeOrganization(['slug' => 'bem-fasilkom-'.uniqid()]);
    $org2 = makeOrganization(['slug' => 'hima-ti-'.uniqid()]);

    $event1 = makeEvent(['organization_id' => $org1->id]);
    $event2 = makeEvent(['organization_id' => $org2->id]);

    expect(Event::ofOrganization($org1)->pluck('id')->all())->toBe([$event1->id])
        ->and(Event::ofOrganization($org1->id)->pluck('id')->all())->toBe([$event1->id])
        ->and(Event::ofOrganization((string) $org1->id)->pluck('id')->all())->toBe([$event1->id])
        ->and(Event::ofOrganization($org1->slug)->pluck('id')->all())->toBe([$event1->id])
        ->and(Event::ofOrganization($org2->slug)->pluck('id')->all())->toBe([$event2->id]);
});

it('filters events by period including overlapping ones', function () {
    $today = now('Asia/Jakarta');

    $eventToday = makeEvent([
        'start_at' => $today->copy()->startOfDay()->addHours(10),
        'end_at' => $today->copy()->startOfDay()->addHours(14),
    ]);

    $eventNextWeek = makeEvent([
        'start_at' => $today->copy()->addWeeks(2)->startOfDay(),
        'end_at' => $today->copy()->addWeeks(2)->addHours(4),
    ]);

    expect(Event::period('hari-ini')->pluck('id')->all())->toContain($eventToday->id)
        ->and(Event::period('hari-ini')->pluck('id')->all())->not->toContain($eventNextWeek->id);

    // Rentang kustom
    $rangeStart = $today->copy()->addDays(10)->format('Y-m-d');
    $rangeEnd = $today->copy()->addDays(20)->format('Y-m-d');

    expect(Event::period('rentang', $rangeStart, $rangeEnd)->pluck('id')->all())->toContain($eventNextWeek->id)
        ->and(Event::period('rentang', $rangeStart, $rangeEnd)->pluck('id')->all())->not->toContain($eventToday->id);
});

it('separates active/upcoming events from archived events', function () {
    $upcoming = makeEvent([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
    ]);

    $ongoing = makeEvent([
        'start_at' => now()->subHours(2),
        'end_at' => now()->addHours(2),
    ]);

    $past = makeEvent([
        'start_at' => now()->subDays(5),
        'end_at' => now()->subDays(5)->addHours(2),
    ]);

    $active = Event::activeOrUpcoming()->pluck('id')->all();
    expect($active)->toContain($upcoming->id)
        ->and($active)->toContain($ongoing->id)
        ->and($active)->not->toContain($past->id);

    $archived = Event::archived()->pluck('id')->all();
    expect($archived)->toContain($past->id)
        ->and($archived)->not->toContain($upcoming->id)
        ->and($archived)->not->toContain($ongoing->id);
});

it('orders events by closest start_at or newest published_at', function () {
    $e1 = makeEvent(['start_at' => now()->addDays(10)]);
    $e1->published_at = now()->subDays(1);
    $e1->save();

    $e2 = makeEvent(['start_at' => now()->addDays(2)]);
    $e2->published_at = now()->subDays(5);
    $e2->save();

    $closestIds = Event::whereIn('id', [$e1->id, $e2->id])->orderByClosest()->pluck('id')->all();
    expect($closestIds)->toBe([$e2->id, $e1->id]);

    $newestIds = Event::whereIn('id', [$e1->id, $e2->id])->orderByNewest()->pluck('id')->all();
    expect($newestIds)->toBe([$e1->id, $e2->id]);
});

it('matches EligibilityChecker results for all audience types and demographics', function () {
    $checker = app(EligibilityChecker::class);

    $facultyFasilkom = Faculty::factory()->create(['name' => 'Fasilkom']);
    $facultyTeknik = Faculty::factory()->create(['name' => 'Teknik']);

    $prodiTi = StudyProgram::factory()->create(['name' => 'Informatika', 'faculty_id' => $facultyFasilkom->id]);
    $prodiSi = StudyProgram::factory()->create(['name' => 'Sistem Informasi', 'faculty_id' => $facultyFasilkom->id]);
    $prodiSipil = StudyProgram::factory()->create(['name' => 'Teknik Sipil', 'faculty_id' => $facultyTeknik->id]);

    // Berbagai user
    $userUmbTi2024 = User::factory()->umb(2024)->create(['study_program_id' => $prodiTi->id, 'cohort_year' => 2024]);
    $userUmbTi2021 = User::factory()->umb(2021)->create(['study_program_id' => $prodiTi->id, 'cohort_year' => 2021]);
    $userUmbSipil2024 = User::factory()->umb(2024)->create(['study_program_id' => $prodiSipil->id, 'cohort_year' => 2024]);
    $userExternal = User::factory()->external()->create();
    $userUnknownProdi = User::factory()->umb(2024)->create(['study_program_id' => null, 'cohort_year' => 2024]);

    // Berbagai events
    $pubEvent = makeEvent(['audience' => Audience::Public]);
    $umbEvent = makeEvent(['audience' => Audience::UmbOnly]);
    $restrictedEvent = makeEvent([
        'audience' => Audience::Restricted,
        'cohort_min' => 2022,
        'cohort_max' => 2025,
    ]);
    $restrictedEvent->faculties()->attach($facultyFasilkom->id);

    $testCases = [
        [$pubEvent, $userUmbTi2024],
        [$pubEvent, $userExternal],
        [$umbEvent, $userUmbTi2024],
        [$umbEvent, $userExternal],
        [$restrictedEvent, $userUmbTi2024],    // Fasilkom + angkatan 2024 (2022-2025) -> Lolos
        [$restrictedEvent, $userUmbTi2021],    // Fasilkom tapi angkatan 2021 (< 2022) -> Tolak
        [$restrictedEvent, $userUmbSipil2024], // Teknik Sipil (bukan Fasilkom) -> Tolak
        [$restrictedEvent, $userExternal],     // Eksternal -> Tolak
        [$restrictedEvent, $userUnknownProdi], // Prodi tak dikenal -> Tolak
    ];

    foreach ($testCases as [$event, $user]) {
        $checkerResult = $checker->check($user, $event)->ok;
        $scopeResult = Event::query()->whereKey($event->id)->eligibleFor($user)->exists();

        expect($scopeResult)->toBe($checkerResult, "Mismatch for user #{$user->id} on event #{$event->id}");
    }
});
