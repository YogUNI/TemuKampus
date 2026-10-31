<?php

use App\Enums\AccountType;
use App\Enums\Audience;
use App\Enums\OrganizationRole;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\EligibilityChecker;
use App\Services\ProofStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Sub-step 8.9: Test Lengkap Area Pendaftaran (ARCHITECTURE §14)
|--------------------------------------------------------------------------
| 1. Data-driven eligibility test (15 kombinasi BR-04)
| 2. Pencegahan query N+1 pada halaman Tiket Saya (/tiket)
| 3. Brute force ticket code & proteksi anti-enumerasi (E-37)
| 4. Header keamanan & privasi bukti bayar terotorisasi (Arch §12, §13)
*/

// =========================================================================
// 1. DATA-DRIVEN ELIGIBILITY TEST (15 KOMBINASI BR-04)
// =========================================================================

describe('Sub-step 8.9 - Area 1: Data-Driven Eligibility 15 Kombinasi (BR-04, ARCHITECTURE §7.2 & §14)', function () {
    beforeEach(function () {
        $this->checker = app(EligibilityChecker::class);

        $this->facultyFasilkom = Faculty::factory()->create(['name' => 'FASILKOM']);
        $this->facultyTeknik = Faculty::factory()->create(['name' => 'Teknik']);
        $this->facultyEkonomi = Faculty::factory()->create(['name' => 'FEB']);

        $this->prodiTI = StudyProgram::factory()->create([
            'name' => 'Teknik Informatika',
            'code' => '415',
            'faculty_id' => $this->facultyFasilkom->id,
        ]);
        $this->prodiSI = StudyProgram::factory()->create([
            'name' => 'Sistem Informasi',
            'code' => '418',
            'faculty_id' => $this->facultyFasilkom->id,
        ]);
        $this->prodiSipil = StudyProgram::factory()->create([
            'name' => 'Teknik Sipil',
            'code' => '411',
            'faculty_id' => $this->facultyTeknik->id,
        ]);
    });

    test('evaluasi 15 kombinasi eligibility pada EligibilityChecker dan scope Event::eligibleFor', function (
        string $caseTitle,
        string $audience,
        array $eventConfig, // ['faculties' => bool, 'programs' => bool, 'cohort_min' => int, 'cohort_max' => int]
        array $userConfig,  // ['type' => 'umb'|'external', 'verified' => bool, 'prodi' => 'TI'|'SI'|'Sipil'|null, 'cohort' => int]
        bool $expectedEligible
    ) {
        // Buat Event sesuai konfigurasi
        $event = Event::factory()->published()->create([
            'audience' => $audience,
            'cohort_min' => $eventConfig['cohort_min'] ?? null,
            'cohort_max' => $eventConfig['cohort_max'] ?? null,
        ]);

        if (! empty($eventConfig['attach_faculty'])) {
            $event->faculties()->attach($this->facultyFasilkom->id);
        }
        if (! empty($eventConfig['attach_prodi'])) {
            $prodiToAttach = match ($eventConfig['attach_prodi']) {
                'Sipil' => $this->prodiSipil->id,
                'SI' => $this->prodiSI->id,
                default => $this->prodiTI->id,
            };
            $event->studyPrograms()->attach($prodiToAttach);
        }

        // Buat User sesuai konfigurasi
        $studyProgramId = match ($userConfig['prodi'] ?? null) {
            'TI' => $this->prodiTI->id,
            'SI' => $this->prodiSI->id,
            'Sipil' => $this->prodiSipil->id,
            default => null,
        };

        $user = User::factory()->create([
            'account_type' => $userConfig['type'] === 'umb' ? AccountType::Umb : AccountType::External,
            'email_verified_at' => ($userConfig['verified'] ?? true) ? now() : null,
            'study_program_id' => $studyProgramId,
            'cohort_year' => $userConfig['cohort'] ?? 2024,
            'phone' => '081234567890',
        ]);

        // Cek keselarasan EligibilityChecker (Service)
        $serviceResult = $this->checker->check($user, $event);
        expect($serviceResult->ok)->toBe($expectedEligible, "EligibilityChecker mismatch pada kasus: {$caseTitle}");

        // Cek keselarasan Event::eligibleFor (Scope SQL)
        $scopeResult = Event::query()->whereKey($event->id)->eligibleFor($user)->exists();
        expect($scopeResult)->toBe($expectedEligible, "Event::eligibleFor scope mismatch pada kasus: {$caseTitle}");
    })->with([
        // Kombinasi 1: Event publik + mahasiswa UMB terverifikasi -> Eligible
        [
            'caseTitle' => 'Kombinasi 1: Publik + Mahasiswa UMB terverifikasi',
            'audience' => Audience::Public->value,
            'eventConfig' => [],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 2: Event publik + peserta eksternal terverifikasi -> Eligible
        [
            'caseTitle' => 'Kombinasi 2: Publik + Peserta Eksternal terverifikasi',
            'audience' => Audience::Public->value,
            'eventConfig' => [],
            'userConfig' => ['type' => 'external', 'verified' => true, 'prodi' => null, 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 3: Event publik + peserta eksternal belum verifikasi email -> Ineligible
        [
            'caseTitle' => 'Kombinasi 3: Publik + Peserta Eksternal belum verifikasi email',
            'audience' => Audience::Public->value,
            'eventConfig' => [],
            'userConfig' => ['type' => 'external', 'verified' => false, 'prodi' => null, 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 4: Event khusus UMB + mahasiswa UMB terverifikasi -> Eligible
        [
            'caseTitle' => 'Kombinasi 4: Khusus UMB + Mahasiswa UMB terverifikasi',
            'audience' => Audience::UmbOnly->value,
            'eventConfig' => [],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 5: Event khusus UMB + peserta eksternal terverifikasi -> Ineligible
        [
            'caseTitle' => 'Kombinasi 5: Khusus UMB + Peserta Eksternal',
            'audience' => Audience::UmbOnly->value,
            'eventConfig' => [],
            'userConfig' => ['type' => 'external', 'verified' => true, 'prodi' => null, 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 6: Event restricted + peserta eksternal -> Ineligible
        [
            'caseTitle' => 'Kombinasi 6: Restricted + Peserta Eksternal',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true],
            'userConfig' => ['type' => 'external', 'verified' => true, 'prodi' => null, 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 7: Event restricted + mahasiswa UMB prodi tak dikenal (null) -> Ineligible
        [
            'caseTitle' => 'Kombinasi 7: Restricted + Mahasiswa UMB prodi tak dikenal',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => null, 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 8: Event restricted fakultas FASILKOM + mahasiswa TI (anggota FASILKOM) -> Eligible
        [
            'caseTitle' => 'Kombinasi 8: Restricted Fakultas FASILKOM + Mahasiswa TI',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_faculty' => true],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 9: Event restricted fakultas FASILKOM + mahasiswa Sipil (Teknik) -> Ineligible
        [
            'caseTitle' => 'Kombinasi 9: Restricted Fakultas FASILKOM + Mahasiswa Sipil',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_faculty' => true],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'Sipil', 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 10: Event restricted prodi TI + mahasiswa TI -> Eligible
        [
            'caseTitle' => 'Kombinasi 10: Restricted Prodi TI + Mahasiswa TI',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 11: Event restricted prodi TI + mahasiswa SI (satu fakultas beda prodi) -> Ineligible
        [
            'caseTitle' => 'Kombinasi 11: Restricted Prodi TI + Mahasiswa SI',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'SI', 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        // Kombinasi 12: Event restricted FASILKOM atau Sipil + mahasiswa Sipil (semantik OR) -> Eligible
        [
            'caseTitle' => 'Kombinasi 12: Restricted FASILKOM atau Sipil + Mahasiswa Sipil',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_faculty' => true, 'attach_prodi' => 'Sipil'],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'Sipil', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 13: Event restricted angkatan 2023-2025 + mahasiswa angkatan 2024 -> Eligible
        [
            'caseTitle' => 'Kombinasi 13: Restricted Angkatan 2023-2025 + Angkatan 2024',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true, 'cohort_min' => 2023, 'cohort_max' => 2025],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        // Kombinasi 14: Event restricted angkatan 2023-2025 + mahasiswa angkatan 2022 (terlalu tua) -> Ineligible
        [
            'caseTitle' => 'Kombinasi 14: Restricted Angkatan 2023-2025 + Angkatan 2022',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true, 'cohort_min' => 2023, 'cohort_max' => 2025],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2022],
            'expectedEligible' => false,
        ],
        // Kombinasi 15: Event restricted angkatan 2023-2025 + mahasiswa angkatan 2026 (terlalu muda) -> Ineligible
        [
            'caseTitle' => 'Kombinasi 15: Restricted Angkatan 2023-2025 + Angkatan 2026',
            'audience' => Audience::Restricted->value,
            'eventConfig' => ['attach_prodi' => true, 'cohort_min' => 2023, 'cohort_max' => 2025],
            'userConfig' => ['type' => 'umb', 'verified' => true, 'prodi' => 'TI', 'cohort' => 2026],
            'expectedEligible' => false,
        ],
    ]);
});

// =========================================================================
// 2. TEST N+1 QUERY PADA HALAMAN TIKET SAYA (/tiket)
// =========================================================================

describe('Sub-step 8.9 - Area 2: Deteksi N+1 Query pada Tiket Saya (/tiket) (ARCHITECTURE §14 & §15)', function () {
    test('halaman /tiket tidak mengalami N+1 query dan jumlah query tetap konstan terlepas dari jumlah tiket', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'phone' => '081234567890',
        ]);

        $category = Category::factory()->create();

        // Buat 8 pendaftaran untuk event & organisasi yang berbeda-beda
        for ($i = 0; $i < 8; $i++) {
            $org = Organization::factory()->create();
            $event = Event::factory()->published()->create([
                'organization_id' => $org->id,
                'category_id' => $category->id,
                'start_at' => now()->addDays($i + 1),
                'end_at' => now()->addDays($i + 1)->addHours(2),
            ]);

            Registration::factory()->confirmed()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
        }

        // Aktifkan pencegahan lazy loading bawaan Eloquent
        Model::preventLazyLoading(true);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($user)
            ->get(route('tickets.index', ['tab' => 'akan-datang']));

        $response->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Query count harus bounded (maksimal 8 query terlepas dari banyaknya tiket: user session/auth, status counts aggregation, counts tab, paginasi pendaftaran, eager load event, eager load organization, eager load category)
        expect(count($queries))->toBeLessThanOrEqual(8, 'Query N+1 terdeteksi pada Tiket Saya');
    });
});

// =========================================================================
// 3. BRUTE FORCE TICKET CODE & RATE LIMIT (E-37, ARCHITECTURE §14)
// =========================================================================

describe('Sub-step 8.9 - Area 3: Brute Force Ticket Code & Anti-Enumeration (E-37, ARCHITECTURE §14)', function () {
    beforeEach(function () {
        $this->user = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'phone' => '081234567890',
        ]);

        $this->otherUser = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'phone' => '081234567891',
        ]);

        $this->event = Event::factory()->published()->paid(50000)->create([
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
        ]);

        $this->otherRegistration = Registration::factory()->needsRevision()->create([
            'event_id' => $this->event->id,
            'user_id' => $this->otherUser->id,
        ]);
    });

    test('semua rute tiket mengembalikan 404 (bukan 403) bila diakses bukan oleh pemilik tiket untuk mencegah enumerasi kode tiket (E-37)', function () {
        $targetCode = $this->otherRegistration->ticket_code;

        // 1. GET detail tiket milik orang lain -> 404
        $this->actingAs($this->user)
            ->get(route('tickets.show', $targetCode))
            ->assertNotFound();

        // 2. GET bukti bayar milik orang lain -> 404
        $this->actingAs($this->user)
            ->get(route('tickets.proof.show', $targetCode))
            ->assertNotFound();

        // 3. POST pembatalan tiket milik orang lain -> 404
        $this->actingAs($this->user)
            ->post(route('tickets.cancel', $targetCode))
            ->assertNotFound();

        // 4. POST unggah ulang bukti milik orang lain -> 404
        $file = UploadedFile::fake()->image('bukti.jpg', 400, 400);
        $this->actingAs($this->user)
            ->post(route('tickets.proof.update', $targetCode), ['payment_proof' => $file])
            ->assertNotFound();
    });

    test('rute unggah ulang bukti dilindungi rate limiting throttle:upload (maksimal 10 per menit) (Arch §13 & §14)', function () {
        RateLimiter::clear('upload');

        $myRegistration = Registration::factory()->needsRevision()->create([
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg', 400, 400);

        // Lakukan 10 request pertama
        for ($i = 0; $i < 10; $i++) {
            $res = $this->actingAs($this->user)
                ->post(route('tickets.proof.update', $myRegistration->ticket_code), [
                    'payment_proof' => $file,
                ]);

            // Request ke-1 hingga 10 tidak boleh 429
            expect($res->status())->not->toBe(429);
        }

        // Request ke-11 harus diblokir oleh rate limiter upload (429 Too Many Requests)
        $rateLimitedResponse = $this->actingAs($this->user)
            ->post(route('tickets.proof.update', $myRegistration->ticket_code), [
                'payment_proof' => $file,
            ]);

        $rateLimitedResponse->assertStatus(429);
    });
});

// =========================================================================
// 4. TEST PRIVASI & HEADER KEAMANAN BUKTI BAYAR (ARCHITECTURE §12, §13, §14)
// =========================================================================

describe('Sub-step 8.9 - Area 4: Header Keamanan & Otorisasi Privasi Bukti Bayar (ARCHITECTURE §12, §13, §14)', function () {
    beforeEach(function () {
        Storage::fake(ProofStorage::DISK);

        $this->org = Organization::factory()->create();

        $this->event = Event::factory()->published()->paid(50000)->create([
            'organization_id' => $this->org->id,
        ]);

        $this->owner = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'phone' => '081234567890',
        ]);

        $this->proofPath = "{$this->event->id}/sample_proof.jpg";
        Storage::disk(ProofStorage::DISK)->put($this->proofPath, 'dummy_jpeg_binary_data');

        $this->registration = Registration::factory()->pending()->create([
            'event_id' => $this->event->id,
            'user_id' => $this->owner->id,
            'payment_proof_path' => $this->proofPath,
        ]);
    });

    test('pemilik sah dapat melihat bukti bayar dengan header keamanan nosniff, inline, dan private cache (Arch §12)', function () {
        $response = $this->actingAs($this->owner)
            ->get(route('tickets.proof.show', $this->registration->ticket_code));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'inline');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        expect($cacheControl)->toContain('private');
    });

    test('panitia penyelenggara dari organisasi acara dapat mengakses berkas bukti bayar peserta (F-25)', function () {
        $committee = User::factory()->create(['role' => Role::Admin]);
        $this->org->users()->attach($committee->id, ['role' => OrganizationRole::Staff]);

        $response = $this->actingAs($committee)
            ->get(route('tickets.proof.show', $this->registration->ticket_code));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'inline');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    });

    test('panitia dari organisasi LAIN ditolak saat mengakses bukti bayar acara organisasi ini (404 Not Found) (Arch §12, E-39)', function () {
        $otherOrg = Organization::factory()->create();
        $otherCommittee = User::factory()->create(['role' => Role::Admin]);
        $otherOrg->users()->attach($otherCommittee->id, ['role' => OrganizationRole::Staff]);

        $response = $this->actingAs($otherCommittee)
            ->get(route('tickets.proof.show', $this->registration->ticket_code));

        $response->assertNotFound();
    });

    test('superadmin dapat mengakses berkas bukti bayar semua acara (Arch §12)', function () {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)
            ->get(route('tickets.proof.show', $this->registration->ticket_code));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'inline');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    });

    test('tamu yang mengakses bukti bayar diarahkan ke login', function () {
        $response = $this->get(route('tickets.proof.show', $this->registration->ticket_code));

        $response->assertRedirect(route('login'));
    });
});
