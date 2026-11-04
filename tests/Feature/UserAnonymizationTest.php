<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| NFR-02: Anonimisasi akun oleh Superadmin (docs/06 "Prosedur penghapusan akun")
|--------------------------------------------------------------------------
*/

function anonymizationSetup(): array
{
    Storage::fake('proofs');
    Storage::fake('public');

    $superadmin = User::factory()->superadmin()->create(['name' => 'Super Admin']);
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    $user = User::factory()->umb()->admin()->create([
        'nim' => '41522001',
        'phone' => '081234567890',
        'avatar_path' => 'avatars/aku.webp',
    ]);

    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Staff,
    ]);

    $event = Event::factory()->published()->create(['organization_id' => $org->id]);
    $registration = Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'status' => RegistrationStatus::Confirmed,
        'payment_proof_path' => 'proofs/bukti-xyz.jpg',
        'payment_proof_hash' => str_repeat('a', 64),
    ]);

    Storage::disk('public')->put('avatars/aku.webp', 'avatar-bytes');
    Storage::disk('proofs')->put('proofs/bukti-xyz.jpg', 'proof-bytes');

    return compact('superadmin', 'org', 'user', 'registration');
}

it('anonymizes account: scrubs PII, deletes proofs/avatar, removes memberships, blocks login (NFR-02)', function () {
    $env = anonymizationSetup();

    $this->actingAs($env['superadmin'])
        ->post("/admin/pengguna/{$env['user']->id}/anonimkan")
        ->assertSessionHas('status');

    $user = $env['user']->refresh();

    expect($user->name)->toBe('Pengguna dihapus')
        ->and($user->email)->toBe("deleted-{$user->id}@invalid")
        ->and($user->nim)->toBeNull()
        ->and($user->phone)->toBeNull()
        ->and($user->avatar_path)->toBeNull()
        ->and($user->isSuspended())->toBeTrue()
        ->and($user->role)->toBe(Role::User) // BR-18: role admin tanpa organisasi → user
        ->and(Storage::disk('public')->exists('avatars/aku.webp'))->toBeFalse()
        ->and(Storage::disk('proofs')->exists('proofs/bukti-xyz.jpg'))->toBeFalse();

    // Pendaftaran tetap ada, tanpa berkas PII
    $registration = $env['registration']->refresh();
    expect($registration->payment_proof_path)->toBeNull()
        ->and($registration->payment_proof_hash)->toBeNull()
        ->and($registration->payment_proof_hash)->toBeNull();

    // Keanggotaan organisasi dihapus
    expect(OrganizationMember::where('user_id', $user->id)->exists())->toBeFalse();

    // Login diblokir (ditangguhkan) — reset guard dulu karena permintaan
    // sebelumnya berjalan sebagai superadmin
    auth()->forgetGuards();

    $this->post('/login', [
        'email' => "deleted-{$user->id}@invalid",
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    // Log audit
    expect(ModerationLog::where('action', 'user.anonymize')->where('target_id', $user->id)->exists())->toBeTrue();
});

it('menolak anonimisasi akun superadmin', function () {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Boss']);
    $victim = User::factory()->superadmin()->create(['name' => 'Duo']);

    $this->actingAs($superadmin)
        ->post("/admin/pengguna/{$victim->id}/anonimkan")
        ->assertSessionHasErrors('user');

    expect($victim->refresh()->name)->toBe('Duo');
});

it('menolak anonimisasi saat pengguna masih menjadi owner organisasi', function () {
    $env = anonymizationSetup();
    $org = $env['org'];

    OrganizationMember::where('user_id', $env['user']->id)->update(['role' => OrganizationRole::Owner]);

    $this->actingAs($env['superadmin'])
        ->post("/admin/pengguna/{$env['user']->id}/anonimkan")
        ->assertSessionHasErrors('user');

    expect($env['user']->refresh()->email)->not->toStartWith('deleted-');
});

it('menolak anonimisasi berulang (akun sudah dianonimkan)', function () {
    $env = anonymizationSetup();

    $this->actingAs($env['superadmin'])->post("/admin/pengguna/{$env['user']->id}/anonimkan");
    $this->actingAs($env['superadmin'])
        ->post("/admin/pengguna/{$env['user']->id}/anonimkan")
        ->assertSessionHasErrors('user');
});
