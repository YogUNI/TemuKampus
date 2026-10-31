<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| F-21 Tiket saya — pemetaan tab, urutan, isolasi data
|--------------------------------------------------------------------------
*/

function ticketFor(User $user, array $eventAttributes, callable $state): Registration
{
    $event = Event::factory()->published()->create($eventAttributes);

    return $state(Registration::factory()->for($user)->for($event))->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);
}

it('sends guests to the login page', function () {
    $this->get('/tiket')->assertRedirect('/login');
});

it('renders the four tabs with counts and marks the active one', function () {
    $user = User::factory()->create();

    ticketFor($user, ['start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(3)], fn ($f) => $f->confirmed());
    ticketFor($user, ['start_at' => now()->addDays(9), 'end_at' => now()->addDays(9)->addHours(3)], fn ($f) => $f->confirmed());
    ticketFor($user, ['start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHours(3)], fn ($f) => $f->pending());
    ticketFor($user, ['start_at' => now()->subDays(9), 'end_at' => now()->subDays(9)->addHours(3)], fn ($f) => $f->confirmed());
    ticketFor($user, ['start_at' => now()->addDays(4), 'end_at' => now()->addDays(4)->addHours(3)], fn ($f) => $f->cancelled());

    $this->withoutVite();

    $response = $this->actingAs($user)->get('/tiket')->assertOk();

    $response->assertSee('Tiket saya')
        ->assertSee('Akan datang')
        ->assertSee('Menunggu')
        ->assertSee('Selesai')
        ->assertSee('Dibatalkan')
        ->assertSee('aria-current="page"', false)
        ->assertSee('?tab=akan-datang', false)
        ->assertSee('?tab=menunggu', false)
        ->assertSee('?tab=selesai', false)
        ->assertSee('?tab=dibatalkan', false);
});

it('lists only confirmed registrations for events that have not ended', function () {
    $user = User::factory()->create();

    $upcoming = ticketFor($user, ['title' => 'Seminar Terdekat', 'start_at' => now()->addDays(2), 'end_at' => now()->addDays(2)->addHours(2)], fn ($f) => $f->confirmed());
    $waiting = ticketFor($user, ['title' => 'Masih Diperiksa', 'start_at' => now()->addDays(2), 'end_at' => now()->addDays(2)->addHours(2)], fn ($f) => $f->pending());
    $past = ticketFor($user, ['title' => 'Sudah Lewat', 'start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket')
        ->assertOk()
        ->assertSee($upcoming->event->title)
        ->assertDontSee($waiting->event->title)
        ->assertDontSee($past->event->title);
});

it('orders the upcoming tab by the nearest start time', function () {
    $user = User::factory()->create();

    ticketFor($user, ['title' => 'Acara Ketiga', 'start_at' => now()->addDays(9), 'end_at' => now()->addDays(9)->addHours(2)], fn ($f) => $f->confirmed());
    ticketFor($user, ['title' => 'Acara Pertama', 'start_at' => now()->addDays(1), 'end_at' => now()->addDays(1)->addHours(2)], fn ($f) => $f->confirmed());
    ticketFor($user, ['title' => 'Acara Kedua', 'start_at' => now()->addDays(4), 'end_at' => now()->addDays(4)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/tiket')->assertOk()->getContent();

    expect(strpos($html, 'Acara Pertama'))->toBeLessThan(strpos($html, 'Acara Kedua'))
        ->and(strpos($html, 'Acara Kedua'))->toBeLessThan(strpos($html, 'Acara Ketiga'));
});

it('shows pending and revision registrations in the waiting tab', function () {
    $user = User::factory()->create();

    $pending = ticketFor($user, ['title' => 'Menunggu Verifikasi', 'start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(2)], fn ($f) => $f->pending());
    $revision = ticketFor($user, ['title' => 'Perlu Revisi Bukti', 'start_at' => now()->addDays(6), 'end_at' => now()->addDays(6)->addHours(2)], fn ($f) => $f->needsRevision());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=menunggu')
        ->assertOk()
        ->assertSee($pending->event->title)
        ->assertSee($revision->event->title)
        ->assertSee('Perlu revisi')
        ->assertSee('bg-danger-100', false);
});

it('shows the committee note for a revision', function () {
    $user = User::factory()->create();

    $registration = ticketFor($user, ['start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(2)], fn ($f) => $f->needsRevision());

    // review_note tidak fillable; factory mengisinya lewat afterMaking, jadi
    // catatan khusus tes ditulis langsung.
    $registration->forceFill(['review_note' => 'Nominal transfer kurang Rp 5.000.'])->save();

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=menunggu')
        ->assertOk()
        ->assertSee('Panitia minta bukti baru: Nominal transfer kurang Rp 5.000.');
});

it('shows finished events in the selesai tab, newest first', function () {
    $user = User::factory()->create();

    ticketFor($user, ['title' => 'Acara Lama', 'start_at' => now()->subDays(30), 'end_at' => now()->subDays(30)->addHours(2)], fn ($f) => $f->confirmed());
    ticketFor($user, ['title' => 'Acara Baru Lewat', 'start_at' => now()->subDays(2), 'end_at' => now()->subDays(2)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/tiket?tab=selesai')->assertOk()->getContent();

    expect($html)->toContain('Acara Baru Lewat')
        ->and($html)->toContain('Acara Lama')
        ->and(strpos($html, 'Acara Baru Lewat'))->toBeLessThan(strpos($html, 'Acara Lama'));
});

it('shows cancelled and rejected registrations in the dibatalkan tab', function () {
    $user = User::factory()->create();

    $cancelled = ticketFor($user, ['title' => 'Dibatalkan Sendiri', 'start_at' => now()->addDays(4), 'end_at' => now()->addDays(4)->addHours(2)], fn ($f) => $f->cancelled());
    $rejected = ticketFor($user, ['title' => 'Ditolak Panitia', 'start_at' => now()->addDays(4), 'end_at' => now()->addDays(4)->addHours(2)], fn ($f) => $f->rejected());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=dibatalkan')
        ->assertOk()
        ->assertSee($cancelled->event->title)
        ->assertSee($rejected->event->title)
        ->assertSee('Dibatalkan')
        ->assertSee('Ditolak');
});

it('falls back to the first tab for an unknown tab value', function () {
    $user = User::factory()->create();

    ticketFor($user, ['title' => 'Acara Aktif', 'start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=ngawur')
        ->assertOk()
        ->assertSee('Acara Aktif');
});

it('never shows another participant registration', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    ticketFor($user, ['title' => 'Tiket Milikku', 'start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHours(2)], fn ($f) => $f->confirmed());
    ticketFor($other, ['title' => 'Tiket Orang Lain', 'start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket')
        ->assertOk()
        ->assertSee('Tiket Milikku')
        ->assertDontSee('Tiket Orang Lain');
});

it('shows a tab specific empty state with a call to action', function () {
    $user = User::factory()->create();

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket')
        ->assertOk()
        ->assertSee('Belum ada tiket yang akan datang')
        ->assertSee('Cari event');

    $this->actingAs($user)->get('/tiket?tab=menunggu')
        ->assertOk()
        ->assertSee('Tidak ada yang menunggu verifikasi');

    $this->actingAs($user)->get('/tiket?tab=selesai')
        ->assertOk()
        ->assertSee('Belum ada acara yang selesai');

    $this->actingAs($user)->get('/tiket?tab=dibatalkan')
        ->assertOk()
        ->assertSee('Tidak ada pendaftaran yang dibatalkan');
});

it('paginates ten tickets per page', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $index) {
        ticketFor($user, [
            'title' => 'Acara Nomor '.$index,
            'start_at' => now()->addDays($index),
            'end_at' => now()->addDays($index)->addHours(2),
        ], fn ($f) => $f->confirmed());
    }

    $this->withoutVite();

    $page = $this->actingAs($user)->get('/tiket')->assertOk();

    expect($page->viewData('registrations')->count())->toBe(10)
        ->and($page->viewData('registrations')->total())->toBe(12);

    $this->get('/tiket?page=2')
        ->assertOk()
        ->assertSee('Acara Nomor 11');
});

it('keeps the tab in the pagination links', function () {
    $user = User::factory()->create();

    foreach (range(1, 11) as $index) {
        ticketFor($user, [
            'start_at' => now()->addDays($index),
            'end_at' => now()->addDays($index)->addHours(2),
        ], fn ($f) => $f->confirmed());
    }

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=akan-datang')
        ->assertOk()
        ->assertSee('tab=akan-datang&amp;page=2', false);
});

it('opens a single ticket and refuses another user ticket', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $registration = ticketFor($user, ['title' => 'Acara Tiketku', 'start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHours(2)], fn ($f) => $f->confirmed());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket/'.$registration->ticket_code)
        ->assertOk()
        ->assertSee('Acara Tiketku')
        ->assertSee($registration->ticket_code);

    $this->actingAs($other)->get('/tiket/'.$registration->ticket_code)->assertNotFound();
});

it('keeps the demo login shortcut out of other environments', function () {
    $user = User::factory()->create();

    $this->get('/_dev/masuk/'.$user->id)->assertNotFound();
});

it('orders the waiting tab by newest created_at first', function () {
    $user = User::factory()->create();

    $first = ticketFor($user, ['title' => 'Pendaftaran Lama', 'start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(2)], fn ($f) => $f->pending());
    $first->forceFill(['created_at' => now()->subDays(3)])->save();

    $second = ticketFor($user, ['title' => 'Pendaftaran Baru', 'start_at' => now()->addDays(6), 'end_at' => now()->addDays(6)->addHours(2)], fn ($f) => $f->pending());
    $second->forceFill(['created_at' => now()->subHour()])->save();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/tiket?tab=menunggu')->assertOk()->getContent();

    expect(strpos($html, 'Pendaftaran Baru'))->toBeLessThan(strpos($html, 'Pendaftaran Lama'));
});

it('orders the dibatalkan tab by newest updated_at first', function () {
    $user = User::factory()->create();

    $first = ticketFor($user, ['title' => 'Batal Lama', 'start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(2)], fn ($f) => $f->cancelled());
    $first->forceFill(['updated_at' => now()->subDays(5)])->save();

    $second = ticketFor($user, ['title' => 'Batal Baru', 'start_at' => now()->addDays(6), 'end_at' => now()->addDays(6)->addHours(2)], fn ($f) => $f->rejected());
    $second->forceFill(['updated_at' => now()->subHour()])->save();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/tiket?tab=dibatalkan')->assertOk()->getContent();

    expect(strpos($html, 'Batal Baru'))->toBeLessThan(strpos($html, 'Batal Lama'));
});

it('displays perbaiki bukti action button for needs revision registration on waiting tab', function () {
    $user = User::factory()->create();

    $revision = ticketFor($user, ['title' => 'Perlu Koreksi Transfer', 'start_at' => now()->addDays(5), 'end_at' => now()->addDays(5)->addHours(2)], fn ($f) => $f->needsRevision());

    $this->withoutVite();

    $this->actingAs($user)->get('/tiket?tab=menunggu')
        ->assertOk()
        ->assertSee('Perbaiki Bukti')
        ->assertSee(route('tickets.show', $revision->ticket_code));
});
