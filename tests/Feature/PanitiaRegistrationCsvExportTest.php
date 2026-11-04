<?php

use App\Actions\Registration\ExportRegistrationsCsv;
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
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Step 9.6: Organizer Registrations CSV Export (F-25, E-43, ARCH §10.4)', function () {

    if (! function_exists('createCsvExportOrganizer')) {
        /**
         * Helper membuat user panitia beserta organisasinya.
         *
         * @return array{user: User, organization: Organization}
         */
        function createCsvExportOrganizer(): array
        {
            $org = Organization::factory()->create([
                'status' => OrganizationStatus::Active,
                'name' => 'BEM Fakultas Ilmu Komputer',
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

    test('tamu tidak terautentikasi dialihkan ke halaman login', function () {
        $event = Event::factory()->published()->create();

        $this->get(route('organizer.registrations.csv', $event))
            ->assertRedirect(route('login'));
    });

    test('pengguna biasa tanpa peran panitia/superadmin ditolak 403', function () {
        $event = Event::factory()->published()->create();
        $user = User::factory()->umb()->create(['role' => Role::User]);

        $this->actingAs($user)
            ->get(route('organizer.registrations.csv', $event))
            ->assertForbidden();
    });

    test('panitia organisasi lain ditolak 403 untuk mencegah kebocoran data lintas organisasi (IDOR)', function () {
        ['user' => $panitiaA, 'organization' => $orgA] = createCsvExportOrganizer();
        ['user' => $panitiaB, 'organization' => $orgB] = createCsvExportOrganizer();

        $eventA = Event::factory()->published()->for($orgA)->create();

        $this->actingAs($panitiaB)
            ->get(route('organizer.registrations.csv', $eventA))
            ->assertForbidden();
    });

    test('panitia organisasi pemilik acara dan superadmin dapat mengunduh CSV', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $superadmin = User::factory()->superadmin()->create();
        $event = Event::factory()->published()->for($org)->create();

        // Panitia pemilik
        $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Superadmin
        $this->actingAs($superadmin)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    });

    // =========================================================================
    // 2. Format Nama Berkas & Header Respon
    // =========================================================================

    test('nama berkas mengikuti format peserta-{slug}-{YYYYMMDD}.csv', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create(['slug' => 'seminar-ai-2026']);

        $expectedFilename = sprintf('peserta-seminar-ai-2026-%s.csv', now()->timezone('Asia/Jakarta')->format('Ymd'));

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk();

        $disposition = (string) $response->headers->get('Content-Disposition');
        expect($disposition)->toContain('attachment;')
            ->and($disposition)->toContain($expectedFilename);
    });

    test('berkas CSV memuat BOM UTF-8 dan baris header kolom lengkap', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk();

        $content = $response->streamedContent();

        // 1. Memeriksa keberadaan UTF-8 BOM (\xEF\xBB\xBF) di 3 byte pertama
        expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();

        // 2. Memeriksa header kolom
        expect($content)->toContain('No')
            ->and($content)->toContain('Kode Tiket')
            ->and($content)->toContain('Nama Peserta')
            ->and($content)->toContain('NIM')
            ->and($content)->toContain('Email')
            ->and($content)->toContain('Program Studi / Institusi')
            ->and($content)->toContain('Angkatan')
            ->and($content)->toContain('Nomor WhatsApp')
            ->and($content)->toContain('Status Pendaftaran')
            ->and($content)->toContain('Nominal Tagihan (Rp)')
            ->and($content)->toContain('Waktu Pendaftaran (WIB)');
    });

    // =========================================================================
    // 3. Penyaringan Data & Filter Status (F-25)
    // =========================================================================

    test('ekspor default hanya memuat peserta dengan status confirmed (F-25)', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $confirmedUser = User::factory()->umb()->create(['name' => 'Peserta Terkonfirmasi Sah']);
        $pendingUser = User::factory()->umb()->create(['name' => 'Peserta Belum Diverifikasi']);
        $rejectedUser = User::factory()->umb()->create(['name' => 'Peserta Ditolak']);

        Registration::factory()->for($event)->for($confirmedUser)->confirmed()->create();
        Registration::factory()->for($event)->for($pendingUser)->pending()->create();
        Registration::factory()->for($event)->for($rejectedUser)->rejected()->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk();

        $content = $response->streamedContent();

        expect($content)->toContain('Peserta Terkonfirmasi Sah')
            ->and($content)->not->toContain('Peserta Belum Diverifikasi')
            ->and($content)->not->toContain('Peserta Ditolak');
    });

    test('ekspor memuat semua status bila parameter ?status=semua diberikan (F-25)', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $confirmedUser = User::factory()->umb()->create(['name' => 'Budi Terkonfirmasi']);
        $pendingUser = User::factory()->umb()->create(['name' => 'Siti Menunggu']);
        $needsRevisionUser = User::factory()->umb()->create(['name' => 'Rina Perlu Revisi']);
        $rejectedUser = User::factory()->umb()->create(['name' => 'Doni Ditolak']);

        Registration::factory()->for($event)->for($confirmedUser)->confirmed()->create();
        Registration::factory()->for($event)->for($pendingUser)->pending()->create();
        Registration::factory()->for($event)->for($needsRevisionUser)->needsRevision()->create();
        Registration::factory()->for($event)->for($rejectedUser)->rejected()->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', ['event' => $event, 'status' => 'semua']))
            ->assertOk();

        $content = $response->streamedContent();

        expect($content)->toContain('Budi Terkonfirmasi')
            ->and($content)->toContain('Siti Menunggu')
            ->and($content)->toContain('Rina Perlu Revisi')
            ->and($content)->toContain('Doni Ditolak');
    });

    test('ekspor dapat memfilter status spesifik seperti pending_verification', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $confirmedUser = User::factory()->umb()->create(['name' => 'Budi Terkonfirmasi']);
        $pendingUser = User::factory()->umb()->create(['name' => 'Siti Menunggu']);

        Registration::factory()->for($event)->for($confirmedUser)->confirmed()->create();
        Registration::factory()->for($event)->for($pendingUser)->pending()->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', ['event' => $event, 'status' => 'pending_verification']))
            ->assertOk();

        $content = $response->streamedContent();

        expect($content)->toContain('Siti Menunggu')
            ->and($content)->not->toContain('Budi Terkonfirmasi');
    });

    test('ekspor mendukung filter pencarian dan pengurutan data', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $user1 = User::factory()->umb()->create(['name' => 'Zulfa Amelia', 'email' => 'zulfa.amelia@mercubuana.ac.id', 'nim' => '41522010099']);
        $user2 = User::factory()->umb()->create(['name' => 'Andi Pratama', 'email' => 'andi.pratama@mercubuana.ac.id', 'nim' => '41522010001']);

        Registration::factory()->for($event)->for($user1)->confirmed()->create();
        Registration::factory()->for($event)->for($user2)->confirmed()->create();

        // 1. Filter pencarian
        $responseSearch = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', ['event' => $event, 'search' => 'Zulfa']))
            ->assertOk();

        $contentSearch = $responseSearch->streamedContent();
        expect($contentSearch)->toContain('Zulfa Amelia')
            ->and($contentSearch)->not->toContain('Andi Pratama');

        // 2. Pengurutan nama asc
        $responseSort = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', ['event' => $event, 'sort' => 'nama_asc']))
            ->assertOk();

        $contentSort = $responseSort->streamedContent();
        $posAndi = strpos($contentSort, 'Andi Pratama');
        $posZulfa = strpos($contentSort, 'Zulfa Amelia');

        expect($posAndi)->toBeLessThan($posZulfa);
    });

    // =========================================================================
    // 4. Proteksi CSV / Formula Injection (CWE-1236, E-43, F-25)
    // =========================================================================

    test('melindungi berkas CSV dari serangan Formula Injection dengan menambahkan prefiks petik tunggal', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        // Pengguna dengan masukan berbahaya diawali =, +, -, @
        $maliciousUser = User::factory()->umb()->create([
            'name' => '=SUM(A1:B10)',
            'phone' => '+6281299998888',
            'institution_name' => '@dangerMacro',
        ]);

        Registration::factory()->for($event)->for($maliciousUser)->confirmed()->create([
            'ticket_code' => '-TK-HACK',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk();

        $content = $response->streamedContent();

        // Seluruh masukan diawali karakter berbahaya harus diberi prefiks '
        expect($content)->toContain("'=SUM(A1:B10)")
            ->and($content)->toContain("'+6281299998888")
            ->and($content)->toContain("'-TK-HACK");
    });

    test('helper escapeCsvCell menangani berbagai masukan dengan aman', function () {
        expect(ExportRegistrationsCsv::escapeCsvCell(null))->toBe('')
            ->and(ExportRegistrationsCsv::escapeCsvCell(''))->toBe('')
            ->and(ExportRegistrationsCsv::escapeCsvCell('Ahmad Dahlan'))->toBe('Ahmad Dahlan')
            ->and(ExportRegistrationsCsv::escapeCsvCell('=1+1'))->toBe("'".'=1+1')
            ->and(ExportRegistrationsCsv::escapeCsvCell('+628123'))->toBe("'".'+628123')
            ->and(ExportRegistrationsCsv::escapeCsvCell('-20'))->toBe("'".'-20')
            ->and(ExportRegistrationsCsv::escapeCsvCell('@echo'))->toBe("'".'@echo')
            ->and(ExportRegistrationsCsv::escapeCsvCell("\tcmd"))->toBe("'"."\tcmd")
            ->and(ExportRegistrationsCsv::escapeCsvCell("\rcmd"))->toBe("'"."\rcmd");
    });

    // =========================================================================
    // 5. Format Data Mahasiswa UMB vs Eksternal
    // =========================================================================

    test('format data mahasiswa UMB dan peserta eksternal tampil akurat di CSV', function () {
        ['user' => $panitia, 'organization' => $org] = createCsvExportOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $prodi = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'code' => '415',
            'name' => 'Teknik Informatika',
        ]);

        // 1. Mahasiswa UMB
        $umbUser = User::factory()->umb()->create([
            'name' => 'Mahasiswa UMB Asli',
            'nim' => '41524010050',
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
            'phone' => '081234567890',
        ]);

        // 2. Peserta Eksternal
        $extUser = User::factory()->external()->create([
            'name' => 'Peserta Kampus Luar',
            'institution_name' => 'Universitas Indonesia',
            'phone' => '089876543210',
        ]);

        Registration::factory()->for($event)->for($umbUser)->confirmed()->create();
        Registration::factory()->for($event)->for($extUser)->confirmed()->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.csv', $event))
            ->assertOk();

        $content = $response->streamedContent();

        // UMB
        expect($content)->toContain('Mahasiswa UMB Asli')
            ->and($content)->toContain('41524010050')
            ->and($content)->toContain('Teknik Informatika')
            ->and($content)->toContain('2024');

        // Eksternal
        expect($content)->toContain('Peserta Kampus Luar')
            ->and($content)->toContain('Universitas Indonesia')
            ->and($content)->toContain('-');
    });
});
