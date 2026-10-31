<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

describe('Step 9.1: Organizer Participants Table & Filters (F-25)', function () {

    if (! function_exists('createOrganizerWithOrg')) {
        /**
         * Helper membuat user panitia beserta organisasinya.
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
    }

    // =========================================================================
    // 1. Otorisasi & Pencegahan IDOR
    // =========================================================================

    it('redirects guest to login page', function () {
        $event = Event::factory()->published()->create();

        $this->get(route('organizer.registrations.index', $event))
            ->assertRedirect(route('login'));
    });

    it('blocks regular users without admin or superadmin role', function () {
        $event = Event::factory()->published()->create();
        $user = User::factory()->umb()->create(['role' => Role::User]);

        $this->actingAs($user)
            ->get(route('organizer.registrations.index', $event))
            ->assertForbidden();
    });

    it('blocks panitia from another organization to prevent IDOR', function () {
        ['user' => $panitiaOrgA, 'organization' => $orgA] = createOrganizerWithOrg();
        ['user' => $panitiaOrgB, 'organization' => $orgB] = createOrganizerWithOrg();

        $eventOrgA = Event::factory()->published()->for($orgA)->create();

        // Panitia dari Org B tidak boleh melihat peserta event Org A
        $this->actingAs($panitiaOrgB)
            ->get(route('organizer.registrations.index', $eventOrgA))
            ->assertForbidden();
    });

    it('allows panitia from the same organization to view registrations', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk()
            ->assertViewIs('panitia.registrations.index')
            ->assertSee('Daftar Peserta')
            ->assertSee($event->title);
    });

    it('allows superadmin to view registrations of any event', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $superadmin = User::factory()->umb()->superadmin()->create();
        $event = Event::factory()->published()->for($org)->create();

        $this->actingAs($superadmin)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk()
            ->assertViewIs('panitia.registrations.index')
            ->assertSee($event->title);
    });

    // =========================================================================
    // 2. Ringkasan Angka Status (Summary Counts)
    // =========================================================================

    it('computes accurate summary counts per registration status', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        // 2 pending_verification
        Registration::factory()->pending()->count(2)->create([
            'event_id' => $event->id,
        ]);

        // 1 needs_revision
        Registration::factory()->needsRevision()->create([
            'event_id' => $event->id,
        ]);

        // 3 confirmed
        Registration::factory()->confirmed()->count(3)->create([
            'event_id' => $event->id,
        ]);

        // 1 rejected
        Registration::factory()->rejected()->create([
            'event_id' => $event->id,
        ]);

        // 2 cancelled
        Registration::factory()->cancelled()->count(2)->create([
            'event_id' => $event->id,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk();

        // View data counts:
        // active = 2 + 1 + 3 = 6
        // all = 6 + 1 + 2 = 9
        $counts = $response->viewData('counts');
        expect($counts['active'])->toBe(6)
            ->and($counts['pending_verification'])->toBe(2)
            ->and($counts['needs_revision'])->toBe(1)
            ->and($counts['confirmed'])->toBe(3)
            ->and($counts['rejected'])->toBe(1)
            ->and($counts['cancelled'])->toBe(2)
            ->and($counts['all'])->toBe(9);
    });

    // =========================================================================
    // 3. Filter Status (Default: Semua Aktif)
    // =========================================================================

    it('defaults to showing all active registrations only', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $userPending = User::factory()->umb()->create(['name' => 'Budi Pending']);
        $userRevision = User::factory()->umb()->create(['name' => 'Siti Revisi']);
        $userConfirmed = User::factory()->umb()->create(['name' => 'Agus Terkonfirmasi']);
        $userRejected = User::factory()->umb()->create(['name' => 'Rian Ditolak']);
        $userCancelled = User::factory()->umb()->create(['name' => 'Dewi Batal']);

        Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $userPending->id,
        ]);
        Registration::factory()->needsRevision()->create([
            'event_id' => $event->id,
            'user_id' => $userRevision->id,
        ]);
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $userConfirmed->id,
        ]);
        Registration::factory()->rejected()->create([
            'event_id' => $event->id,
            'user_id' => $userRejected->id,
        ]);
        Registration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'user_id' => $userCancelled->id,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk();

        // Default menampilkan semua aktif (pending, needs_revision, confirmed)
        $response->assertSee('Budi Pending')
            ->assertSee('Siti Revisi')
            ->assertSee('Agus Terkonfirmasi')
            ->assertDontSee('Rian Ditolak')
            ->assertDontSee('Dewi Batal');
    });

    it('filters registrations by specific status correctly', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $userPending = User::factory()->umb()->create(['name' => 'Peserta Pending Satu']);
        $userConfirmed = User::factory()->umb()->create(['name' => 'Peserta Confirmed Satu']);
        $userRejected = User::factory()->umb()->create(['name' => 'Peserta Rejected Satu']);

        Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $userPending->id,
        ]);
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $userConfirmed->id,
        ]);
        Registration::factory()->rejected()->create([
            'event_id' => $event->id,
            'user_id' => $userRejected->id,
        ]);

        // Filter: confirmed
        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'status' => 'confirmed']))
            ->assertOk()
            ->assertSee('Peserta Confirmed Satu')
            ->assertDontSee('Peserta Pending Satu')
            ->assertDontSee('Peserta Rejected Satu');

        // Filter: rejected
        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'status' => 'rejected']))
            ->assertOk()
            ->assertSee('Peserta Rejected Satu')
            ->assertDontSee('Peserta Pending Satu')
            ->assertDontSee('Peserta Confirmed Satu');

        // Filter: semua (menampilkan semua termasuk rejected)
        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'status' => 'semua']))
            ->assertOk()
            ->assertSee('Peserta Pending Satu')
            ->assertSee('Peserta Confirmed Satu')
            ->assertSee('Peserta Rejected Satu');
    });

    // =========================================================================
    // 4. Pencarian (Nama, NIM, Tiket)
    // =========================================================================

    it('searches participants by user name', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $user1 = User::factory()->umb()->create(['name' => 'Aditya Pratama']);
        $user2 = User::factory()->umb()->create(['name' => 'Bambang Sudibyo']);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user1->id,
            'status' => RegistrationStatus::Confirmed,
        ]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user2->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'q' => 'Aditya']))
            ->assertOk()
            ->assertSee('Aditya Pratama')
            ->assertDontSee('Bambang Sudibyo');
    });

    it('searches participants by user NIM', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $user1 = User::factory()->umb()->create([
            'name' => 'Mahasiswa TI 2024',
            'nim' => '41524010099',
        ]);
        $user2 = User::factory()->umb()->create([
            'name' => 'Mahasiswa SI 2024',
            'nim' => '41824010088',
        ]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user1->id,
            'status' => RegistrationStatus::Confirmed,
        ]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user2->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'q' => '41524010099']))
            ->assertOk()
            ->assertSee('Mahasiswa TI 2024')
            ->assertSee('41524010099')
            ->assertDontSee('Mahasiswa SI 2024');
    });

    it('searches participants by ticket code', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $reg1 = Registration::factory()->create([
            'event_id' => $event->id,
            'ticket_code' => 'TK-TIKET-AAA-111',
            'status' => RegistrationStatus::Confirmed,
        ]);
        $reg2 = Registration::factory()->create([
            'event_id' => $event->id,
            'ticket_code' => 'TK-TIKET-BBB-222',
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'q' => 'TK-TIKET-AAA-111']))
            ->assertOk()
            ->assertSee('TK-TIKET-AAA-111')
            ->assertDontSee('TK-TIKET-BBB-222');
    });

    it('shows empty state when search finds no matches', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'q' => 'KataKunciYangPastiTidakAda']))
            ->assertOk()
            ->assertSee('Tidak ada pendaftar yang cocok');
    });

    // =========================================================================
    // 5. Pengurutan (Sort)
    // =========================================================================

    it('sorts participants by name ascending and descending', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $userZ = User::factory()->umb()->create(['name' => 'Zulfa']);
        $userA = User::factory()->umb()->create(['name' => 'Ahmad']);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $userZ->id,
            'status' => RegistrationStatus::Confirmed,
        ]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $userA->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        // A - Z
        $responseAsc = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'sort' => 'nama_asc']))
            ->assertOk();

        $registrationsAsc = $responseAsc->viewData('registrations');
        expect($registrationsAsc->first()->user->name)->toBe('Ahmad')
            ->and($registrationsAsc->last()->user->name)->toBe('Zulfa');

        // Z - A
        $responseDesc = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'sort' => 'nama_desc']))
            ->assertOk();

        $registrationsDesc = $responseDesc->viewData('registrations');
        expect($registrationsDesc->first()->user->name)->toBe('Zulfa')
            ->and($registrationsDesc->last()->user->name)->toBe('Ahmad');
    });

    it('sorts participants by NIM ascending and descending', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $userSmall = User::factory()->umb()->create(['name' => 'User Small NIM', 'nim' => '41524010010']);
        $userBig = User::factory()->umb()->create(['name' => 'User Big NIM', 'nim' => '41524010090']);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $userBig->id,
            'status' => RegistrationStatus::Confirmed,
        ]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $userSmall->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        // NIM Asc
        $resAsc = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'sort' => 'nim_asc']))
            ->assertOk();
        expect($resAsc->viewData('registrations')->first()->user->nim)->toBe('41524010010');

        // NIM Desc
        $resDesc = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', ['event' => $event, 'sort' => 'nim_desc']))
            ->assertOk();
        expect($resDesc->viewData('registrations')->first()->user->nim)->toBe('41524010090');
    });

    // =========================================================================
    // 6. Data Kolom & Tautan WhatsApp
    // =========================================================================

    it('formats table columns for UMB students vs external correctly', function () {
        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $prodi = StudyProgram::factory()->for($faculty)->create(['name' => 'Teknik Informatika']);

        // Mahasiswa UMB
        $umbUser = User::factory()->umb()->create([
            'name' => 'Rina Mahasiswa UMB',
            'nim' => '41524010055',
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
            'phone' => '081234567890',
        ]);

        // Peserta Eksternal
        $extUser = User::factory()->external()->create([
            'name' => 'Doni Peserta Luar',
            'institution_name' => 'Universitas Indonesia',
            'phone' => '089876543210',
        ]);

        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $umbUser->id,
            'amount_due' => 50000,
            'unique_code' => 123,
        ]);

        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $extUser->id,
            'amount_due' => 50000,
            'unique_code' => null,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk();

        // Cek Mahasiswa UMB
        $response->assertSee('Rina Mahasiswa UMB')
            ->assertSee('41524010055')
            ->assertSee('Teknik Informatika')
            ->assertSee('Angkatan 2024')
            ->assertSee('https://wa.me/6281234567890', false);

        // Cek Peserta Eksternal: NIM strip '-' dan nama institusi
        $response->assertSee('Doni Peserta Luar')
            ->assertSee('Universitas Indonesia')
            ->assertSee('Eksternal')
            ->assertSee('https://wa.me/6289876543210', false);

        // Cek format rupiah dan kode unik
        $response->assertSee(Rupiah::format(50000))
            ->assertSee('+123');
    });

    // =========================================================================
    // 7. Pencegahan N+1 Queries
    // =========================================================================

    it('loads registrations with zero N+1 queries', function () {
        Model::preventLazyLoading(true);

        ['user' => $panitia, 'organization' => $org] = createOrganizerWithOrg();
        $event = Event::factory()->published()->for($org)->create();

        $faculty = Faculty::factory()->create();
        $prodi = StudyProgram::factory()->for($faculty)->create();

        // Buat 15 pendaftar dengan user, prodi, dan fakultas
        $users = User::factory()->count(15)->create([
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
            'phone' => '081234567890',
        ]);

        foreach ($users as $u) {
            Registration::factory()->confirmed()->create([
                'event_id' => $event->id,
                'user_id' => $u->id,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // 1. Session / Auth
        // 2. Event lookup
        // 3. Organization lookup
        // 4. Policy check / OrganizationMember
        // 5. Aggregate summary count (selectRaw groupBy status)
        // 6. Paginated registrations count
        // 7. Paginated registrations fetch
        // 8. Eager load users
        // 9. Eager load study programs
        // 10. Eager load faculties
        // Query count harus tetap konstan (<= 12) bahkan ketika pendaftar bertambah banyak
        expect($queryCount)->toBeLessThanOrEqual(12);
    });

});
