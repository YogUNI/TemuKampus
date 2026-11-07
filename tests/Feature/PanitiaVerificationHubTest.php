<?php

use App\Enums\OrganizationRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

beforeEach(function () {
    $this->org = Organization::factory()->create(['name' => 'HIMA TI']);
    $this->user = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $this->user->id,
        'role' => OrganizationRole::Owner,
    ]);
});

it('requires authentication for verification hub', function () {
    $this->get(route('organizer.verification.hub'))
        ->assertRedirect('/login');
});

it('rejects regular users without admin or superadmin role', function () {
    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->get(route('organizer.verification.hub'))
        ->assertForbidden();
});

it('renders the verification hub page with list of events needing verification', function () {
    $category = Category::factory()->create(['name' => 'Seminar']);

    // Event 1: Punya 2 pendaftar pending verification
    $eventWithQueue = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'category_id' => $category->id,
        'title' => 'Seminar Blockchain Web3',
    ]);
    Registration::factory()->count(2)->for($eventWithQueue)->pending()->create();

    // Event 2: Gratis, tidak ada pendaftaran yang perlu diverifikasi
    $freeEvent = Event::factory()->published()->free()->create([
        'organization_id' => $this->org->id,
        'title' => 'Workshop Git & GitHub',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('organizer.verification.hub'));

    $response->assertOk()
        ->assertSee('Verifikasi Pembayaran')
        ->assertSee('Seminar Blockchain Web3')
        ->assertSee('2 Menunggu Verifikasi')
        ->assertSee(route('organizer.verification.index', $eventWithQueue));
});

it('filters events by tab and search query on verification hub', function () {
    $eventQueue = Event::factory()->published()->paid(75000)->create([
        'organization_id' => $this->org->id,
        'title' => 'Bootcamp Flutter 2026',
    ]);
    Registration::factory()->for($eventQueue)->pending()->create();

    $eventClean = Event::factory()->published()->paid(30000)->create([
        'organization_id' => $this->org->id,
        'title' => 'Webinar Cloud Security',
    ]);
    Registration::factory()->confirmed()->for($eventClean)->create();

    // Tab default (perlu-tindakan): hanya menampilkan event dengan antrean
    $this->actingAs($this->user)
        ->get(route('organizer.verification.hub', ['tab' => 'perlu-tindakan']))
        ->assertOk()
        ->assertSee('Bootcamp Flutter 2026')
        ->assertDontSee('Webinar Cloud Security');

    // Tab semua: menampilkan seluruh acara
    $this->actingAs($this->user)
        ->get(route('organizer.verification.hub', ['tab' => 'semua']))
        ->assertOk()
        ->assertSee('Bootcamp Flutter 2026')
        ->assertSee('Webinar Cloud Security');

    // Pencarian dengan kata kunci
    $this->actingAs($this->user)
        ->get(route('organizer.verification.hub', ['tab' => 'semua', 'q' => 'Cloud']))
        ->assertOk()
        ->assertSee('Webinar Cloud Security')
        ->assertDontSee('Bootcamp Flutter 2026');
});
