<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Step 9.5: Anti-Fraud Guidance (Duplicate Hash Warning BR-22 & Nominal Matching)', function () {

    if (! function_exists('createAntiFraudOrg')) {
        /**
         * Helper membuat organisasi dan panitia.
         *
         * @return array{user: User, organization: Organization}
         */
        function createAntiFraudOrg(string $name = 'Himpunan Mahasiswa Informatika'): array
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

    test('antrean verifikasi menampilkan peringatan hash duplikat BR-22 beserta data pendaftaran konflik', function () {
        ['user' => $panitia, 'organization' => $org] = createAntiFraudOrg();

        $event = Event::factory()->published()->paid(50000)->for($org)->create([
            'payment_bank_name' => 'Bank Central Asia (BCA)',
            'payment_account_number' => '1234567890',
            'payment_account_name' => 'HMTI Mercu Buana',
        ]);

        $sharedHash = hash('sha256', 'struk-transfer-sama-123.jpg');

        $user1 = User::factory()->umb()->create(['name' => 'Pendaftar Pertama', 'nim' => '41522010001']);
        $user2 = User::factory()->umb()->create(['name' => 'Pendaftar Kedua', 'nim' => '41522010002']);

        // Pendaftaran 1 (sudah terdaftar duluan)
        $reg1 = Registration::factory()->for($event)->for($user1)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file1.jpg',
            'amount_due' => 50123,
            'unique_code' => 123,
        ]);

        // Pendaftaran 2 (mengunggah berkas yang identik)
        $reg2 = Registration::factory()->for($event)->for($user2)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file2.jpg',
            'amount_due' => 50456,
            'unique_code' => 456,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'selected' => $reg2->id]))
            ->assertOk();

        // 1. Badge Hash Duplikat di panel antrean kiri
        $response->assertSee('Hash Duplikat');

        // 2. Banner peringatan anti-fraud BR-22 di panel kanan
        $response->assertSee('Peringatan Berkas Duplikat Terdeteksi (BR-22)')
            ->assertSee('Pendaftar Pertama')
            ->assertSee('41522010001')
            ->assertSee($reg1->ticket_code)
            ->assertSee('Acara Sama')
            ->assertSee('Tolak Karena Duplikasi (BR-22)');

        // 3. Tautan langsung menuju item konflik di antrean
        $conflictUrl = route('organizer.verification.index', [$event, 'selected' => $reg1->id]);
        $response->assertSee($conflictUrl);
    });

    test('peringatan risiko kritis muncul bila bukti pembayaran sudah terkonfirmasi pada peserta lain', function () {
        ['user' => $panitia, 'organization' => $org] = createAntiFraudOrg();
        $event = Event::factory()->published()->paid(75000)->for($org)->create();

        $sharedHash = hash('sha256', 'struk-sudah-diterima.png');

        $userConfirmed = User::factory()->umb()->create(['name' => 'Peserta Sah']);
        $userDuplicate = User::factory()->umb()->create(['name' => 'Peserta Pelaku']);

        // Pendaftaran pertama sudah confirmed
        $regConfirmed = Registration::factory()->for($event)->for($userConfirmed)->confirmed()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file-sah.png',
        ]);

        // Pendaftaran kedua baru masuk dengan hash sama
        $regDuplicate = Registration::factory()->for($event)->for($userDuplicate)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/file-duplikat.png',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'selected' => $regDuplicate->id]))
            ->assertOk();

        // Indikator risiko kritis
        $response->assertSee('Tingkat Risiko: KRITIS')
            ->assertSee('SUDAH TERKONFIRMASI')
            ->assertSee($regConfirmed->user->name);
    });

    test('peringatan mendeteksi penggunaan bukti pembayaran pada acara lain (cross-event fraud)', function () {
        ['user' => $panitia, 'organization' => $org] = createAntiFraudOrg();

        $eventA = Event::factory()->published()->paid(50000)->for($org)->create(['title' => 'Seminar AI 2026']);
        $eventB = Event::factory()->published()->paid(50000)->for($org)->create(['title' => 'Workshop Cybersecurity']);

        $sharedHash = hash('sha256', 'cross-event-receipt.jpg');

        // Pendaftaran di Event A
        $regA = Registration::factory()->for($eventA)->confirmed()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/seminar.jpg',
        ]);

        // Pendaftaran di Event B memakai bukti yang sama
        $regB = Registration::factory()->for($eventB)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/workshop.jpg',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $eventB, 'selected' => $regB->id]))
            ->assertOk();

        // Menampilkan acara lain dan judul event terkait
        $response->assertSee('Acara Lain')
            ->assertSee('Seminar AI 2026')
            ->assertSee($regA->user->name);
    });

    test('tabel peserta pendaftaran menampilkan badge indikator hash duplikat', function () {
        ['user' => $panitia, 'organization' => $org] = createAntiFraudOrg();
        $event = Event::factory()->published()->paid(50000)->for($org)->create();

        $sharedHash = hash('sha256', 'struk-kembar.jpg');

        $reg1 = Registration::factory()->for($event)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/r1.jpg',
        ]);

        $reg2 = Registration::factory()->for($event)->pending()->create([
            'payment_proof_hash' => $sharedHash,
            'payment_proof_path' => 'proofs/r2.jpg',
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.index', $event))
            ->assertOk();

        $response->assertSee('Hash Duplikat');
    });

    test('panel kanan menampilkan nominal seharusnya, rincian kode unik, rekening tujuan, dan panduan rekonsiliasi', function () {
        ['user' => $panitia, 'organization' => $org] = createAntiFraudOrg();

        $event = Event::factory()->published()->paid(60000)->for($org)->create([
            'payment_bank_name' => 'Bank Mandiri',
            'payment_account_number' => '1370012345678',
            'payment_account_name' => 'BEM Fasilkom',
            'payment_qris_path' => 'qris/sample.png',
        ]);

        $registration = Registration::factory()->for($event)->pending()->create([
            'amount_due' => 60789,
            'unique_code' => 789,
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.verification.index', ['event' => $event, 'selected' => $registration->id]))
            ->assertOk();

        // 1. Tampilan Nominal Seharusnya
        $response->assertSee(Rupiah::format(60789))
            ->assertSee('+789')
            ->assertSee(Rupiah::format(60000))
            ->assertSee('Salin Total Tagihan')
            ->assertSee('Salin Harga Dasar');

        // 2. Tampilan Rekening Tujuan
        $response->assertSee('Bank Mandiri')
            ->assertSee('1370012345678')
            ->assertSee('BEM Fasilkom')
            ->assertSee('Mendukung QRIS');

        // 3. Panduan Rekonsiliasi & Uji Angka Mutasi (F-19, E-29)
        $response->assertSee('Panduan Rekonsiliasi (F-19, E-29)')
            ->assertSee('Uji Angka Mutasi Rekening:');
    });
});
