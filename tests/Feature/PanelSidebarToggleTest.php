<?php

use App\Enums\OrganizationRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

it('renders desktop sidebar toggle button, sticky non-scrolling layout, and cobalt styling in superadmin panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    $response = $this->actingAs($superadmin)->get('/admin');

    $response->assertOk()
        ->assertSee('toggleSidebar()', false)
        ->assertSee('bg-cobalt-600', false)
        ->assertSee('sticky top-0 h-dvh', false)
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false)
        ->assertSee("sidebarOpen ? 'bg-ink-900 hover:bg-black' : 'bg-cobalt-500 hover:bg-cobalt-600'", false)
        ->assertSee('x-show="!sidebarOpen"', false);
});

it('renders desktop sidebar toggle button, white profile card, and sticky layout in panitia panel', function () {
    $user = User::factory()->umb()->admin()->create();
    $org = Organization::factory()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $response = $this->actingAs($user)->get('/panitia');

    $response->assertOk()
        ->assertSee('toggleSidebar()', false)
        ->assertSee('bg-cobalt-600', false)
        ->assertSee('sticky top-0 h-dvh', false)
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false)
        ->assertSee("sidebarOpen ? 'bg-ink-900 hover:bg-black' : 'bg-cobalt-500 hover:bg-cobalt-600'", false)
        ->assertSee('rounded-[12px] bg-white', false)
        ->assertSee('text-cobalt-600', false)
        ->assertSee('x-show="!sidebarOpen"', false);
});

it('marks only Verifikasi active on verification page without activating Acara saya', function () {
    $user = User::factory()->umb()->admin()->create();
    $org = Organization::factory()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $org->id]);
    Registration::factory()->for($event)->pending()->create();

    $response = $this->actingAs($user)->get(route('organizer.verification.index', $event));

    $response->assertOk();

    // Verifikasi harus memuat aria-current="page"
    $response->assertSee('aria-current="page"', false);

    // Di menu sidebar, 'Acara saya' tidak boleh aktif, dan 'Verifikasi' harus aktif
    $content = $response->getContent();
    expect($content)->not->toMatch('/href="[^"]*\/panitia\/acara"\s+aria-current="page"/');
    expect($content)->toMatch('/href="[^"]*\/panitia\/verifikasi"\s+aria-current="page"/');
});

it('renders /panitia/verifikasi hub with events list', function () {
    $user = User::factory()->umb()->admin()->create();
    $org = Organization::factory()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $eventA = Event::factory()->published()->paid(50000)->create(['organization_id' => $org->id, 'created_at' => now()->subDay()]);
    $eventB = Event::factory()->published()->paid(50000)->create(['organization_id' => $org->id, 'created_at' => now()]);
    Registration::factory()->for($eventB)->pending()->create();

    $response = $this->actingAs($user)->get(route('organizer.verification.hub'));

    $response->assertOk()
        ->assertSee('Verifikasi Pembayaran')
        ->assertSee($eventB->title)
        ->assertSee(route('organizer.verification.index', $eventB));
});

it('provides functional verification link and badge on Acara saya page', function () {
    $user = User::factory()->umb()->admin()->create();
    $org = Organization::factory()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $org->id]);
    Registration::factory()->for($event)->pending()->create();

    $response = $this->actingAs($user)->get(route('organizer.events.index'));

    $response->assertOk();
    $content = $response->getContent();

    // Tautan verifikasi di sidebar harus aktif mengarah ke antrean verifikasi, bukan ke diri sendiri
    expect($content)->toContain(route('organizer.verification.index', $event));
});
