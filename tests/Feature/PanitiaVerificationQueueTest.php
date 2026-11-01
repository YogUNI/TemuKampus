<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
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
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Step 9.3: Verification Queue (F-26, Blade)', function () {

    if (! function_exists('createQueueTestOrg')) {
        /**
         * Helper membuat organisasi dan panitia.
         *
         * @return array{user: User, organization: Organization}
         */
        function createQueueTestOrg(string $name = 'Himpunan Mahasiswa Sistem Informasi'): array
        {
            $org = Organization::factory()->create([
                'status' => OrganizationStatus::Active,
                'name' => $name,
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

    beforeEach(function () {
        Storage::fake('proofs');
    });

    // =========================================================================
    // 1. Otorisasi & Pencegahan IDOR
    // =========================================================================

    it('redirects guest to login page', function () {
        $event = Event::factory()->published()->create();

        $this->get(route('organizer.verification.index', $event))
            ->assertRedirect(route('login'));
    });

    it('blocks regular users with 403 Forbidden', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $regularUser = User::factory()->umb()->create(['role' => Role::User]);

        $this->actingAs($regularUser)
            ->get(route('organizer.verification.index', $event))
            ->assertForbidden();
    });

    it('blocks panitia from another organization with 403 Forbidden (IDOR isolation)', function () {
        ['user' => $panitiaA, 'organization' => $orgA] = createQueueTestOrg('Org A');
        ['user' => $panitiaB, 'organization' => $orgB] = createQueueTestOrg('Org B');

        $eventA = Event::factory()->published()->for($orgA)->create();

        $this->actingAs($panitiaB)
            ->get(route('organizer.verification.index', $eventA))
            ->assertForbidden();
    });

    it('allows panitia of the event organization to access verification queue', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk()
            ->assertViewIs('panitia.verification.index')
            ->assertSee('Antrean Verifikasi Pembayaran');
    });

    it('allows superadmin to access verification queue of any event', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();
        $superadmin = User::factory()->umb()->superadmin()->create();

        $this->actingAs($superadmin)
            ->get(route('organizer.verification.index', $event))
            ->assertOk()
            ->assertViewIs('panitia.verification.index');
    });

    // =========================================================================
    // 2. Kueri Antrean (Hanya pending_verification & needs_revision, FIFO)
    // =========================================================================

    it('loads only pending_verification and needs_revision ordered by created_at ascending (FIFO)', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        // 1. Pending (paling awal: 30 menit lalu)
        $user1 = User::factory()->umb()->create(['name' => 'Peserta Awal']);
        $reg1 = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $user1->id,
            'created_at' => now()->subMinutes(30),
        ]);

        // 2. Needs Revision (tengah: 20 menit lalu)
        $user2 = User::factory()->umb()->create(['name' => 'Peserta Revisi']);
        $reg2 = Registration::factory()->needsRevision()->create([
            'event_id' => $event->id,
            'user_id' => $user2->id,
            'created_at' => now()->subMinutes(20),
        ]);

        // 3. Pending (terbaru: 10 menit lalu)
        $user3 = User::factory()->umb()->create(['name' => 'Peserta Akhir']);
        $reg3 = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $user3->id,
            'created_at' => now()->subMinutes(10),
        ]);

        // Status yang TIDAK boleh masuk ke antrean verifikasi
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'created_at' => now()->subMinutes(40),
        ]);
        Registration::factory()->rejected()->create([
            'event_id' => $event->id,
            'created_at' => now()->subMinutes(50),
        ]);
        Registration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'created_at' => now()->subMinutes(60),
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        $queue = $response->viewData('queue');
        expect($queue)->toHaveCount(3)
            ->and($queue->get(0)->id)->toBe($reg1->id)
            ->and($queue->get(1)->id)->toBe($reg2->id)
            ->and($queue->get(2)->id)->toBe($reg3->id);

        $response->assertSee('Peserta Awal')
            ->assertSee('Peserta Revisi')
            ->assertSee('Peserta Akhir');
    });

    // =========================================================================
    // 3. Pencarian dalam Antrean (Nama, NIM)
    // =========================================================================

    it('filters queue items by participant name or NIM', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $userAlpha = User::factory()->umb()->create([
            'name' => 'Siti Nurhaliza',
            'nim' => '41824010011',
        ]);
        $userBeta = User::factory()->umb()->create([
            'name' => 'Bambang Sudibyo',
            'nim' => '41524010022',
        ]);

        Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $userAlpha->id,
        ]);
        Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $userBeta->id,
        ]);

        // Cari berdasarkan nama
        $resName = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'q' => 'Siti']))
            ->assertOk();
        expect($resName->viewData('queue'))->toHaveCount(1)
            ->and($resName->viewData('queue')->first()->user->name)->toBe('Siti Nurhaliza');

        // Cari berdasarkan NIM
        $resNim = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'q' => '41524010022']))
            ->assertOk();
        expect($resNim->viewData('queue'))->toHaveCount(1)
            ->and($resNim->viewData('queue')->first()->user->name)->toBe('Bambang Sudibyo');
    });

    // =========================================================================
    // 4. Pemilihan Pendaftar & Navigasi Antrean (Sebelumnya / Berikutnya)
    // =========================================================================

    it('defaults to first item and supports next and previous navigation', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $reg1 = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'created_at' => now()->subMinutes(20),
        ]);
        $reg2 = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'created_at' => now()->subMinutes(10),
        ]);

        // Tanpa ?selected= -> default ke item 1
        $resDefault = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        expect($resDefault->viewData('selected')->id)->toBe($reg1->id)
            ->and($resDefault->viewData('currentIndex'))->toBe(0)
            ->and($resDefault->viewData('prevItem'))->toBeNull()
            ->and($resDefault->viewData('nextItem')->id)->toBe($reg2->id);

        // Dengan ?selected=reg2 -> item 2
        $resSelected = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'selected' => $reg2->id]))
            ->assertOk();

        expect($resSelected->viewData('selected')->id)->toBe($reg2->id)
            ->and($resSelected->viewData('currentIndex'))->toBe(1)
            ->and($resSelected->viewData('prevItem')->id)->toBe($reg1->id)
            ->and($resSelected->viewData('nextItem'))->toBeNull();
    });

    // =========================================================================
    // 5. Tampilan Nominal Seharusnya, Kode Unik & Data Peserta
    // =========================================================================

    it('displays prominent expected amount and breakdown with unique code', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $prodi = StudyProgram::factory()->for($faculty)->create(['name' => 'Sistem Informasi']);

        $user = User::factory()->umb()->create([
            'name' => 'Dimas Arya',
            'nim' => '41824010077',
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
            'phone' => '081234567890',
        ]);

        $reg = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'amount_due' => 50789,
            'unique_code' => 789,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        // Nominal dan rincian kode transfer
        $response->assertSee(Rupiah::format(50789))
            ->assertSee('Kode Unik: +789')
            ->assertSee('Dimas Arya')
            ->assertSee('41824010077')
            ->assertSee('Sistem Informasi')
            ->assertSee('https://wa.me/6281234567890', false);
    });

    // =========================================================================
    // 6. Deteksi Checksum / Hash Duplikat (BR-22)
    // =========================================================================

    it('detects and flags duplicate payment proof hash with warning banner (BR-22)', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $sharedHash = hash('sha256', 'bukti-transfer-sama-12345');

        // Pendaftaran pertama (sudah ada)
        $regExisting = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file1.jpg',
        ]);

        // Pendaftaran kedua (baru masuk, menggunakan bukti yang sama!)
        $regDuplicate = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file2.jpg',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'selected' => $regDuplicate->id]))
            ->assertOk();

        // Badge hash duplikat di list kiri
        $response->assertSee('Hash Duplikat');

        // Kotak peringatan detail di panel kanan (BR-22)
        $response->assertSee('Peringatan Berkas Duplikat Terdeteksi (BR-22)')
            ->assertSee($regExisting->user->name)
            ->assertSee($regExisting->ticket_code);
    });

    // =========================================================================
    // 7. Pratinjau Bukti & Modal Aksi
    // =========================================================================

    it('renders proof image viewer controls and revision templates', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $reg = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => 'proofs/struk.jpg',
            'review_note' => 'Unggahan sebelumnya buram.',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        // Rute bukti terotorisasi dipanggil
        $response->assertSee(route('organizer.registrations.proof', $reg))
            ->assertSee('Catatan Revisi Terakhir:')
            ->assertSee('Unggahan sebelumnya buram.')
            // Template alasan cepat
            ->assertSee('Bukti buram')
            ->assertSee('Nominal tidak sesuai')
            ->assertSee('Bukan bukti transfer')
            // Peringatan final penolakan (BR-11)
            ->assertSee('Perhatian Penting (BR-11)');
    });

    // =========================================================================
    // 8. State Kosong (Semua Selesai Diverifikasi)
    // =========================================================================

    it('shows empty state when no registrations are awaiting verification', function () {
        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        // Tidak ada pending/revision sama sekali
        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        $response->assertSee('Semua sudah diverifikasi!')
            ->assertSee('Lihat Tabel Peserta Lengkap');
    });

    // =========================================================================
    // 9. Pencegahan N+1 Queries
    // =========================================================================

    it('loads verification queue with zero N+1 queries', function () {
        Model::preventLazyLoading(true);

        ['user' => $panitia, 'organization' => $org] = createQueueTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $faculty = Faculty::factory()->create();
        $prodi = StudyProgram::factory()->for($faculty)->create();

        // Buat 10 pendaftar dalam antrean
        $users = User::factory()->count(10)->create([
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
            'phone' => '081234567890',
        ]);

        foreach ($users as $u) {
            Registration::factory()->pending()->create([
                'event_id' => $event->id,
                'user_id' => $u->id,
                'payment_proof_hash' => hash('sha256', 'hash-'.$u->id),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($panitia)
            ->get(route('organizer.verification.index', $event))
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Query count harus konstan (<= 14) bahkan ketika pendaftar bertambah banyak
        expect($queryCount)->toBeLessThanOrEqual(14);
    });

});
