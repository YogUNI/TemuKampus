<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Notifications\EventHiddenNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withoutVite();
});

it('denies guests, regular users, and panitia from accessing admin event moderation', function () {
    $guestRes = $this->get('/admin/acara');
    $guestRes->assertRedirect('/login');

    $user = User::factory()->umb()->create();
    $userRes = $this->actingAs($user)->get('/admin/acara');
    $userRes->assertForbidden();

    $panitia = User::factory()->umb()->admin()->create();
    $panitiaRes = $this->actingAs($panitia)->get('/admin/acara');
    $panitiaRes->assertForbidden();
});

it('renders the event moderation index for superadmin with statistics and list', function () {
    $superadmin = User::factory()->superadmin()->create();

    $org = Organization::factory()->create(['name' => 'BEM Fasilkom']);
    $category = Category::factory()->create(['name' => 'Seminar']);

    $publishedEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'category_id' => $category->id,
        'title' => 'Seminar Kecerdasan Buatan',
    ]);

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'category_id' => $category->id,
        'title' => 'Acara Ilegal Tanpa Izin',
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Melanggar ketentuan kampus dan izin belum ada.',
    ]);

    // Acara draf tanpa start_at dan tanpa kategori
    Event::factory()->draft()->create([
        'organization_id' => $org->id,
        'category_id' => null,
        'title' => 'Acara Draf Belum Ada Jadwal',
        'start_at' => null,
        'end_at' => null,
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/acara');

    $response->assertOk()
        ->assertSee('Moderasi Acara')
        ->assertSee('Total Acara')
        ->assertSee('Tersembunyi')
        ->assertSee('Seminar Kecerdasan Buatan')
        ->assertSee('Acara Ilegal Tanpa Izin')
        ->assertSee('Melanggar ketentuan kampus dan izin belum ada.')
        ->assertSee('Acara Draf Belum Ada Jadwal')
        ->assertSee('Belum diatur')
        ->assertSee('BEM Fasilkom');
});

it('filters events by search query, status, and visibility', function () {
    $superadmin = User::factory()->superadmin()->create();

    $orgA = Organization::factory()->create(['name' => 'HIMATIKA UMB']);
    $orgB = Organization::factory()->create(['name' => 'UKM Musik']);

    $eventA = Event::factory()->published()->create([
        'organization_id' => $orgA->id,
        'title' => 'Workshop Laravel 13',
    ]);

    $eventB = Event::factory()->published()->create([
        'organization_id' => $orgB->id,
        'title' => 'Konser Musik Kampus',
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Izin panggung belum disetujui fakultas.',
    ]);

    $eventC = Event::factory()->draft()->create([
        'organization_id' => $orgA->id,
        'title' => 'Draf Rapat Anggota HIMATIKA',
    ]);

    // Test search by title
    $this->actingAs($superadmin)
        ->get('/admin/acara?q=Laravel')
        ->assertOk()
        ->assertSee('Workshop Laravel 13')
        ->assertDontSee('Konser Musik Kampus');

    // Test search by organization name
    $this->actingAs($superadmin)
        ->get('/admin/acara?q=Musik')
        ->assertOk()
        ->assertSee('Konser Musik Kampus')
        ->assertDontSee('Workshop Laravel 13');

    // Test visibility filter: only hidden
    $this->actingAs($superadmin)
        ->get('/admin/acara?visibility=hidden')
        ->assertOk()
        ->assertSee('Konser Musik Kampus')
        ->assertDontSee('Workshop Laravel 13')
        ->assertDontSee('Draf Rapat Anggota HIMATIKA');

    // Test visibility filter: only visible
    $this->actingAs($superadmin)
        ->get('/admin/acara?visibility=visible')
        ->assertOk()
        ->assertSee('Workshop Laravel 13')
        ->assertSee('Draf Rapat Anggota HIMATIKA')
        ->assertDontSee('Konser Musik Kampus');

    // Test status filter: only draft
    $this->actingAs($superadmin)
        ->get('/admin/acara?status=draft')
        ->assertOk()
        ->assertSee('Draf Rapat Anggota HIMATIKA')
        ->assertDontSee('Workshop Laravel 13')
        ->assertDontSee('Konser Musik Kampus');
});

it('allows superadmin to hide an event, logging action and notifying organization owners', function () {
    Notification::fake();

    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();

    $owner = User::factory()->umb()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $owner->id,
    ]);

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'title' => 'Webinar Penting Mahasiswa',
        'hidden_at' => null,
        'hidden_by' => null,
        'hidden_reason' => null,
    ]);

    $reason = 'Informasi acara terindikasi penipuan pendaftaran dan sedang ditindaklanjuti.';

    $response = $this->actingAs($superadmin)->post("/admin/acara/{$event->id}/sembunyikan", [
        'reason' => $reason,
    ]);

    $response->assertRedirect('/admin/acara');
    $response->assertSessionHas('status', 'Event disembunyikan.');

    $event->refresh();
    expect($event->hidden_at)->not->toBeNull();
    expect($event->hidden_by)->toBe($superadmin->id);
    expect($event->hidden_reason)->toBe($reason);

    // Verify ModerationLog entry
    $log = ModerationLog::query()
        ->where('action', 'event.hide')
        ->where('target_id', $event->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->reason)->toBe($reason);
    expect($log->meta['event_title'])->toBe($event->title);
    expect($log->meta['organization_id'])->toBe($org->id);

    // Verify notification was dispatched to owner
    Notification::assertSentTo($owner, EventHiddenNotification::class, function ($notification) use ($event, $reason) {
        return $notification->event->id === $event->id && $notification->reason === $reason;
    });
});

it('validates reason when hiding an event', function () {
    $superadmin = User::factory()->superadmin()->create();
    $event = Event::factory()->published()->create();

    // Required
    $this->actingAs($superadmin)
        ->post("/admin/acara/{$event->id}/sembunyikan", ['reason' => ''])
        ->assertSessionHasErrors('reason');

    // Min 10 chars
    $this->actingAs($superadmin)
        ->post("/admin/acara/{$event->id}/sembunyikan", ['reason' => 'Pendek'])
        ->assertSessionHasErrors('reason');

    // Max 500 chars
    $this->actingAs($superadmin)
        ->post("/admin/acara/{$event->id}/sembunyikan", ['reason' => str_repeat('a', 501)])
        ->assertSessionHasErrors('reason');
});

it('forbids hiding an event that is already hidden', function () {
    $superadmin = User::factory()->superadmin()->create();
    $event = Event::factory()->published()->create([
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Sudah disembunyikan sebelumnya.',
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/acara/{$event->id}/sembunyikan", [
        'reason' => 'Coba sembunyikan lagi untuk kedua kali.',
    ]);

    $response->assertForbidden();
});

it('allows superadmin to unhide an event, clearing hidden attributes and logging action', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'title' => 'Workshop Coding Berizin',
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Alasan lama sebelum dipulihkan.',
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/acara/{$event->id}/tampilkan");

    $response->assertRedirect('/admin/acara');
    $response->assertSessionHas('status', 'Event ditampilkan kembali.');

    $event->refresh();
    expect($event->hidden_at)->toBeNull();
    expect($event->hidden_by)->toBeNull();
    expect($event->hidden_reason)->toBeNull();

    // Verify ModerationLog entry
    $log = ModerationLog::query()
        ->where('action', 'event.unhide')
        ->where('target_id', $event->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->meta['event_title'])->toBe($event->title);
    expect($log->meta['organization_id'])->toBe($org->id);
});

it('forbids unhiding an event that is not currently hidden', function () {
    $superadmin = User::factory()->superadmin()->create();
    $event = Event::factory()->published()->create([
        'hidden_at' => null,
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/acara/{$event->id}/tampilkan");

    $response->assertForbidden();
});

it('returns 404 for public visitors when event is hidden (BR-15)', function () {
    $superadmin = User::factory()->superadmin()->create();
    $event = Event::factory()->published()->create([
        'slug' => 'event-rahasia-moderasi',
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Melanggar aturan publikasi.',
    ]);

    // Public detail page
    $this->get('/e/event-rahasia-moderasi')->assertNotFound();

    // Unhide event
    $this->actingAs($superadmin)->post("/admin/acara/{$event->id}/tampilkan");

    // Public detail page is accessible again
    $this->get('/e/event-rahasia-moderasi')->assertOk();
});

it('displays the hidden warning banner with reason on panitia event preview', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();

    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->staff()->create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
    ]);

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => now(),
        'hidden_by' => $superadmin->id,
        'hidden_reason' => 'Alasan penting dari superadmin untuk panitia.',
    ]);

    $this->actingAs($panitia)
        ->get("/panitia/acara/{$event->id}/pratinjau")
        ->assertOk()
        ->assertSee('Acara ini disembunyikan dari publik oleh Superadmin (BR-15).')
        ->assertSee('Alasan penting dari superadmin untuk panitia.');
});
