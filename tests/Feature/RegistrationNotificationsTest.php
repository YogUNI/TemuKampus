<?php

use App\Actions\Registration\CancelRegistration;
use App\Actions\Registration\RegisterToEvent;
use App\Enums\EventFormat;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationCancelledNotification;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\RegistrationSubmittedNotification;
use App\Support\Rupiah;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('proofs');

    $this->user = User::factory()->umb()->create([
        'name' => 'Budi Santoso',
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->org = Organization::factory()->create([
        'name' => 'HIMA Sistem Informasi',
        'contact_email' => 'hima.si@mercubuana.ac.id',
    ]);

    $this->paidEvent = Event::factory()->published()->paid(75000)->create([
        'organization_id' => $this->org->id,
        'title' => 'Bootcamp Fullstack Laravel',
        'format' => EventFormat::Offline,
        'location_name' => 'Lab Komputer B201',
        'start_at' => now()->addDays(5)->setTime(9, 0),
        'end_at' => now()->addDays(5)->setTime(16, 0),
        'wa_group_link' => 'https://chat.whatsapp.com/SecretWaGroupBootcamp',
    ]);

    $this->freeEvent = Event::factory()->published()->free()->create([
        'organization_id' => $this->org->id,
        'title' => 'Webinar AI & Machine Learning',
        'format' => EventFormat::Online,
        'online_url' => 'https://meet.google.com/xyz-abcd-jkl',
        'start_at' => now()->addDays(7)->setTime(13, 30),
        'end_at' => now()->addDays(7)->setTime(15, 30),
        'wa_group_link' => 'https://chat.whatsapp.com/SecretWaGroupWebinar',
    ]);
});

test('notifikasi M3, M4, dan M7 mengimplementasikan ShouldQueue (docs/07 §4, queueable)', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->paidEvent->id,
        'user_id' => $this->user->id,
    ]);

    $m3 = new RegistrationSubmittedNotification($registration, $this->paidEvent);
    $m4 = new RegistrationConfirmedNotification($registration, $this->freeEvent);
    $m7 = new RegistrationCancelledNotification($registration, $this->paidEvent);

    expect($m3)->toBeInstanceOf(ShouldQueue::class)
        ->and($m4)->toBeInstanceOf(ShouldQueue::class)
        ->and($m7)->toBeInstanceOf(ShouldQueue::class);

    expect($m3->via($this->user))->toBe(['database', 'mail'])
        ->and($m4->via($this->user))->toBe(['database', 'mail'])
        ->and($m7->via($this->user))->toBe(['database', 'mail']);
});

test('notifikasi bisnis menyimpan payload in-app yang dibaca aplikasi', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->paidEvent->id,
        'user_id' => $this->user->id,
    ]);

    $payload = (new RegistrationSubmittedNotification($registration, $this->paidEvent))
        ->toArray($this->user);

    expect($payload['title'])->toBe('Pendaftaran diterima')
        ->and($payload['category'])->toBe('registration')
        ->and($payload['action']['route'])->toContain($registration->ticket_code);
});

test('notifikasi M3 (RegistrationSubmittedNotification) memuat rincian nominal tepat, status, dan tombol lihat tiket tanpa nomor rekening (docs/07 §4)', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->paidEvent->id,
        'user_id' => $this->user->id,
        'amount_due' => 75142,
    ]);

    $notification = new RegistrationSubmittedNotification($registration, $this->paidEvent);
    $mail = $notification->toMail($this->user);

    expect($mail->subject)->toBe('Pendaftaran Bootcamp Fullstack Laravel diterima');
    expect($mail->greeting)->toBe('Halo Budi Santoso,');

    // Nominal tepat terformat
    $renderedLines = implode("\n", $mail->introLines);
    expect($renderedLines)->toContain('Bootcamp Fullstack Laravel');
    expect($renderedLines)->toContain('HIMA Sistem Informasi');
    expect($renderedLines)->toContain($registration->ticket_code);
    expect($renderedLines)->toContain(Rupiah::format(75142));
    expect($renderedLines)->toContain('Menunggu verifikasi');
    expect($renderedLines)->toContain('Biasanya verifikasi selesai dalam 1×24 jam.');

    // Tidak memuat nomor rekening
    expect($renderedLines)->not->toContain((string) $this->paidEvent->payment_account_number);

    // Tombol aksi lihat tiket
    expect($mail->actionText)->toBe('Lihat tiket');
    expect($mail->actionUrl)->toBe(route('tickets.show', $registration->ticket_code));

    // Reply-To panitia
    expect($mail->replyTo)->toHaveCount(1);
    expect($mail->replyTo[0])->toBe(['hima.si@mercubuana.ac.id', 'HIMA Sistem Informasi']);
});

test('notifikasi M4 (RegistrationConfirmedNotification) memuat link grup WhatsApp, URL meeting online, kalender, dan tombol tiket (BR-13, docs/07 §4)', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->freeEvent->id,
        'user_id' => $this->user->id,
    ]);

    $notification = new RegistrationConfirmedNotification($registration, $this->freeEvent);
    $mail = $notification->toMail($this->user);

    expect($mail->subject)->toBe('Kamu terdaftar di Webinar AI & Machine Learning');
    expect($mail->greeting)->toBe('Halo Budi Santoso,');

    $renderedLines = implode("\n", $mail->introLines);
    expect($renderedLines)->toContain('Webinar AI & Machine Learning');
    expect($renderedLines)->toContain('HIMA Sistem Informasi');
    expect($renderedLines)->toContain($registration->ticket_code);
    expect($renderedLines)->toContain('terkonfirmasi');
    expect($renderedLines)->toContain('Online');

    // BR-13 rahasia hanya untuk terkonfirmasi
    expect($renderedLines)->toContain('https://chat.whatsapp.com/SecretWaGroupWebinar');
    expect($renderedLines)->toContain('https://meet.google.com/xyz-abcd-jkl');

    // Tautan kalender ICS
    expect($renderedLines)->toContain(route('events.calendar', $this->freeEvent->slug));

    // Tombol aksi lihat tiket
    expect($mail->actionText)->toBe('Lihat tiket');
    expect($mail->actionUrl)->toBe(route('tickets.show', $registration->ticket_code));

    // Reply-To panitia
    expect($mail->replyTo[0])->toBe(['hima.si@mercubuana.ac.id', 'HIMA Sistem Informasi']);
});

test('notifikasi M4 tidak memuat link grup WA atau online meeting jika acara tidak menyediakannya', function () {
    $simpleEvent = Event::factory()->published()->free()->create([
        'organization_id' => $this->org->id,
        'title' => 'Diskusi Rutin Ormawa',
        'format' => EventFormat::Offline,
        'location_name' => 'Ruang Rapat BEM',
        'wa_group_link' => null,
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $simpleEvent->id,
        'user_id' => $this->user->id,
    ]);

    $notification = new RegistrationConfirmedNotification($registration, $simpleEvent);
    $mail = $notification->toMail($this->user);

    $renderedLines = implode("\n", $mail->introLines);
    expect($renderedLines)->not->toContain('Tautan Grup WhatsApp');
    expect($renderedLines)->not->toContain('Tautan Pertemuan Online');
    expect($renderedLines)->toContain('Ruang Rapat BEM');
});

test('notifikasi M7 (RegistrationCancelledNotification) memuat konfirmasi pembatalan, peringatan refund jika berbayar, dan tombol cari event (docs/07 §4)', function () {
    // 1. Acara berbayar: memuat peringatan refund
    $paidReg = Registration::factory()->cancelled()->create([
        'event_id' => $this->paidEvent->id,
        'user_id' => $this->user->id,
    ]);

    $m7Paid = new RegistrationCancelledNotification($paidReg, $this->paidEvent);
    $mailPaid = $m7Paid->toMail($this->user);

    expect($mailPaid->subject)->toBe('Pendaftaran Bootcamp Fullstack Laravel dibatalkan');
    expect($mailPaid->greeting)->toBe('Halo Budi Santoso,');

    $paidLines = implode("\n", $mailPaid->introLines);
    expect($paidLines)->toContain('Bootcamp Fullstack Laravel');
    expect($paidLines)->toContain('HIMA Sistem Informasi');
    expect($paidLines)->toContain($paidReg->ticket_code);
    expect($paidLines)->toContain('pembayaran tidak dikembalikan secara otomatis oleh sistem');
    expect($paidLines)->toContain('Kuota tiketmu telah dilepaskan');

    expect($mailPaid->actionText)->toBe('Cari event lain');
    expect($mailPaid->actionUrl)->toBe(route('events.index'));

    // 2. Acara gratis: TIDAK memuat peringatan refund
    $freeReg = Registration::factory()->cancelled()->create([
        'event_id' => $this->freeEvent->id,
        'user_id' => $this->user->id,
    ]);

    $m7Free = new RegistrationCancelledNotification($freeReg, $this->freeEvent);
    $mailFree = $m7Free->toMail($this->user);

    $freeLines = implode("\n", $mailFree->introLines);
    expect($freeLines)->not->toContain('Pembayaran tidak dikembalikan secara otomatis');
    expect($freeLines)->toContain('Kuota tiketmu telah dilepaskan');
    expect($mailFree->actionText)->toBe('Cari event lain');
});

test('replyTo tidak diset jika organisasi tidak memiliki email kontak', function () {
    $orgWithoutEmail = Organization::factory()->create([
        'contact_email' => null,
    ]);

    $eventWithoutEmail = Event::factory()->published()->free()->create([
        'organization_id' => $orgWithoutEmail->id,
    ]);

    $registration = Registration::factory()->create([
        'event_id' => $eventWithoutEmail->id,
        'user_id' => $this->user->id,
    ]);

    $m3 = new RegistrationSubmittedNotification($registration, $eventWithoutEmail);
    $m4 = new RegistrationConfirmedNotification($registration, $eventWithoutEmail);
    $m7 = new RegistrationCancelledNotification($registration, $eventWithoutEmail);

    expect($m3->toMail($this->user)->replyTo)->toBeEmpty()
        ->and($m4->toMail($this->user)->replyTo)->toBeEmpty()
        ->and($m7->toMail($this->user)->replyTo)->toBeEmpty();
});

test('integrasi alur pendaftaran dan pembatalan mendispatch notifikasi yang sesuai ke antrean (M3, M4, M7)', function () {
    Notification::fake();

    // 1. Pendaftaran event berbayar -> M3 di-dispatch
    $proof = UploadedFile::fake()->image('bukti_transfer.jpg', 500, 500);
    $actionRegister = app(RegisterToEvent::class);

    $paidReg = $actionRegister->handle($this->user, $this->paidEvent, proof: $proof);

    Notification::assertSentTo(
        $this->user,
        RegistrationSubmittedNotification::class,
        fn (RegistrationSubmittedNotification $n) => $n->registration->id === $paidReg->id
    );
    Notification::assertNotSentTo($this->user, RegistrationConfirmedNotification::class);

    // 2. Pendaftaran event gratis oleh user lain -> M4 di-dispatch
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567899',
    ]);

    $freeReg = $actionRegister->handle($user2, $this->freeEvent);

    Notification::assertSentTo(
        $user2,
        RegistrationConfirmedNotification::class,
        fn (RegistrationConfirmedNotification $n) => $n->registration->id === $freeReg->id
    );
    Notification::assertNotSentTo($user2, RegistrationSubmittedNotification::class);

    // 3. Pembatalan pendaftaran -> M7 di-dispatch
    $actionCancel = app(CancelRegistration::class);
    $actionCancel->handle($paidReg, $this->user);

    Notification::assertSentTo(
        $this->user,
        RegistrationCancelledNotification::class,
        fn (RegistrationCancelledNotification $n) => $n->registration->id === $paidReg->id
    );
});
