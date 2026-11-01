<?php

use App\Enums\UserStatus;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\UserSuspendedNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withoutVite();
});

it('denies guests, regular users, and panitia from accessing user management', function () {
    $this->get('/admin/pengguna')->assertRedirect('/login');

    $user = User::factory()->umb()->create();
    $this->actingAs($user)->get('/admin/pengguna')->assertForbidden();

    $panitia = User::factory()->umb()->admin()->create();
    $this->actingAs($panitia)->get('/admin/pengguna')->assertForbidden();
});

it('renders user management index with metrics and users list', function () {
    $superadmin = User::factory()->superadmin()->create();

    $faculty = Faculty::factory()->create(['name' => 'Ilmu Komputer', 'code' => 'FASILKOM']);
    $prodi = StudyProgram::factory()->create([
        'faculty_id' => $faculty->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $student = User::factory()->umb()->create([
        'name' => 'Budi Mahasiswa',
        'email' => 'budi@mercubuana.ac.id',
        'nim' => '41522010001',
        'study_program_id' => $prodi->id,
        'cohort_year' => 2022,
    ]);

    $suspendedUser = User::factory()->umb()->suspended('Bukti transfer palsu')->create([
        'name' => 'Doni Suspended',
        'email' => 'doni@mercubuana.ac.id',
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/pengguna');

    $response->assertOk()
        ->assertSee('Manajemen Pengguna')
        ->assertSee('Total Pengguna')
        ->assertSee('Mahasiswa UMB')
        ->assertSee('Ditangguhkan')
        ->assertSee('Budi Mahasiswa')
        ->assertSee('41522010001')
        ->assertSee('Teknik Informatika')
        ->assertSee('Doni Suspended')
        ->assertSee('Bukti transfer palsu');
});

it('filters users by search, role, status, and unknown program', function () {
    $superadmin = User::factory()->superadmin()->create();

    $faculty = Faculty::factory()->create();
    $prodi = StudyProgram::factory()->create(['code' => '418', 'faculty_id' => $faculty->id]);

    $userA = User::factory()->umb()->create([
        'name' => 'Alfi Informatika',
        'email' => 'alfi@mercubuana.ac.id',
        'nim' => '41821010010',
        'study_program_id' => $prodi->id,
        'status' => UserStatus::Active,
    ]);

    $userB = User::factory()->umb()->suspended()->create([
        'name' => 'Bambang Suspended',
        'email' => 'bambang@mercubuana.ac.id',
        'status' => UserStatus::Suspended,
    ]);

    $userUnknownProdi = User::factory()->umb()->withUnknownNim()->create([
        'name' => 'Charlie Prodi Asing',
        'email' => 'charlie@mercubuana.ac.id',
    ]);

    // Test search by NIM
    $this->actingAs($superadmin)
        ->get('/admin/pengguna?q=41821010010')
        ->assertOk()
        ->assertSee('Alfi Informatika')
        ->assertDontSee('Bambang Suspended');

    // Test filter by status: suspended
    $this->actingAs($superadmin)
        ->get('/admin/pengguna?status=suspended')
        ->assertOk()
        ->assertSee('Bambang Suspended')
        ->assertDontSee('Alfi Informatika');

    // Test filter by unknown program
    $this->actingAs($superadmin)
        ->get('/admin/pengguna?unknown_program=1')
        ->assertOk()
        ->assertSee('Charlie Prodi Asing')
        ->assertSee('Prodi tak dikenal')
        ->assertDontSee('Alfi Informatika');
});

it('allows superadmin to suspend a user with valid reason, logging and notifying', function () {
    Notification::fake();

    $superadmin = User::factory()->superadmin()->create();
    $user = User::factory()->umb()->create(['name' => 'Target Pelanggaran']);

    $reason = 'Penyalahgunaan pendaftaran massal tiket acara kampus.';

    $response = $this->actingAs($superadmin)->post("/admin/pengguna/{$user->id}/suspend", [
        'reason' => $reason,
    ]);

    $response->assertRedirect('/admin/pengguna');
    $response->assertSessionHas('status', "Akun {$user->name} berhasil ditangguhkan.");

    $user->refresh();
    expect($user->status)->toBe(UserStatus::Suspended);
    expect($user->suspended_at)->not->toBeNull();
    expect($user->suspended_reason)->toBe($reason);

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'user.suspend')
        ->where('target_id', $user->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->reason)->toBe($reason);
    expect($log->meta['user_name'])->toBe('Target Pelanggaran');

    // Verify Notification M13
    Notification::assertSentTo($user, UserSuspendedNotification::class, function ($n) use ($reason) {
        return $n->reason === $reason;
    });
});

it('prevents superadmin from suspending self or other superadmins', function () {
    $superadminA = User::factory()->superadmin()->create();
    $superadminB = User::factory()->superadmin()->create();

    // Diri sendiri
    $this->actingAs($superadminA)
        ->post("/admin/pengguna/{$superadminA->id}/suspend", [
            'reason' => 'Mencoba menangguhkan diri sendiri.',
        ])
        ->assertForbidden();

    // Sesama superadmin
    $this->actingAs($superadminA)
        ->post("/admin/pengguna/{$superadminB->id}/suspend", [
            'reason' => 'Mencoba menangguhkan superadmin lain.',
        ])
        ->assertForbidden();
});

it('validates suspension reason', function () {
    $superadmin = User::factory()->superadmin()->create();
    $user = User::factory()->umb()->create();

    // Required
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$user->id}/suspend", ['reason' => ''])
        ->assertSessionHasErrors('reason');

    // Min 10
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$user->id}/suspend", ['reason' => 'Pendek'])
        ->assertSessionHasErrors('reason');

    // Max 500
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$user->id}/suspend", ['reason' => str_repeat('x', 501)])
        ->assertSessionHasErrors('reason');
});

it('allows superadmin to unsuspend a suspended user and logs action', function () {
    $superadmin = User::factory()->superadmin()->create();
    $user = User::factory()->umb()->suspended('Alasan lama')->create();

    $response = $this->actingAs($superadmin)->post("/admin/pengguna/{$user->id}/aktifkan");

    $response->assertRedirect('/admin/pengguna');
    $response->assertSessionHas('status', "Akun {$user->name} berhasil diaktifkan kembali.");

    $user->refresh();
    expect($user->status)->toBe(UserStatus::Active);
    expect($user->suspended_at)->toBeNull();
    expect($user->suspended_reason)->toBeNull();

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'user.unsuspend')
        ->where('target_id', $user->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->meta['user_name'])->toBe($user->name);
});

it('forbids unsuspending an account that is already active', function () {
    $superadmin = User::factory()->superadmin()->create();
    $user = User::factory()->umb()->create(['status' => UserStatus::Active]);

    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$user->id}/aktifkan")
        ->assertForbidden();
});

it('allows superadmin to correct user NIM with study program recalculation and logging', function () {
    $superadmin = User::factory()->superadmin()->create();

    $faculty = Faculty::factory()->create();
    $prodi = StudyProgram::factory()->create([
        'code' => '415',
        'name' => 'Teknik Informatika',
        'faculty_id' => $faculty->id,
    ]);

    $user = User::factory()->umb()->create([
        'nim' => '41520010999',
        'study_program_id' => $prodi->id,
        'cohort_year' => 2020,
    ]);

    $newNim = '41523010123';
    $reason = 'Mahasiswa salah memasukkan dua digit angkatan saat registrasi awal.';

    $response = $this->actingAs($superadmin)->post("/admin/pengguna/{$user->id}/koreksi-nim", [
        'nim' => $newNim,
        'reason' => $reason,
    ]);

    $response->assertRedirect('/admin/pengguna');
    $response->assertSessionHas('status', "NIM akun {$user->name} berhasil dikoreksi.");

    $user->refresh();
    expect($user->nim)->toBe('41523010123');
    expect($user->cohort_year)->toBe(2023);
    expect($user->study_program_id)->toBe($prodi->id);

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'user.correct_nim')
        ->where('target_id', $user->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->reason)->toBe($reason);
    expect($log->meta['old_nim'])->toBe('41520010999');
    expect($log->meta['new_nim'])->toBe('41523010123');
    expect($log->meta['cohort_year'])->toBe(2023);
});

it('rejects duplicate NIM or invalid format during NIM correction', function () {
    $superadmin = User::factory()->superadmin()->create();

    User::factory()->umb()->create(['nim' => '41522010001']);
    $userTarget = User::factory()->umb()->create(['nim' => '41522010002']);

    // Duplicate NIM
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$userTarget->id}/koreksi-nim", [
            'nim' => '41522010001',
            'reason' => 'Mencoba menggunakan NIM yang sudah ada.',
        ])
        ->assertSessionHasErrors('nim');

    // Invalid format (< 11 digits)
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$userTarget->id}/koreksi-nim", [
            'nim' => '4152201',
            'reason' => 'Format digit kurang dari 11 angka.',
        ])
        ->assertSessionHasErrors('nim');

    // Invalid reason (< 10 chars)
    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$userTarget->id}/koreksi-nim", [
            'nim' => '41523019999',
            'reason' => 'Koreksi',
        ])
        ->assertSessionHasErrors('reason');
});

it('allows superadmin to release NIM from account and logs action (BR-30)', function () {
    $superadmin = User::factory()->superadmin()->create();

    $faculty = Faculty::factory()->create();
    $prodi = StudyProgram::factory()->create(['code' => '415', 'faculty_id' => $faculty->id]);

    $user = User::factory()->umb()->create([
        'nim' => '41521010777',
        'study_program_id' => $prodi->id,
        'cohort_year' => 2021,
    ]);

    $reason = 'Klaim sengketa NIM oleh pemilik KTM asli yang sah.';

    $response = $this->actingAs($superadmin)->post("/admin/pengguna/{$user->id}/rilis-nim", [
        'reason' => $reason,
    ]);

    $response->assertRedirect('/admin/pengguna');
    $response->assertSessionHas('status', "NIM akun {$user->name} berhasil dirilis.");

    $user->refresh();
    expect($user->nim)->toBeNull();
    expect($user->study_program_id)->toBeNull();
    expect($user->cohort_year)->toBeNull();

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'user.release_nim')
        ->where('target_id', $user->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->reason)->toBe($reason);
    expect($log->meta['released_nim'])->toBe('41521010777');
});

it('forbids releasing NIM from an account that has no NIM', function () {
    $superadmin = User::factory()->superadmin()->create();
    $user = User::factory()->external()->create();

    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$user->id}/rilis-nim", [
            'reason' => 'Mencoba merilis NIM pada user umum tanpa NIM.',
        ])
        ->assertForbidden();
});
