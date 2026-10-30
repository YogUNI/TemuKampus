<?php

use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

describe('Step 7.7 Halaman Organisasi: Event Mendatang & Arsip (F-09, ARCH §10.1)', function () {

    it('renders active organization details, badges, and initials fallback', function () {
        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $studyProgram = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'name' => 'Teknik Informatika',
        ]);

        $org = Organization::factory()->create([
            'name' => 'Himpunan Mahasiswa Informatika',
            'slug' => 'hima-ti',
            'type' => OrganizationType::Hima,
            'faculty_id' => $faculty->id,
            'study_program_id' => $studyProgram->id,
            'description' => 'Wadah berkumpul dan berkarya mahasiswa Teknik Informatika.',
            'logo_path' => null,
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/hima-ti');

        $response->assertOk()
            ->assertSee('Himpunan Mahasiswa Informatika')
            ->assertSee('Fakultas Ilmu Komputer')
            ->assertSee('Teknik Informatika')
            ->assertSee($org->type->label())
            ->assertSee('Wadah berkumpul dan berkarya mahasiswa Teknik Informatika.')
            ->assertSee($org->initials());
    });

    it('renders organization logo image when logo_path exists', function () {
        Storage::fake('public');

        $org = Organization::factory()->create([
            'name' => 'BEM Universitas',
            'slug' => 'bem-univ',
            'logo_path' => 'logos/bem-univ.webp',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/bem-univ');

        $response->assertOk()
            ->assertSee('src="'.Storage::disk('public')->url('logos/bem-univ.webp').'"', false)
            ->assertSee('alt="Logo BEM Universitas"', false);
    });

    it('renders instagram and contact email links when present and hides them when null', function () {
        $orgWithContacts = Organization::factory()->create([
            'slug' => 'org-with-contacts',
            'instagram' => 'org_mercubuana',
            'contact_email' => 'contact@mercubuana.ac.id',
            'status' => OrganizationStatus::Active,
        ]);

        $orgWithoutContacts = Organization::factory()->create([
            'slug' => 'org-without-contacts',
            'instagram' => null,
            'contact_email' => null,
            'status' => OrganizationStatus::Active,
        ]);

        $this->get('/o/org-with-contacts')
            ->assertOk()
            ->assertSee('https://instagram.com/org_mercubuana', false)
            ->assertSee('mailto:contact@mercubuana.ac.id', false);

        $this->get('/o/org-without-contacts')
            ->assertOk()
            ->assertDontSee('https://instagram.com/')
            ->assertDontSee('mailto:');
    });

    it('returns 404 for suspended organization', function () {
        $org = Organization::factory()->suspended()->create([
            'slug' => 'org-ditangguhkan',
        ]);

        $this->get('/o/org-ditangguhkan')->assertNotFound();
    });

    it('renders upcoming events sorted by closest date and available first', function () {
        $org = Organization::factory()->create([
            'slug' => 'ukm-robotik',
            'status' => OrganizationStatus::Active,
        ]);
        $category = Category::factory()->create();

        // Event A: mulai 10 hari lagi, slot masih ada
        $eventA = Event::factory()->published()->for($org)->create([
            'category_id' => $category->id,
            'title' => 'Workshop Robotika Tingkat Lanjut',
            'start_at' => now()->addDays(10),
            'end_at' => now()->addDays(10)->addHours(4),
            'quota' => 20,
            'hidden_at' => null,
        ]);

        // Event B: mulai 2 hari lagi tapi kuota penuh
        $eventB = Event::factory()->published()->for($org)->create([
            'category_id' => $category->id,
            'title' => 'Seminar Kecerdasan Buatan',
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(2),
            'quota' => 1,
            'hidden_at' => null,
        ]);
        Registration::factory()->confirmed()->create([
            'event_id' => $eventB->id,
            'ticket_code' => 'TK-FULL-01',
        ]);

        // Event C: mulai 5 hari lagi, slot masih ada
        $eventC = Event::factory()->published()->for($org)->create([
            'category_id' => $category->id,
            'title' => 'Lomba Robotika Nasional',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(6),
            'quota' => 30,
            'hidden_at' => null,
        ]);

        $response = $this->get('/o/ukm-robotik');

        $response->assertOk()
            ->assertSee('Acara Mendatang')
            ->assertSee('Lomba Robotika Nasional')
            ->assertSee('Workshop Robotika Tingkat Lanjut')
            ->assertSee('Seminar Kecerdasan Buatan')
            ->assertSee('Penuh');

        // Pastikan urutan: eventC (tersedia, 5 hari) harus muncul sebelum eventA (tersedia, 10 hari),
        // dan event yang tersedia mendahului eventB yang penuh (availableFirst).
        $content = $response->getContent();
        $posC = strpos((string) $content, 'Lomba Robotika Nasional');
        $posA = strpos((string) $content, 'Workshop Robotika Tingkat Lanjut');
        $posB = strpos((string) $content, 'Seminar Kecerdasan Buatan');

        expect($posC)->toBeLessThan($posA)
            ->and($posA)->toBeLessThan($posB);
    });

    it('renders past events in archive tab sorted by most recent date', function () {
        $org = Organization::factory()->create([
            'slug' => 'hima-si',
            'status' => OrganizationStatus::Active,
        ]);
        $category = Category::factory()->create();

        $olderPast = Event::factory()->published()->for($org)->create([
            'category_id' => $category->id,
            'title' => 'Kongres SI 2025',
            'start_at' => now()->subDays(60),
            'end_at' => now()->subDays(60)->addHours(4),
            'hidden_at' => null,
        ]);

        $recentPast = Event::factory()->published()->for($org)->create([
            'category_id' => $category->id,
            'title' => 'Webinar Karir Enterprise 2026',
            'start_at' => now()->subDays(5),
            'end_at' => now()->subDays(5)->addHours(3),
            'hidden_at' => null,
        ]);

        $response = $this->get('/o/hima-si?tab=arsip');

        $response->assertOk()
            ->assertSee('Arsip Acara')
            ->assertSee('Webinar Karir Enterprise 2026')
            ->assertSee('Kongres SI 2025');

        // Recent past (5 hari lalu) muncul sebelum older past (60 hari lalu)
        $content = $response->getContent();
        $posRecent = strpos((string) $content, 'Webinar Karir Enterprise 2026');
        $posOlder = strpos((string) $content, 'Kongres SI 2025');

        expect($posRecent)->toBeLessThan($posOlder);
    });

    it('hides draft, hidden, and cancelled events without registrants from public tabs', function () {
        $org = Organization::factory()->create([
            'slug' => 'dpm-fasilkom',
            'status' => OrganizationStatus::Active,
        ]);

        $draft = Event::factory()->draft()->for($org)->create([
            'title' => 'Rapat Draf Tersembunyi',
            'start_at' => now()->addDays(2),
        ]);

        $hidden = Event::factory()->published()->for($org)->create([
            'title' => 'Event Termoderasi Tertutup',
            'start_at' => now()->addDays(3),
            'hidden_at' => now()->subDay(),
        ]);

        $cancelledNoReg = Event::factory()->create([
            'organization_id' => $org->id,
            'status' => EventStatus::Cancelled,
            'title' => 'Event Batal Tanpa Peserta',
            'start_at' => now()->addDays(4),
            'end_at' => now()->addDays(4)->addHours(2),
        ]);

        $response = $this->get('/o/dpm-fasilkom');

        $response->assertOk()
            ->assertDontSee('Rapat Draf Tersembunyi')
            ->assertDontSee('Event Termoderasi Tertutup')
            ->assertDontSee('Event Batal Tanpa Peserta');
    });

    it('renders empty state with link to catalog when no upcoming events exist', function () {
        $org = Organization::factory()->create([
            'slug' => 'ukk-oase-empty',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/ukk-oase-empty');

        $response->assertOk()
            ->assertSee('Belum ada acara mendatang')
            ->assertSee('Organisasi ini belum mempublikasikan acara baru')
            ->assertSee(route('events.index'))
            ->assertSee('Jelajahi acara lain');
    });

    it('renders empty state when no past events exist', function () {
        $org = Organization::factory()->create([
            'slug' => 'ukm-baru',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/ukm-baru?tab=arsip');

        $response->assertOk()
            ->assertSee('Belum ada arsip acara')
            ->assertSee('Belum ada riwayat acara yang telah selesai diselenggarakan');
    });

    it('shows edit profile button only for organization owner and superadmin', function () {
        $org = Organization::factory()->create([
            'slug' => 'org-auth-check',
            'status' => OrganizationStatus::Active,
        ]);

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        $staff = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $staff->id,
            'role' => OrganizationRole::Staff,
        ]);

        $superadmin = User::factory()->superadmin()->create();

        // 1. Guest tidak melihat tombol
        $this->get('/o/org-auth-check')->assertDontSee('Ubah Profil');

        // 2. Staff tidak melihat tombol
        $this->actingAs($staff)->get('/o/org-auth-check')->assertDontSee('Ubah Profil');

        // 3. Owner melihat tombol
        $this->actingAs($owner)->get('/o/org-auth-check')
            ->assertSee('Ubah Profil')
            ->assertSee(route('organizer.organization.edit', $org));

        // 4. Superadmin melihat tombol
        $this->actingAs($superadmin)->get('/o/org-auth-check')
            ->assertSee('Ubah Profil')
            ->assertSee(route('organizer.organization.edit', $org));
    });

    it('includes canonical link, Open Graph metadata, Twitter card, and Schema.org JSON-LD', function () {
        Storage::fake('public');

        $org = Organization::factory()->create([
            'name' => 'Komunitas Web Enterprise',
            'slug' => 'kwe-mercubuana',
            'description' => 'Komunitas belajar pemrograman web modern di UMB.',
            'logo_path' => 'logos/kwe.webp',
            'instagram' => 'kwe_umb',
            'contact_email' => 'kwe@mercubuana.ac.id',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/kwe-mercubuana');

        $logoUrl = Storage::disk('public')->url('logos/kwe.webp');
        $canonicalUrl = route('organizations.show', $org);

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.$canonicalUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonicalUrl.'">', false)
            ->assertSee('<meta property="og:image" content="'.$logoUrl.'">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertSee('<meta name="twitter:title" content="Komunitas Web Enterprise">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"name":"Komunitas Web Enterprise"', false)
            ->assertSee('"https://instagram.com/kwe_umb"', false);
    });

});
