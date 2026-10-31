<?php

use App\Actions\Registration\RegisterToEvent;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->createdUserIds = [];
    $this->createdEventIds = [];
    $this->createdOrgIds = [];
    $this->tempFiles = [];

    // Pastikan transaksi dari RefreshDatabase dikomit agar data fixture
    // dapat dibaca oleh proses anak (child process) independen di MySQL temukampus_test.
    if (DB::transactionLevel() > 0) {
        DB::commit();
    }
});

afterEach(function () {
    if (! empty($this->createdEventIds)) {
        Registration::whereIn('event_id', $this->createdEventIds)->delete();
        Event::whereIn('id', $this->createdEventIds)->forceDelete();
    }

    if (! empty($this->createdUserIds)) {
        User::whereIn('id', $this->createdUserIds)->delete();
    }

    if (! empty($this->createdOrgIds)) {
        Organization::whereIn('id', $this->createdOrgIds)->delete();
    }

    foreach ($this->tempFiles as $filePath) {
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }
});

function createDummyJpeg(): string
{
    $path = tempnam(sys_get_temp_dir(), 'proof_').'.jpg';
    $img = imagecreatetruecolor(400, 400);
    imagejpeg($img, $path);
    imagedestroy($img);

    return $path;
}

test('dua proses mendaftar bersamaan di slot kuota terakhir (kuota 1, 0 terisi): tepat satu berhasil dan satu kuota penuh (I2, E-24)', function () {
    $org = Organization::factory()->create();
    $this->createdOrgIds[] = $org->id;

    // Event gratis dengan kuota = 1 (tepat 1 slot tersedia)
    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => 1,
    ]);
    $this->createdEventIds[] = $event->id;

    $user1 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567891',
    ]);
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567892',
    ]);
    $this->createdUserIds[] = $user1->id;
    $this->createdUserIds[] = $user2->id;

    // Commit fixture ke MySQL temukampus_test
    if (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $runnerScript = base_path('tests/Fixtures/register_runner.php');
    $env = [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'temukampus_test',
        'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
    ];

    $proc1 = new Process([PHP_BINARY, $runnerScript, (string) $user1->id, (string) $event->id], env: $env);
    $proc2 = new Process([PHP_BINARY, $runnerScript, (string) $user2->id, (string) $event->id], env: $env);

    // Jalankan kedua proses secara paralel di tingkat OS
    $proc1->start();
    $proc2->start();

    $proc1->wait();
    $proc2->wait();

    $out1 = json_decode($proc1->getOutput(), true);
    $out2 = json_decode($proc2->getOutput(), true);

    $exitCodes = [$proc1->getExitCode(), $proc2->getExitCode()];
    sort($exitCodes);

    // Tepat satu proses sukses (exit code 0) dan satu kuota penuh (exit code 2)
    expect($exitCodes)->toBe([0, 2]);

    $statuses = [
        $out1['status'] ?? 'unknown',
        $out2['status'] ?? 'unknown',
    ];
    sort($statuses);
    expect($statuses)->toBe(['registration_exception', 'success']);

    // Pesan error dari pendaftar yang gagal harus sesuai PRD/Arsitektur
    $failedOutput = ($out1['status'] ?? '') === 'registration_exception' ? $out1 : $out2;
    expect($failedOutput['message'])->toBe('Kuota sudah penuh. Lihat event lain yang cocok untukmu.');

    // Invarian I2: Jumlah pendaftaran aktif di database tepat 1 (<= quota)
    $activeRegistrations = Registration::active()->where('event_id', $event->id)->get();
    expect($activeRegistrations)->toHaveCount(1)
        ->and($activeRegistrations->first()->status)->toBe(RegistrationStatus::Confirmed);

    // Total pendaftaran di database untuk event ini harus tepat 1
    expect(Registration::where('event_id', $event->id)->count())->toBe(1);
});

test('dua proses bersaing di slot terakhir pada event kuota 2 dengan 1 pendaftar aktif (I2, E-24)', function () {
    $org = Organization::factory()->create();
    $this->createdOrgIds[] = $org->id;

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => 2,
    ]);
    $this->createdEventIds[] = $event->id;

    // User 1 sudah mendaftar lebih awal (mengambil 1 slot kuota)
    $user1 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567881',
    ]);
    $this->createdUserIds[] = $user1->id;

    app(RegisterToEvent::class)->handle($user1, $event);

    // User 2 dan User 3 bersaing memperebutkan 1 slot terakhir yang tersisa
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567882',
    ]);
    $user3 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567883',
    ]);
    $this->createdUserIds[] = $user2->id;
    $this->createdUserIds[] = $user3->id;

    if (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $runnerScript = base_path('tests/Fixtures/register_runner.php');
    $env = [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'temukampus_test',
        'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
    ];

    $proc2 = new Process([PHP_BINARY, $runnerScript, (string) $user2->id, (string) $event->id], env: $env);
    $proc3 = new Process([PHP_BINARY, $runnerScript, (string) $user3->id, (string) $event->id], env: $env);

    $proc2->start();
    $proc3->start();

    $proc2->wait();
    $proc3->wait();

    $exitCodes = [$proc2->getExitCode(), $proc3->getExitCode()];
    sort($exitCodes);

    // Tepat satu dari user 2/3 berhasil (0) dan satu gagal kuota penuh (2)
    expect($exitCodes)->toBe([0, 2]);

    // Invarian I2: total pendaftaran aktif di database tepat 2 (<= quota 2)
    $activeCount = Registration::active()->where('event_id', $event->id)->count();
    expect($activeCount)->toBe(2);

    expect(Registration::where('event_id', $event->id)->count())->toBe(2);
});

test('dua proses bersaing di slot terakhir pada event berbayar kuota 1: satu pending_verification dengan kode unik, satu kuota penuh', function () {
    $org = Organization::factory()->create();
    $this->createdOrgIds[] = $org->id;

    $event = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'quota' => 1,
    ]);
    $this->createdEventIds[] = $event->id;

    $user1 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567871',
    ]);
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567872',
    ]);
    $this->createdUserIds[] = $user1->id;
    $this->createdUserIds[] = $user2->id;

    if (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $proof1 = createDummyJpeg();
    $proof2 = createDummyJpeg();
    $this->tempFiles[] = $proof1;
    $this->tempFiles[] = $proof2;

    $runnerScript = base_path('tests/Fixtures/register_runner.php');
    $env = [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'temukampus_test',
        'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
    ];

    $proc1 = new Process([PHP_BINARY, $runnerScript, (string) $user1->id, (string) $event->id, '0', $proof1], env: $env);
    $proc2 = new Process([PHP_BINARY, $runnerScript, (string) $user2->id, (string) $event->id, '0', $proof2], env: $env);

    $proc1->start();
    $proc2->start();

    $proc1->wait();
    $proc2->wait();

    $exitCodes = [$proc1->getExitCode(), $proc2->getExitCode()];
    sort($exitCodes);
    expect($exitCodes)->toBe([0, 2]);

    $out1 = json_decode($proc1->getOutput(), true);
    $out2 = json_decode($proc2->getOutput(), true);

    $successful = ($proc1->getExitCode() === 0) ? $out1 : $out2;
    $failed = ($proc1->getExitCode() === 2) ? $out1 : $out2;

    expect($successful['registration_status'])->toBe(RegistrationStatus::PendingVerification->value)
        ->and($successful['unique_code'])->toBeGreaterThanOrEqual(1)
        ->and($successful['unique_code'])->toBeLessThanOrEqual(999);

    expect($failed['message'])->toBe('Kuota sudah penuh. Lihat event lain yang cocok untukmu.');

    // Invarian I2: jumlah aktif tepat 1
    expect(Registration::active()->where('event_id', $event->id)->count())->toBe(1);
});

test('dua proses mendaftar bersamaan pada event kuota tidak terbatas (quota null): kedua proses berhasil', function () {
    $org = Organization::factory()->create();
    $this->createdOrgIds[] = $org->id;

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => null, // Kuota tidak terbatas
    ]);
    $this->createdEventIds[] = $event->id;

    $user1 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567861',
    ]);
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567862',
    ]);
    $this->createdUserIds[] = $user1->id;
    $this->createdUserIds[] = $user2->id;

    if (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $runnerScript = base_path('tests/Fixtures/register_runner.php');
    $env = [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'temukampus_test',
        'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
    ];

    $proc1 = new Process([PHP_BINARY, $runnerScript, (string) $user1->id, (string) $event->id], env: $env);
    $proc2 = new Process([PHP_BINARY, $runnerScript, (string) $user2->id, (string) $event->id], env: $env);

    $proc1->start();
    $proc2->start();

    $proc1->wait();
    $proc2->wait();

    // Kedua proses harus berhasil (exit code 0)
    expect($proc1->getExitCode())->toBe(0)
        ->and($proc2->getExitCode())->toBe(0);

    expect(Registration::where('event_id', $event->id)->count())->toBe(2);
});

test('proses kedua yang mencoba mendaftar dengan jeda waktu saat kuota habis ditolak kuota penuh (I2, E-24)', function () {
    $org = Organization::factory()->create();
    $this->createdOrgIds[] = $org->id;

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => 1,
    ]);
    $this->createdEventIds[] = $event->id;

    $user1 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567851',
    ]);
    $user2 = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567852',
    ]);
    $this->createdUserIds[] = $user1->id;
    $this->createdUserIds[] = $user2->id;

    if (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $runnerScript = base_path('tests/Fixtures/register_runner.php');
    $env = [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'temukampus_test',
        'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
    ];

    // Proses 1 berjalan langsung (0 delay)
    $proc1 = new Process([PHP_BINARY, $runnerScript, (string) $user1->id, (string) $event->id, '0'], env: $env);
    // Proses 2 berjalan dengan delay 100ms
    $proc2 = new Process([PHP_BINARY, $runnerScript, (string) $user2->id, (string) $event->id, '100'], env: $env);

    $proc1->start();
    $proc2->start();

    $proc1->wait();
    $proc2->wait();

    expect($proc1->getExitCode())->toBe(0)
        ->and($proc2->getExitCode())->toBe(2);

    $out2 = json_decode($proc2->getOutput(), true);
    expect($out2['message'])->toBe('Kuota sudah penuh. Lihat event lain yang cocok untukmu.');

    expect(Registration::active()->where('event_id', $event->id)->count())->toBe(1);
});
