<?php

use App\Actions\Events\HideEvent;
use App\Actions\Registration\RegisterToEvent;
use App\Actions\Users\SuspendUser;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->withoutVite();
});

/*
|--------------------------------------------------------------------------
| 1. AKSES HANYA SUPERADMIN (Step 10.7)
|--------------------------------------------------------------------------
*/

it('denies guests, regular users, and panitia from accessing all superadmin moderation endpoints', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();
    $event = Event::factory()->published()->create(['organization_id' => $org->id]);
    $targetUser = User::factory()->umb()->create();

    $routes = [
        ['GET', '/admin'],
        ['GET', '/admin/acara'],
        ['POST', "/admin/acara/{$event->id}/sembunyikan"],
        ['POST', "/admin/acara/{$event->id}/tampilkan"],
        ['GET', '/admin/pengguna'],
        ['POST', "/admin/pengguna/{$targetUser->id}/suspend"],
        ['POST', "/admin/pengguna/{$targetUser->id}/aktifkan"],
        ['POST', "/admin/pengguna/{$targetUser->id}/koreksi-nim"],
        ['POST', "/admin/pengguna/{$targetUser->id}/rilis-nim"],
        ['GET', '/admin/organisasi'],
        ['POST', "/admin/organisasi/{$org->id}/suspend"],
        ['POST', "/admin/organisasi/{$org->id}/aktifkan"],
        ['GET', '/admin/master/fakultas'],
        ['GET', '/admin/master/prodi'],
        ['GET', '/admin/master/kategori'],
        ['GET', '/admin/log'],
        ['GET', '/admin/log/export'],
    ];

    // 1. Guest -> redirect to /login
    foreach ($routes as [$method, $uri]) {
        $response = $this->call($method, $uri);
        $response->assertRedirect('/login');
    }

    // 2. Regular user (Role::User) -> 403 Forbidden
    $user = User::factory()->umb()->create();
    foreach ($routes as [$method, $uri]) {
        $response = $this->actingAs($user)->call($method, $uri);
        $response->assertForbidden();
    }

    // 3. Panitia (Role::Admin) -> 403 Forbidden
    $panitia = User::factory()->umb()->admin()->create();
    foreach ($routes as [$method, $uri]) {
        $response = $this->actingAs($panitia)->call($method, $uri);
        $response->assertForbidden();
    }

    // 4. Suspended Superadmin -> 302/403 blocked by EnsureActive
    $suspendedSuperadmin = User::factory()->superadmin()->suspended()->create();
    foreach ($routes as [$method, $uri]) {
        $response = $this->actingAs($suspendedSuperadmin)->call($method, $uri);
        expect(in_array($response->getStatusCode(), [302, 403]))->toBeTrue();
    }

    // 5. Active Superadmin -> Allowed (200 OK)
    $adminGetRoutes = [
        '/admin',
        '/admin/acara',
        '/admin/pengguna',
        '/admin/organisasi',
        '/admin/master/fakultas',
        '/admin/master/prodi',
        '/admin/master/kategori',
        '/admin/log',
    ];
    foreach ($adminGetRoutes as $uri) {
        $this->actingAs($superadmin)->get($uri)->assertOk();
    }
});

/*
|--------------------------------------------------------------------------
| 2. EFEK EVENT DISEMBUNYIKAN SUPERADMIN (BR-15)
|--------------------------------------------------------------------------
*/

it('enforces BR-15: hidden event disappears from public catalog', function () {
    $org = Organization::factory()->create();

    $visibleEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'title' => 'Event Publik Terlihat',
        'hidden_at' => null,
    ]);

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'title' => 'Event Tersembunyi Superadmin',
        'hidden_at' => now(),
        'hidden_reason' => 'Pelanggaran ketentuan konten',
    ]);

    // Check visible scope in model
    $visibleList = Event::query()->visible()->pluck('id');
    expect($visibleList)->toContain($visibleEvent->id)
        ->not->toContain($hiddenEvent->id);

    // Public catalog view at /acara
    $response = $this->get('/acara');
    $response->assertOk()
        ->assertSee('Event Publik Terlihat')
        ->assertDontSee('Event Tersembunyi Superadmin');
});

it('enforces BR-15: public detail page returns 404 for hidden event but allows panitia preview', function () {
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Staff->value,
    ]);

    $student = User::factory()->umb()->create();

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'slug' => 'event-tersembunyi-rahasia',
        'hidden_at' => now(),
        'hidden_reason' => 'Investigasi laporan',
    ]);

    // Guest gets 404
    $this->get('/e/event-tersembunyi-rahasia')->assertNotFound();

    // Regular student gets 404
    $this->actingAs($student)->get('/e/event-tersembunyi-rahasia')->assertNotFound();

    // Panitia of the organization can view the preview
    $this->actingAs($panitia)->get('/e/event-tersembunyi-rahasia')->assertOk();
});

it('enforces BR-15: rejects new registrations for hidden event', function () {
    $org = Organization::factory()->create();
    $student = User::factory()->umb()->create();

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => now(),
        'hidden_reason' => 'Sedang dalam evaluasi kampus',
        'is_paid' => false,
    ]);

    // Attempting registration via Action throws RegistrationException
    $action = app(RegisterToEvent::class);

    expect(fn () => $action->handle($student, $hiddenEvent))
        ->toThrow(RegistrationException::class, 'Event ini sedang tidak tersedia.');

    // Attempting registration via HTTP controller is blocked with 404 (hidden from public)
    $response = $this->actingAs($student)->post("/e/{$hiddenEvent->slug}/daftar", [
        'consent' => true,
    ]);

    $response->assertNotFound();
});

it('enforces BR-15: existing registrations remain intact when event is hidden', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();
    $student = User::factory()->umb()->create();

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => null,
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $student->id,
    ]);

    // Superadmin hides the event
    app(HideEvent::class)->handle($event, $superadmin, 'Alasan penyembunyian acara');

    // Registration is NOT deleted or cancelled
    $registration->refresh();
    expect($registration->exists())->toBeTrue();
    expect($registration->status)->toBe(RegistrationStatus::Confirmed);
    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'event_id' => $event->id,
        'user_id' => $student->id,
    ]);
});

it('enforces BR-15: panitia sees warning banner with reason on event detail page', function () {
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Staff->value,
    ]);

    $hiddenReason = 'Poster melanggar hak cipta logo kampus.';

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => now(),
        'hidden_reason' => $hiddenReason,
    ]);

    // View on panitia preview / detail page
    $response = $this->actingAs($panitia)->get("/panitia/acara/{$hiddenEvent->id}/pratinjau");

    $response->assertOk()
        ->assertSee('Acara ini disembunyikan dari publik oleh Superadmin (BR-15)')
        ->assertSee($hiddenReason)
        ->assertSee('Tombol ubah dan publikasikan dinonaktifkan hingga Superadmin menampilkan kembali');
});

it('enforces BR-15: panitia cannot update or publish a hidden event', function () {
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Staff->value,
    ]);

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => now(),
        'hidden_reason' => 'Perlu revisi administrasi',
    ]);

    // Policy blocks update
    expect($panitia->can('update', $hiddenEvent))->toBeFalse();
    expect($panitia->can('publish', $hiddenEvent))->toBeFalse();
    expect($panitia->can('cancel', $hiddenEvent))->toBeFalse();

    // HTTP PUT to update event is forbidden
    $response = $this->actingAs($panitia)->put("/panitia/acara/{$hiddenEvent->id}/ubah", [
        'title' => 'Judul Baru Yang Dicoba Ubah',
    ]);
    $response->assertForbidden();
});

it('enforces BR-15: only superadmin can unhide event', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Staff->value,
    ]);

    $hiddenEvent = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'hidden_at' => now(),
        'hidden_reason' => 'Ditinjau Superadmin',
    ]);

    // Panitia cannot unhide
    $this->actingAs($panitia)->post("/admin/acara/{$hiddenEvent->id}/tampilkan")
        ->assertForbidden();

    // Superadmin unhides
    $response = $this->actingAs($superadmin)->post("/admin/acara/{$hiddenEvent->id}/tampilkan");
    $response->assertRedirect('/admin/acara');

    $hiddenEvent->refresh();
    expect($hiddenEvent->hidden_at)->toBeNull();
    expect($hiddenEvent->hidden_reason)->toBeNull();

    // Moderation log was recorded
    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'event.unhide',
        'target_type' => 'event',
        'target_id' => $hiddenEvent->id,
    ]);
});

/*
|--------------------------------------------------------------------------
| 3. EFEK AKUN SUSPEND (BR-16)
|--------------------------------------------------------------------------
*/

it('enforces BR-16: suspended user cannot login and receives suspension reason', function () {
    User::factory()->umb()->suspended()->create([
        'email' => 'mhs.suspend@mercubuana.ac.id',
        'password' => Hash::make('PasswordAman123'),
        'suspended_reason' => 'Penyalahgunaan data registrasi kegiatan.',
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => 'mhs.suspend@mercubuana.ac.id',
        'password' => 'PasswordAman123',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors([
        'email' => 'Akunmu ditangguhkan. Alasan: Penyalahgunaan data registrasi kegiatan. Hubungi admin untuk bantuan.',
    ]);

    $this->assertGuest();
});

it('enforces BR-16: active user session is terminated on next request if suspended', function () {
    $user = User::factory()->umb()->create([
        'status' => UserStatus::Active->value,
    ]);

    // User is logged in
    $this->actingAs($user);

    // Superadmin suspends the user
    $superadmin = User::factory()->superadmin()->create();
    app(SuspendUser::class)->handle($user, $superadmin, 'Melanggar ketentuan forum');

    $user->refresh();
    expect($user->isSuspended())->toBeTrue();

    // On next request to authenticated route, EnsureActive logs user out
    $response = $this->get('/tiket');

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('enforces BR-16: suspended user organization events are NOT automatically hidden', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();

    $owner = User::factory()->umb()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $owner->id,
    ]);

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'title' => 'Festival Komputer UMB',
        'hidden_at' => null,
    ]);

    // Superadmin suspends the owner
    app(SuspendUser::class)->handle($owner, $superadmin, 'Pelanggaran individu panitia');

    // Event is NOT automatically hidden (manual decision per BR-16)
    $event->refresh();
    expect($event->hidden_at)->toBeNull();
    expect($event->status)->toBe(EventStatus::Published);

    // Event is still visible in public catalog
    expect(Event::query()->visible()->whereKey($event->id)->exists())->toBeTrue();
});

it('enforces BR-16: existing registrations and tickets of suspended user remain intact', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();
    $student = User::factory()->umb()->create();

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $student->id,
        'ticket_code' => 'TIK-BR16-001',
    ]);

    // Superadmin suspends the student
    app(SuspendUser::class)->handle($student, $superadmin, 'Pelanggaran etika kampus');

    // Registration and ticket remain in database
    $registration->refresh();
    expect($registration->exists())->toBeTrue();
    expect($registration->ticket_code)->toBe('TIK-BR16-001');
    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'user_id' => $student->id,
        'ticket_code' => 'TIK-BR16-001',
    ]);
});
