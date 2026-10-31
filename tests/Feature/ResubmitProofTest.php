<?php

use App\Actions\Registration\ResubmitProof;
use App\Enums\EventFormat;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(ProofStorage::DISK);

    $this->user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->otherUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567891',
    ]);

    $this->org = Organization::factory()->create([
        'name' => 'BEM Mercu Buana',
        'contact_email' => 'panitia@org.mercubuana.ac.id',
    ]);

    $this->event = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'title' => 'Seminar Teknologi Cloud',
        'format' => EventFormat::Offline,
        'location_name' => 'Auditorium Tower UMB',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(4),
        'quota' => 50,
    ]);
});

test('tamu (guest) yang mencoba unggah ulang bukti diarahkan ke login', function () {
    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $file = UploadedFile::fake()->image('bukti_baru.jpg', 400, 400);

    $response = $this->post(route('tickets.proof.update', $registration->ticket_code), [
        'payment_proof' => $file,
    ]);

    $response->assertRedirect(route('login'));
});

test('pengguna lain tidak dapat mengunggah ulang bukti dan mendapat 404 (E-37, F-23)', function () {
    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $file = UploadedFile::fake()->image('bukti_baru.jpg', 400, 400);

    $response = $this->actingAs($this->otherUser)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $file,
        ]);

    $response->assertNotFound();
});

test('kode tiket fiktif mengembalikan 404 saat unggah ulang bukti', function () {
    $file = UploadedFile::fake()->image('bukti_baru.jpg', 400, 400);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.proof.update', 'TK-NONEXISTENT'), [
            'payment_proof' => $file,
        ]);

    $response->assertNotFound();
});

test('peserta dapat mengunggah ulang bukti saat status needs_revision, file lama terhapus dan status menjadi pending_verification (F-23)', function () {
    // Siapkan file lama di disk
    $oldProofPath = "{$this->event->id}/old_proof.jpg";
    Storage::disk(ProofStorage::DISK)->put($oldProofPath, 'old_content_bytes');

    $registration = Registration::factory()->needsRevision('Bukti buram, mohon kirim ulang yang jelas.')->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => $oldProofPath,
        'payment_proof_hash' => hash('sha256', 'old_content_bytes'),
        'verified_at' => now()->subDay(),
        'verified_by' => $this->otherUser->id,
    ]);

    $newFile = UploadedFile::fake()->image('bukti_baru_jelas.png', 500, 500);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $newFile,
        ]);

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
    $response->assertSessionHas('success', __('ticket.resubmit_success'));

    $registration->refresh();

    // 1. Status kembali ke pending_verification
    expect($registration->status)->toBe(RegistrationStatus::PendingVerification);

    // 2. Verified_* dan review_note dikosongkan di baris registrasi
    expect($registration->verified_at)->toBeNull();
    expect($registration->verified_by)->toBeNull();
    expect($registration->review_note)->toBeNull();

    // 3. File lama terhapus dari disk
    expect(Storage::disk(ProofStorage::DISK)->exists($oldProofPath))->toBeFalse();

    // 4. File baru tersimpan di disk
    expect($registration->payment_proof_path)->not->toBe($oldProofPath);
    expect(Storage::disk(ProofStorage::DISK)->exists($registration->payment_proof_path))->toBeTrue();
    expect($registration->payment_proof_hash)->not->toBeNull();

    // 5. Riwayat transisi status tercatat dengan catatan revisi lama dipertahankan
    $lastLog = RegistrationStatusLog::query()
        ->where('registration_id', $registration->id)
        ->latest('id')
        ->first();

    expect($lastLog)->not->toBeNull();
    expect($lastLog->from_status)->toBe(RegistrationStatus::NeedsRevision->value);
    expect($lastLog->to_status)->toBe(RegistrationStatus::PendingVerification->value);
    expect($lastLog->actor_id)->toBe($this->user->id);
    expect($lastLog->note)->toContain('Catatan revisi sebelumnya: "Bukti buram, mohon kirim ulang yang jelas."');
});

test('unggah ulang bukti ditolak bila status bukan needs_revision (F-23)', function () {
    $file = UploadedFile::fake()->image('bukti.jpg', 400, 400);

    // Kasus 1: Status pending_verification
    $pendingReg = Registration::factory()->pending()->create([
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $pendingReg->ticket_code), [
            'payment_proof' => $file,
        ])
        ->assertForbidden();

    // Kasus 2: Status confirmed
    $confirmedReg = Registration::factory()->confirmed()->create([
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $confirmedReg->ticket_code), [
            'payment_proof' => $file,
        ])
        ->assertForbidden();

    // Kasus 3: Status rejected
    $rejectedReg = Registration::factory()->rejected()->create([
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $rejectedReg->ticket_code), [
            'payment_proof' => $file,
        ])
        ->assertForbidden();
});

test('batas pengiriman ulang maksimal 5 kali; percobaan ke-6 ditolak (E-38, F-23)', function () {
    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    // Simulasikan 5 kali riwayat pengiriman ulang sebelumnya
    for ($i = 1; $i <= 5; $i++) {
        RegistrationStatusLog::create([
            'registration_id' => $registration->id,
            'from_status' => RegistrationStatus::NeedsRevision->value,
            'to_status' => RegistrationStatus::PendingVerification->value,
            'actor_id' => $this->user->id,
            'note' => "Unggah ulang ke-{$i}",
        ]);
    }

    expect($registration->resubmitCount())->toBe(5);
    expect($registration->canResubmitProof())->toBeFalse();

    $file = UploadedFile::fake()->image('bukti_ke_6.jpg', 400, 400);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $file,
        ]);

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
    $response->assertSessionHas('error', __('registration.errors.RESUBMIT_LIMIT'));

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::NeedsRevision);
});

test('validasi file bukti: wajib diisi, berupa gambar JPG/PNG/WebP, maksimal 4 MB, minimal 300x300 (F-19, F-23)', function () {
    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    // 1. Tanpa file
    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [])
        ->assertSessionHasErrors(['payment_proof']);

    // 2. Format bukan gambar (PDF / text)
    $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');
    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $pdfFile,
        ])
        ->assertSessionHasErrors(['payment_proof']);

    // 3. Ukuran melebihi 4 MB (5 MB)
    $largeFile = UploadedFile::fake()->image('besar.jpg', 600, 600)->size(5000);
    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $largeFile,
        ])
        ->assertSessionHasErrors(['payment_proof']);

    // 4. Dimensi gambar terlalu kecil (200x200 < 300x300)
    $smallImage = UploadedFile::fake()->image('kecil.jpg', 200, 200);
    $this->actingAs($this->user)
        ->post(route('tickets.proof.update', $registration->ticket_code), [
            'payment_proof' => $smallImage,
        ])
        ->assertSessionHasErrors(['payment_proof']);
});

test('jika transaksi database gagal, berkas bukti baru yang diunggah otomatis dibersihkan dari disk', function () {
    $action = app(ResubmitProof::class);

    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $file = UploadedFile::fake()->image('bukti_fail.jpg', 400, 400);

    // Paksa kegagalan pada save() atau DB
    DB::shouldReceive('transaction')
        ->once()
        ->andThrow(new RuntimeException('Simulated database crash'));

    try {
        $action->handle($registration, $this->user, $file);
        $this->fail('Expected exception was not thrown');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated database crash');
    }

    // Pastikan tidak ada berkas tersisa di disk
    expect(Storage::disk(ProofStorage::DISK)->allFiles())->toBeEmpty();
});

test('tampilan halaman tiket memuat modal kirim bukti baru saat status needs_revision dan kuota resubmit belum penuh (F-23)', function () {
    $this->withoutVite();

    $registration = Registration::factory()->needsRevision('Nominal transfer tidak sesuai kode unik.')->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee(__('ticket.detail.revision_title'))
        ->assertSee('Nominal transfer tidak sesuai kode unik.')
        ->assertSee(__('ticket.detail.resubmit_btn'))
        ->assertSee(__('ticket.detail.resubmit_modal_title'))
        ->assertSee(route('tickets.proof.update', $registration->ticket_code));
});

test('tampilan halaman tiket menampilkan badge riwayat pengiriman ulang (F-23)', function () {
    $this->withoutVite();

    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    // 2 kali pengiriman ulang sebelumnya
    RegistrationStatusLog::create([
        'registration_id' => $registration->id,
        'from_status' => RegistrationStatus::NeedsRevision->value,
        'to_status' => RegistrationStatus::PendingVerification->value,
        'actor_id' => $this->user->id,
        'note' => 'Pengiriman 1',
    ]);
    RegistrationStatusLog::create([
        'registration_id' => $registration->id,
        'from_status' => RegistrationStatus::NeedsRevision->value,
        'to_status' => RegistrationStatus::PendingVerification->value,
        'actor_id' => $this->user->id,
        'note' => 'Pengiriman 2',
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee(__('ticket.detail.resubmit_count_badge', ['current' => 3, 'max' => 5]));
});

test('tampilan halaman tiket menampilkan peringatan batas pengiriman dan menyembunyikan tombol kirim saat batas 5 kali tercapai (F-23)', function () {
    $this->withoutVite();

    $registration = Registration::factory()->needsRevision()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        RegistrationStatusLog::create([
            'registration_id' => $registration->id,
            'from_status' => RegistrationStatus::NeedsRevision->value,
            'to_status' => RegistrationStatus::PendingVerification->value,
            'actor_id' => $this->user->id,
            'note' => "Pengiriman {$i}",
        ]);
    }

    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee(__('ticket.detail.resubmit_limit_reached'))
        ->assertDontSee(__('ticket.detail.resubmit_modal_title'))
        ->assertDontSee(route('tickets.proof.update', $registration->ticket_code));
});
