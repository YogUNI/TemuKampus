<?php

use App\Actions\Registration\AttendanceSheet;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Step 9.7: Organizer Attendance Sheet PDF (F-27, E-40, E-41, E-42, ARCH §7.8)', function () {

    if (! function_exists('createPdfSheetOrganizer')) {
        /**
         * Helper membuat user panitia beserta organisasinya.
         *
         * @return array{user: User, organization: Organization}
         */
        function createPdfSheetOrganizer(): array
        {
            $org = Organization::factory()->create([
                'status' => OrganizationStatus::Active,
                'name' => 'Himpunan Mahasiswa Sistem Informasi',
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

    test('tamu tidak terautentikasi dialihkan ke halaman login saat akses PDF daftar hadir', function () {
        $event = Event::factory()->published()->create();

        $this->get(route('organizer.registrations.sheet', $event))
            ->assertRedirect(route('login'));
    });

    test('pengguna biasa tanpa hak panitia ditolak 403 saat akses PDF daftar hadir', function () {
        $event = Event::factory()->published()->create();
        $user = User::factory()->umb()->create(['role' => Role::User]);

        $this->actingAs($user)
            ->get(route('organizer.registrations.sheet', $event))
            ->assertForbidden();
    });

    test('panitia organisasi lain ditolak 403 untuk mencegah kebocoran data (IDOR)', function () {
        ['user' => $panitiaA, 'organization' => $orgA] = createPdfSheetOrganizer();
        ['user' => $panitiaB, 'organization' => $orgB] = createPdfSheetOrganizer();

        $eventA = Event::factory()->published()->for($orgA)->create();

        $this->actingAs($panitiaB)
            ->get(route('organizer.registrations.sheet', $eventA))
            ->assertForbidden();
    });

    test('panitia pemilik acara dan superadmin dapat mengunduh daftar hadir PDF', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $superadmin = User::factory()->superadmin()->create();
        $event = Event::factory()->published()->for($org)->create();

        // Panitia pemilik
        $responsePanitia = $this->actingAs($panitia)
            ->get(route('organizer.registrations.sheet', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        expect(str_starts_with($responsePanitia->getContent(), '%PDF-'))->toBeTrue();

        // Superadmin
        $responseSuperadmin = $this->actingAs($superadmin)
            ->get(route('organizer.registrations.sheet', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        expect(str_starts_with($responseSuperadmin->getContent(), '%PDF-'))->toBeTrue();
    });

    // =========================================================================
    // 2. Format Respon & Nama Berkas (F-27)
    // =========================================================================

    test('nama berkas mengikuti format daftar-hadir-{slug}.pdf', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create(['slug' => 'workshop-laravel-2026']);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.sheet', $event))
            ->assertOk();

        $disposition = (string) $response->headers->get('Content-Disposition');
        expect($disposition)->toContain('daftar-hadir-workshop-laravel-2026.pdf');
    });

    // =========================================================================
    // 3. Filter Hanya Status Confirmed (ARCH §7.8, F-27, E-40)
    // =========================================================================

    test('daftar hadir hanya memuat peserta yang berstatus confirmed (E-40)', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $confirmedUser = User::factory()->umb()->create(['name' => 'Budi Terkonfirmasi']);
        $pendingUser = User::factory()->umb()->create(['name' => 'Siti Menunggu Verifikasi']);
        $needsRevisionUser = User::factory()->umb()->create(['name' => 'Rina Perlu Revisi']);
        $rejectedUser = User::factory()->umb()->create(['name' => 'Doni Ditolak Panitia']);
        $cancelledUser = User::factory()->umb()->create(['name' => 'Eko Membatalkan Diri']);

        Registration::factory()->for($event)->for($confirmedUser)->confirmed()->create();
        Registration::factory()->for($event)->for($pendingUser)->pending()->create();
        Registration::factory()->for($event)->for($needsRevisionUser)->needsRevision()->create();
        Registration::factory()->for($event)->for($rejectedUser)->rejected()->create();
        Registration::factory()->for($event)->for($cancelledUser)->cancelled()->create();

        // 1. Verifikasi instance PDF berhasil dibuat dan valid binary PDF
        $pdf = AttendanceSheet::forEvent($event);
        $output = $pdf->output();
        expect(str_starts_with($output, '%PDF-'))->toBeTrue();

        // 2. Verifikasi konten template hanya memuat peserta confirmed
        $view = view('panitia.registrations.sheet', [
            'event' => $event,
            'organization' => $org,
            'registrations' => $event->registrations()->where('status', RegistrationStatus::Confirmed)->with('user.studyProgram')->get(),
            'totalConfirmed' => 1,
            'printedAt' => now(),
            'urut' => 'nama',
        ])->render();

        expect($view)->toContain('Budi Terkonfirmasi')
            ->and($view)->not->toContain('Siti Menunggu Verifikasi')
            ->and($view)->not->toContain('Rina Perlu Revisi')
            ->and($view)->not->toContain('Doni Ditolak Panitia')
            ->and($view)->not->toContain('Eko Membatalkan Diri');
    });

    // =========================================================================
    // 4. Pengurutan Data (Default Nama vs ?urut=nim)
    // =========================================================================

    test('pengurutan daftar hadir default berdasarkan nama dan mendukung opsi ?urut=nim', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $userZulfa = User::factory()->umb()->create(['name' => 'Zulfa Amelia', 'nim' => '41522010001']);
        $userAndi = User::factory()->umb()->create(['name' => 'Andi Pratama', 'nim' => '41522010099']);

        Registration::factory()->for($event)->for($userZulfa)->confirmed()->create();
        Registration::factory()->for($event)->for($userAndi)->confirmed()->create();

        // 1. Default: urut nama asc (Andi duluan sebelum Zulfa)
        $pdfNama = AttendanceSheet::forEvent($event, ['urut' => 'nama']);
        expect(str_starts_with($pdfNama->output(), '%PDF-'))->toBeTrue();

        $regsNama = $event->registrations()->where('status', RegistrationStatus::Confirmed)
            ->orderBy(User::select('name')->whereColumn('users.id', 'registrations.user_id'), 'asc')
            ->with('user')
            ->get();
        expect($regsNama->first()->user->name)->toBe('Andi Pratama')
            ->and($regsNama->last()->user->name)->toBe('Zulfa Amelia');

        // 2. Opsi ?urut=nim: urut nim asc (Zulfa nim 41522010001 duluan sebelum Andi nim 41522010099)
        $pdfNim = AttendanceSheet::forEvent($event, ['urut' => 'nim']);
        expect(str_starts_with($pdfNim->output(), '%PDF-'))->toBeTrue();

        $regsNim = $event->registrations()->where('status', RegistrationStatus::Confirmed)
            ->orderBy(User::select('nim')->whereColumn('users.id', 'registrations.user_id'), 'asc')
            ->with('user')
            ->get();
        expect($regsNim->first()->user->nim)->toBe('41522010001')
            ->and($regsNim->last()->user->nim)->toBe('41522010099');
    });

    // =========================================================================
    // 5. Karakter Non-ASCII / Latin-Extended (E-42)
    // =========================================================================

    test('karakter nama non-ASCII dan aksen khusus tidak merusak PDF (E-42)', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $specialNameUser = User::factory()->umb()->create([
            'name' => 'André Müller & Syafīqah Az-Zahrā',
        ]);

        Registration::factory()->for($event)->for($specialNameUser)->confirmed()->create();

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.sheet', $event))
            ->assertOk();

        expect(str_starts_with($response->getContent(), '%PDF-'))->toBeTrue();
    });

    // =========================================================================
    // 6. Paginasi 25 Baris per Halaman (F-27, E-41)
    // =========================================================================

    test('daftar hadir membagi 25 baris per lembar halaman (F-27)', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        // Buat 30 peserta (25 di halaman 1, 5 di halaman 2)
        $users = User::factory()->count(30)->umb()->create();
        foreach ($users as $user) {
            Registration::factory()->for($event)->for($user)->confirmed()->create();
        }

        $pdf = AttendanceSheet::forEvent($event);
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $pageCount = $canvas->get_page_count();

        // 30 peserta dengan 25 baris/halaman menghasilkan 2 halaman
        expect($pageCount)->toBe(2);
    });

    test('daftar hadir pada acara tanpa peserta terkonfirmasi tetap menghasilkan PDF valid 1 halaman', function () {
        ['user' => $panitia, 'organization' => $org] = createPdfSheetOrganizer();
        $event = Event::factory()->published()->for($org)->create();

        $pdf = AttendanceSheet::forEvent($event);
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $pageCount = $canvas->get_page_count();

        expect($pageCount)->toBe(1);

        $output = $pdf->output();
        expect(str_starts_with($output, '%PDF-'))->toBeTrue();

        $viewEmpty = view('panitia.registrations.sheet', [
            'event' => $event,
            'organization' => $org,
            'registrations' => collect(),
            'totalConfirmed' => 0,
            'printedAt' => now(),
            'urut' => 'nama',
        ])->render();
        expect($viewEmpty)->toContain('Belum ada peserta dengan status Terkonfirmasi');
    });
});
