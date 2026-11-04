<?php

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('proofs');
    Storage::fake('public');

    $this->faculty = Faculty::factory()->create();
    $this->prodi = StudyProgram::factory()->create([
        'faculty_id' => $this->faculty->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $this->org = Organization::factory()->create();

    // User mahasiswa UMB lengkap profilnya
    $this->user = User::factory()->umb()->create([
        'study_program_id' => $this->prodi->id,
        'cohort_year' => 2024,
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    // Event gratis aktif
    $this->freeEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => 50,
    ]);

    // Event berbayar aktif dengan kode unik
    $this->paidEvent = Event::factory()->published()->paid(50000, uniqueCode: true)->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'quota' => 50,
        'payment_bank_name' => 'BCA',
        'payment_account_number' => '1234567890',
        'payment_account_name' => 'Panitia TemuKampus',
    ]);
});

test('tamu (guest) diarahkan ke halaman login saat membuka form pendaftaran (F-19)', function () {
    $response = $this->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertRedirect(route('login'));
});

test('pengguna belum verifikasi email diarahkan ke halaman verifikasi email (F-19)', function () {
    $unverifiedUser = User::factory()->umb()->create([
        'email_verified_at' => null,
        'phone' => '081234567890',
    ]);

    $response = $this->actingAs($unverifiedUser)
        ->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertRedirect(route('verification.notice'));
});

test('pengguna dengan profil belum lengkap diarahkan untuk melengkapi profil (F-19)', function () {
    $incompleteUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => null, // profil tidak lengkap
    ]);

    $response = $this->actingAs($incompleteUser)
        ->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertRedirect(route('profile.show'));
});

test('GET form pendaftaran event gratis menampilkan ringkasan acara dan data peserta tanpa dropzone bayar (F-19)', function () {
    $response = $this->actingAs($this->user)
        ->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertOk()
        ->assertViewIs('events.register')
        ->assertSee($this->freeEvent->title)
        ->assertSee($this->user->name)
        ->assertSee($this->user->email)
        ->assertSee($this->user->phone)
        ->assertSee($this->user->nim)
        ->assertSee('Gratis')
        ->assertSee('Daftar Acara Sekarang')
        ->assertDontSee('Instruksi Pembayaran')
        ->assertDontSee('payment_proof');
});

test('GET form pendaftaran event berbayar menampilkan instruksi transfer, kode unik dipesan, dan dropzone bukti (F-19)', function () {
    $response = $this->actingAs($this->user)
        ->get(route('registrations.create', $this->paidEvent->slug));

    $response->assertOk()
        ->assertViewIs('events.register')
        ->assertSee($this->paidEvent->title)
        ->assertSee('Instruksi Pembayaran')
        ->assertSee('Total transfer tepat', false)
        ->assertSee('1234567890')
        ->assertSee('Panitia TemuKampus')
        ->assertSee('BCA')
        ->assertSee('Bukti Pembayaran')
        ->assertSee('payment_proof')
        ->assertSee('Kirim Pendaftaran');
});

test('GET form pendaftaran mengarahkan ke tiket bila pengguna sudah terdaftar aktif (F-19, E-25)', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->freeEvent->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
});

test('GET form pendaftaran mengarahkan kembali ke detail acara bila pendaftaran ditutup atau kuota penuh (F-19)', function () {
    $this->freeEvent->update(['registration_close_at' => now()->subHour()]);

    $response = $this->actingAs($this->user)
        ->get(route('registrations.create', $this->freeEvent->slug));

    $response->assertRedirect(route('events.show', $this->freeEvent->slug))
        ->assertSessionHas('warning');
});

test('POST pendaftaran event gratis berhasil mendaftarkan pengguna dan redirect ke tiket (F-19)', function () {
    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->freeEvent->slug), [
            'consent' => '1',
        ]);

    $registration = Registration::where('event_id', $this->freeEvent->id)
        ->where('user_id', $this->user->id)
        ->first();

    expect($registration)->not->toBeNull()
        ->and($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->amount_due)->toBe(0);

    $response->assertRedirect(route('tickets.show', $registration->ticket_code))
        ->assertSessionHas('success', __('registration.flash.registration_confirmed'));
});

test('POST pendaftaran gagal bila persetujuan data tidak dicentang (F-19)', function () {
    $response = $this->actingAs($this->user)
        ->from(route('registrations.create', $this->freeEvent->slug))
        ->post(route('registrations.store', $this->freeEvent->slug), [
            'consent' => '0',
        ]);

    $response->assertRedirect(route('registrations.create', $this->freeEvent->slug))
        ->assertSessionHasErrors(['consent']);

    expect(Registration::where('event_id', $this->freeEvent->id)->count())->toBe(0);
});

test('POST pendaftaran event berbayar gagal bila berkas bukti pembayaran tidak diunggah (F-19)', function () {
    $response = $this->actingAs($this->user)
        ->from(route('registrations.create', $this->paidEvent->slug))
        ->post(route('registrations.store', $this->paidEvent->slug), [
            'consent' => '1',
        ]);

    $response->assertRedirect(route('registrations.create', $this->paidEvent->slug))
        ->assertSessionHasErrors(['payment_proof']);

    expect(Registration::where('event_id', $this->paidEvent->id)->count())->toBe(0);
});

test('POST pendaftaran event berbayar sukses dengan bukti valid dan tersimpan di status pending_verification (F-19)', function () {
    $proof = UploadedFile::fake()->image('bukti_transfer.jpg', 400, 400)->size(1500);

    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->paidEvent->slug), [
            'consent' => '1',
            'payment_proof' => $proof,
        ]);

    $registration = Registration::where('event_id', $this->paidEvent->id)
        ->where('user_id', $this->user->id)
        ->first();

    expect($registration)->not->toBeNull()
        ->and($registration->status)->toBe(RegistrationStatus::PendingVerification)
        ->and($registration->unique_code)->toBeGreaterThanOrEqual(1)
        ->and($registration->unique_code)->toBeLessThanOrEqual(999)
        ->and($registration->amount_due)->toBe(50000 + $registration->unique_code)
        ->and($registration->payment_proof_path)->not->toBeNull();

    $response->assertRedirect(route('tickets.show', $registration->ticket_code))
        ->assertSessionHas('success', __('registration.flash.registration_submitted'));
});

test('kode unik yang ditampilkan di form ikut dikirim dan dipakai meski cache reserve kedaluwarsa (E-fix)', function () {
    // 1. Buka form: kode unik di-reserve + dirender sebagai hidden field
    $html = $this->actingAs($this->user)
        ->get(route('registrations.create', $this->paidEvent->slug))
        ->assertOk()
        ->getContent();

    preg_match('/name="unique_code" value="(\d+)"/', $html, $m);
    expect($m[1] ?? null)->not->toBeNull('hidden unique_code tidak dirender');

    $displayedCode = (int) $m[1];
    expect($displayedCode)->toBeGreaterThanOrEqual(1);

    // 2. Simulasikan TTL kedaluwarsa antara buka form dan submit
    Cache::flush();

    // 3. Submit dengan kode dari form — nominal tidak boleh bergeser
    $proof = UploadedFile::fake()->image('bukti.jpg', 400, 400)->size(1500);
    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->paidEvent->slug), [
            'consent' => '1',
            'payment_proof' => $proof,
            'unique_code' => (string) $displayedCode,
        ]);

    $registration = Registration::where('event_id', $this->paidEvent->id)
        ->where('user_id', $this->user->id)
        ->first();

    expect($registration)->not->toBeNull()
        ->and((int) $registration->unique_code)->toBe($displayedCode)
        ->and($registration->amount_due)->toBe(50000 + $displayedCode);

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
});

test('POST pendaftaran ditolak lapisan validasi saat kuota sudah penuh (BR-06, E-fix)', function () {
    $other = User::factory()->umb()->create(['email_verified_at' => now()]);

    // Penuhi kuota lewat registrasi orang lain
    $this->paidEvent->update(['quota' => 1]);
    Registration::factory()->create([
        'event_id' => $this->paidEvent->id,
        'user_id' => $other->id,
        'status' => RegistrationStatus::Confirmed,
        'unique_code' => 1,
        'amount_due' => 50001,
    ]);

    $proof = UploadedFile::fake()->image('bukti.jpg', 400, 400)->size(1500);
    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->paidEvent->slug), [
            'consent' => '1',
            'payment_proof' => $proof,
        ]);

    $response->assertSessionHasErrors('quota');

    expect(Registration::where('event_id', $this->paidEvent->id)->where('user_id', $this->user->id)->exists())
        ->toBeFalse();
});

test('POST pendaftaran menangani double submit dan mengarahkan ke tiket yang sudah ada (F-19, E-25)', function () {
    // Daftarkan pertama kali
    $this->actingAs($this->user)
        ->post(route('registrations.store', $this->freeEvent->slug), [
            'consent' => '1',
        ]);

    $registration = Registration::where('event_id', $this->freeEvent->id)
        ->where('user_id', $this->user->id)
        ->first();

    // Submit kedua kali (simulasi klik ganda)
    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->freeEvent->slug), [
            'consent' => '1',
        ]);

    // Mengarahkan ke tiket pendaftaran yang sudah ada
    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
    expect(Registration::where('event_id', $this->freeEvent->id)->count())->toBe(1);
});

test('POST pendaftaran dapat mendaftar ulang pada baris yang sama bila sebelumnya dibatalkan (BR-12, F-19)', function () {
    $existing = Registration::factory()->cancelled()->create([
        'event_id' => $this->freeEvent->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('registrations.store', $this->freeEvent->slug), [
            'consent' => '1',
        ]);

    $existing->refresh();

    expect($existing->status)->toBe(RegistrationStatus::Confirmed)
        ->and(Registration::where('event_id', $this->freeEvent->id)->count())->toBe(1);

    $response->assertRedirect(route('tickets.show', $existing->ticket_code));
});
