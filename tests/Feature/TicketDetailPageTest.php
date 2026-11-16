<?php

use App\Enums\EventFormat;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->otherUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567891',
    ]);

    $this->org = Organization::factory()->create([
        'contact_email' => 'panitia@org.mercubuana.ac.id',
    ]);

    $this->event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'title' => 'Workshop UI/UX Design System',
        'format' => EventFormat::Offline,
        'location_name' => 'Lab Komputer A302',
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'wa_group_link' => 'https://chat.whatsapp.com/SecretWaGroupLink123',
    ]);
});

test('tamu (guest) yang mengakses detail tiket diarahkan ke login (F-20)', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->get(route('tickets.show', $registration->ticket_code));

    $response->assertRedirect(route('login'));
});

test('pengguna hanya dapat mengakses tiket miliknya sendiri; akses pengguna lain mengembalikan 404 (F-20, E-37)', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    // Pemilik sah dapat mengakses tiket (200 OK)
    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee($registration->ticket_code)
        ->assertSee('Workshop UI/UX Design System');

    // Pengguna lain mendapat 404 (bukan 403, untuk mencegah enumeration)
    $this->actingAs($this->otherUser)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertNotFound();

    // Kode tiket acak fiktif mengembalikan 404
    $this->actingAs($this->user)
        ->get(route('tickets.show', 'TK-NONEXIST'))
        ->assertNotFound();
});

test('status confirmed menampilkan link grup WhatsApp dan URL meeting (BR-13, F-20)', function () {
    $onlineEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'format' => EventFormat::Online,
        'online_url' => 'https://meet.google.com/abc-defg-hij',
        'wa_group_link' => 'https://chat.whatsapp.com/ConfirmedGroupOnly',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $onlineEvent->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Terkonfirmasi')
        ->assertSee('https://chat.whatsapp.com/ConfirmedGroupOnly')
        ->assertSee('https://meet.google.com/abc-defg-hij')
        ->assertSee('Grup WhatsApp Peserta')
        ->assertSee('Pertemuan Online');
});

test('status selain confirmed TIDAK PERNAH menampilkan link grup WhatsApp atau meeting url (BR-13)', function () {
    $onlineEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'format' => EventFormat::Online,
        'online_url' => 'https://meet.google.com/secret-never-expose',
        'wa_group_link' => 'https://chat.whatsapp.com/SecretWaNeverExpose',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $pendingRegistration = Registration::factory()->pending()->create([
        'event_id' => $onlineEvent->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $responsePending = $this->actingAs($this->user)
        ->get(route('tickets.show', $pendingRegistration->ticket_code));

    $responsePending->assertOk()
        ->assertDontSee('https://chat.whatsapp.com/SecretWaNeverExpose')
        ->assertDontSee('https://meet.google.com/secret-never-expose');

    // Status needs_revision juga tidak boleh menampilkan link rahasia
    $user2 = User::factory()->umb()->create();
    $revisionRegistration = Registration::factory()->needsRevision()->create([
        'event_id' => $onlineEvent->id,
        'user_id' => $user2->id,
    ]);

    $responseRevision = $this->actingAs($user2)
        ->get(route('tickets.show', $revisionRegistration->ticket_code));

    $responseRevision->assertOk()
        ->assertDontSee('https://chat.whatsapp.com/SecretWaNeverExpose')
        ->assertDontSee('https://meet.google.com/secret-never-expose');

    // Status rejected juga tidak boleh
    $user3 = User::factory()->umb()->create();
    $rejectedRegistration = Registration::factory()->rejected()->create([
        'event_id' => $onlineEvent->id,
        'user_id' => $user3->id,
    ]);

    $responseRejected = $this->actingAs($user3)
        ->get(route('tickets.show', $rejectedRegistration->ticket_code));

    $responseRejected->assertOk()
        ->assertDontSee('https://chat.whatsapp.com/SecretWaNeverExpose')
        ->assertDontSee('https://meet.google.com/secret-never-expose');
});

test('halaman tiket pending_verification menampilkan status dan perkiraan verifikasi (F-20)', function () {
    $paidEvent = Event::factory()->published()->paid(50000, uniqueCode: true)->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
    ]);

    $registration = Registration::factory()->pending()->create([
        'event_id' => $paidEvent->id,
        'user_id' => $this->user->id,
        'amount_due' => 50123,
        'unique_code' => 123,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Menunggu verifikasi')
        ->assertSee('Rp 50.123')
        ->assertSee('123')
        ->assertSee('Biasanya panitia memverifikasi dalam 1×24 jam');
});

test('halaman tiket needs_revision menampilkan catatan panitia dan tombol kirim bukti baru (F-20)', function () {
    $registration = Registration::factory()->needsRevision()->withProtected([
        'review_note' => 'Foto bukti bayar terpotong, tolong unggah ulang.',
    ])->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Perlu revisi')
        ->assertSee('Foto bukti bayar terpotong, tolong unggah ulang.')
        ->assertSee('Kirim Bukti Baru');
});

test('halaman tiket rejected menampilkan alasan penolakan dan kontak organisasi (F-20)', function () {
    $registration = Registration::factory()->rejected()->withProtected([
        'review_note' => 'Nama rekening dan bukti transfer tidak sesuai data pendaftar.',
    ])->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Ditolak')
        ->assertSee('Nama rekening dan bukti transfer tidak sesuai data pendaftar.')
        ->assertSee($this->org->name)
        ->assertSee('panitia@org.mercubuana.ac.id')
        ->assertDontSee('Kirim Bukti Baru');
});

test('halaman tiket cancelled menampilkan status dibatalkan dan tombol daftar lagi bila event masih buka (F-20)', function () {
    $registration = Registration::factory()->cancelled()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Dibatalkan')
        ->assertSee('Daftar Lagi');
});

test('halaman tiket menampilkan tombol cetak dan stepper status (F-20)', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Cetak Tiket')
        ->assertSee('Terkirim')
        ->assertSee('Diverifikasi')
        ->assertSee('Terkonfirmasi');
});

test('pemilik tiket dapat melihat berkas bukti transfer melalui rute terotorisasi (F-20, ARCH §12)', function () {
    Storage::fake('proofs');

    $fakeProofPath = "{$this->event->id}/test_proof.jpg";
    Storage::disk('proofs')->put($fakeProofPath, 'fake-image-binary-content');

    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => $fakeProofPath,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('tickets.proof.show', $registration->ticket_code));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('pengguna lain atau bukan pemilik mendapat 404 ketika mengakses berkas bukti bayar (E-37, F-20)', function () {
    Storage::fake('proofs');

    $fakeProofPath = "{$this->event->id}/test_proof.jpg";
    Storage::disk('proofs')->put($fakeProofPath, 'fake-image-binary-content');

    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => $fakeProofPath,
    ]);

    // Pengguna lain mendapatkan 404 (mencegah enumeration / guessing)
    $this->actingAs($this->otherUser)
        ->get(route('tickets.proof.show', $registration->ticket_code))
        ->assertNotFound();

    // Tamu (guest) diarahkan ke login
    $this->app['auth']->forgetGuards();
    $this->get(route('tickets.proof.show', $registration->ticket_code))
        ->assertRedirect(route('login'));
});

test('tiket tanpa bukti bayar mengembalikan 404 pada rute bukti bayar (F-20)', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => null,
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.proof.show', $registration->ticket_code))
        ->assertNotFound();
});

test('halaman tiket menampilkan thumbnail bukti transfer jika pendaftaran memiliki bukti (F-20)', function () {
    $paidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
    ]);

    $fakeProofPath = "{$paidEvent->id}/test_proof.jpg";

    $registration = Registration::factory()->pending()->create([
        'event_id' => $paidEvent->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => $fakeProofPath,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('Bukti Transfer')
        ->assertSee(route('tickets.proof.show', $registration->ticket_code));
});

/*
|--------------------------------------------------------------------------
| QR tiket (F-20 lanjutan)
|--------------------------------------------------------------------------
| Panitia memindai QR dari kamera aplikasi, jadi halaman tiket web WAJIB
| menampilkan QR berisi `ticket_code` yang sama. Sebelum ini tiket hanya
| menampilkan teks kode, sehingga check-in dari sisi web mustahil.
*/

test('tiket terkonfirmasi menampilkan QR berisi kode tiket', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertSee('viewBox="0 0 176 176"', false)
        ->assertSee($registration->ticket_code);
});

test('tiket yang belum terkonfirmasi tidak menampilkan QR', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code));

    $response->assertOk()
        ->assertDontSee('viewBox="0 0 176 176"', false);
});

test('komponen QR menghasilkan SVG inline tanpa prolog XML', function () {
    $this->blade('<x-ticket-qr code="TK-ABC123" />')
        ->assertSee('<svg', false)
        ->assertDontSee('<?xml', false);
});
