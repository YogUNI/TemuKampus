<?php

use App\Enums\EventFormat;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

describe('Sub-step 6.8: Organizer Dashboard and Events List (F-24)', function () {

    /**
     * Helper membuat user panitia pemilik organisasi aktif.
     *
     * @return array{user: User, organization: Organization}
     */
    function createOrganizerWithOrg(): array
    {
        $org = Organization::factory()->create([
            'status' => OrganizationStatus::Active,
            'name' => 'Himpunan Mahasiswa Teknik Informatika',
        ]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => OrganizationRole::Owner,
        ]);

        return ['user' => $user, 'organization' => $org];
    }

    // =========================================================================
    // 1. Otorisasi & Akses Rute
    // =========================================================================

    it('blocks guests from accessing organizer dashboard and events list', function () {
        $this->get(route('organizer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('organizer.events.index'))->assertRedirect(route('login'));
    });

    it('blocks regular users without admin or superadmin role from accessing organizer panel', function () {
        $user = User::factory()->umb()->create(['role' => Role::User]);

        $this->actingAs($user)->get(route('organizer.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('organizer.events.index'))->assertForbidden();
    });

    it('shows no-organization view if admin has no active organization', function () {
        $user = User::factory()->umb()->admin()->create();

        $this->actingAs($user)->get(route('organizer.dashboard'))
            ->assertOk()
            ->assertViewIs('panitia.events.no-organization');

        $this->actingAs($user)->get(route('organizer.events.index'))
            ->assertOk()
            ->assertViewIs('panitia.events.no-organization');
    });

    it('allows authorized organizer to access dashboard and events list', function () {
        $data = createOrganizerWithOrg();

        $this->actingAs($data['user'])->get(route('organizer.dashboard'))
            ->assertOk()
            ->assertViewIs('panitia.dashboard')
            ->assertSee($data['organization']->name);

        $this->actingAs($data['user'])->get(route('organizer.events.index'))
            ->assertOk()
            ->assertViewIs('panitia.events.index')
            ->assertSee($data['organization']->name);
    });

    it('allows superadmin to access organizer dashboard and events list', function () {
        $data = createOrganizerWithOrg();
        $superadmin = User::factory()->umb()->superadmin()->create();

        // Tetapkan organisasi aktif untuk sesi superadmin
        session(['active_organization_id' => $data['organization']->id]);

        $this->actingAs($superadmin)->get(route('organizer.dashboard'))
            ->assertOk()
            ->assertViewIs('panitia.dashboard');

        $this->actingAs($superadmin)->get(route('organizer.events.index'))
            ->assertOk()
            ->assertViewIs('panitia.events.index');
    });

    // =========================================================================
    // 2. Akurasi Perhitungan Metrik Statistik Dashboard (F-24)
    // =========================================================================

    it('calculates dashboard metrics accurately and isolates data between organizations', function () {
        $dataA = createOrganizerWithOrg();
        $dataB = createOrganizerWithOrg();

        // Organisasi A: 1 acara terbit masa depan, 1 acara terbit sudah selesai, 1 draf
        $eventA1 = Event::factory()->published()->create([
            'organization_id' => $dataA['organization']->id,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(3),
            'is_paid' => true,
        ]);
        $eventA2 = Event::factory()->published()->create([
            'organization_id' => $dataA['organization']->id,
            'start_at' => now()->subDays(5),
            'end_at' => now()->subDays(4),
            'is_paid' => true,
        ]);
        $eventA3 = Event::factory()->draft()->create([
            'organization_id' => $dataA['organization']->id,
        ]);

        // Organisasi B: acara dan pendaftaran lain
        $eventB = Event::factory()->published()->create([
            'organization_id' => $dataB['organization']->id,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(3),
            'is_paid' => true,
        ]);

        // Pendaftaran pada event A1:
        // - 2 confirmed (nominal 50.000 masing-masing)
        // - 1 pending_verification (nominal 50.000)
        // - 1 needs_revision (nominal 50.000)
        // - 1 cancelled (nominal 50.000)
        $user1 = User::factory()->umb()->create();
        $user2 = User::factory()->umb()->create();
        $user3 = User::factory()->umb()->create();
        $user4 = User::factory()->umb()->create();
        $user5 = User::factory()->umb()->create();

        Registration::factory()->confirmed()->create([
            'event_id' => $eventA1->id,
            'user_id' => $user1->id,
            'amount_due' => 50000,
        ]);
        Registration::factory()->confirmed()->create([
            'event_id' => $eventA1->id,
            'user_id' => $user2->id,
            'amount_due' => 50000,
        ]);
        Registration::factory()->pending()->create([
            'event_id' => $eventA1->id,
            'user_id' => $user3->id,
            'amount_due' => 50000,
        ]);
        Registration::factory()->needsRevision()->create([
            'event_id' => $eventA1->id,
            'user_id' => $user4->id,
            'amount_due' => 50000,
        ]);
        Registration::factory()->cancelled()->create([
            'event_id' => $eventA1->id,
            'user_id' => $user5->id,
            'amount_due' => 50000,
        ]);

        // Pendaftaran pada event B (tidak boleh bocor ke metrik A):
        $userB = User::factory()->umb()->create();
        Registration::factory()->confirmed()->create([
            'event_id' => $eventB->id,
            'user_id' => $userB->id,
            'amount_due' => 250000,
        ]);

        $response = $this->actingAs($dataA['user'])->get(route('organizer.dashboard'));

        $response->assertOk()
            ->assertViewHas('activeEventsCount', 1) // Hanya eventA1 yang published & end_at >= now
            ->assertViewHas('totalRegistrationsCount', 4) // 2 confirmed + 1 pending + 1 needs_revision
            ->assertViewHas('pendingVerificationCount', 2) // 1 pending + 1 needs_revision
            ->assertViewHas('confirmedRegistrationsCount', 2)
            ->assertViewHas('totalVerifiedAmount', 100000) // 2 * 50.000 = 100.000 (tidak termasuk eventB)
            ->assertViewHas('totalEventsCount', 3);
    });

    // =========================================================================
    // 3. Daftar Acara Panitia, Pencarian & Filter (/panitia/acara)
    // =========================================================================

    it('lists only active organization events on events index with correct counts', function () {
        $dataA = createOrganizerWithOrg();
        $dataB = createOrganizerWithOrg();

        $eventA = Event::factory()->published()->create([
            'organization_id' => $dataA['organization']->id,
            'title' => 'Webinar AI untuk Mahasiswa Informatika',
        ]);
        $eventB = Event::factory()->published()->create([
            'organization_id' => $dataB['organization']->id,
            'title' => 'Lomba Desain UKM Seni',
        ]);

        $response = $this->actingAs($dataA['user'])->get(route('organizer.events.index'));

        $response->assertOk()
            ->assertSee('Webinar AI untuk Mahasiswa Informatika')
            ->assertDontSee('Lomba Desain UKM Seni');
    });

    it('filters events by search query keyword', function () {
        $data = createOrganizerWithOrg();

        Event::factory()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Pelatihan Flutter Mobile',
        ]);
        Event::factory()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Workshop DevOps Docker Kubernetes',
        ]);

        $response = $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['q' => 'Flutter']));

        $response->assertOk()
            ->assertSee('Pelatihan Flutter Mobile')
            ->assertDontSee('Workshop DevOps Docker Kubernetes');
    });

    it('filters events by status tab (draft, published, cancelled, hidden)', function () {
        $data = createOrganizerWithOrg();

        $draftEvent = Event::factory()->draft()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Acara Draf Baru',
        ]);
        $publishedEvent = Event::factory()->published()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Acara Sudah Terbit',
        ]);
        $cancelledEvent = Event::factory()->cancelled()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Acara Telah Dibatalkan',
        ]);
        $hiddenEvent = Event::factory()->hidden()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Acara Sedang Disembunyikan',
        ]);

        // Filter: Draf
        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Acara Draf Baru')
            ->assertDontSee('Acara Sudah Terbit');

        // Filter: Terbit
        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['status' => 'published']))
            ->assertOk()
            ->assertSee('Acara Sudah Terbit')
            ->assertDontSee('Acara Draf Baru')
            ->assertDontSee('Acara Sedang Disembunyikan');

        // Filter: Dibatalkan
        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee('Acara Telah Dibatalkan')
            ->assertDontSee('Acara Sudah Terbit');

        // Filter: Disembunyikan
        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['status' => 'hidden']))
            ->assertOk()
            ->assertSee('Acara Sedang Disembunyikan')
            ->assertDontSee('Acara Sudah Terbit');
    });

    it('filters events by format (offline, online, hybrid)', function () {
        $data = createOrganizerWithOrg();

        Event::factory()->create([
            'organization_id' => $data['organization']->id,
            'format' => EventFormat::Offline,
            'title' => 'Seminar Tatap Muka Aula',
        ]);
        Event::factory()->create([
            'organization_id' => $data['organization']->id,
            'format' => EventFormat::Online,
            'title' => 'Webinar Daring Zoom',
        ]);

        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['format' => 'online']))
            ->assertOk()
            ->assertSee('Webinar Daring Zoom')
            ->assertDontSee('Seminar Tatap Muka Aula');
    });

    it('displays empty state when organization has zero events', function () {
        $data = createOrganizerWithOrg();

        $this->actingAs($data['user'])
            ->get(route('organizer.events.index'))
            ->assertOk()
            ->assertSee('Belum ada event')
            ->assertSee('Buat Acara Pertama');
    });

    it('displays empty filter state when no events match the search query', function () {
        $data = createOrganizerWithOrg();
        Event::factory()->create([
            'organization_id' => $data['organization']->id,
            'title' => 'Seminar Komputasi Awan',
        ]);

        $this->actingAs($data['user'])
            ->get(route('organizer.events.index', ['q' => 'KataKunciTidakAda']))
            ->assertOk()
            ->assertSee('Tidak ada acara yang cocok')
            ->assertSee('Hapus Semua Filter');
    });
});
