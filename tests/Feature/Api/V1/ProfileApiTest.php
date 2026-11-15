<?php

use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Profil pengguna lewat API.
 *
 * Memakai FormRequest & action yang sama dengan halaman `/profil` web, jadi
 * aturan nama, nomor WhatsApp, asal institusi, foto, dan kata sandi identik.
 */
function profileHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

beforeEach(function () {
    Storage::fake('public');
});

describe('GET /api/v1/profile', function () {

    it('mengirim profil pengguna beserta prodi', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(profileHeaders($user))
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.nim', $user->nim)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'account_type', 'study_program', 'email_verified', 'is_organizer'],
            ]);
    });

    it('menolak permintaan tanpa token', function () {
        $this->getJson('/api/v1/profile')->assertUnauthorized();
    });
});

describe('PUT /api/v1/profile', function () {

    it('memperbarui nama dan nomor WhatsApp', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Nama Baru Mahasiswa',
                'phone' => '081298765432',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru Mahasiswa');

        // Nomor dinormalisasi action web (mis. +62...), jadi bandingkan
        // dengan nilai tersimpan, bukan format yang dikirim.
        expect($user->fresh()->name)->toBe('Nama Baru Mahasiswa');
        expect($user->fresh()->phone)->toContain('81298765432');
    });

    it('menolak nama berisi angka dan nomor WhatsApp tidak valid', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Nama123',
                'phone' => '12345',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone']);
    });

    it('mewajibkan asal institusi untuk akun eksternal', function () {
        $user = User::factory()->create([
            'account_type' => AccountType::External->value,
            'nim' => null,
            'institution_name' => 'Universitas Lain',
            'email_verified_at' => now(),
        ]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Peserta Eksternal',
                'institution_name' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['institution_name']);
    });
});

describe('PUT /api/v1/profile/password', function () {

    it('mengganti kata sandi dengan kata sandi saat ini yang benar', function () {
        $user = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('OldSecret123'),
        ]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'OldSecret123',
                'password' => 'NewSecret456',
                'password_confirmation' => 'NewSecret456',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        expect(Hash::check('NewSecret456', $user->fresh()->password))->toBeTrue();
    });

    it('menolak kata sandi saat ini yang salah', function () {
        $user = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('OldSecret123'),
        ]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'SalahPassword',
                'password' => 'NewSecret456',
                'password_confirmation' => 'NewSecret456',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        expect(Hash::check('OldSecret123', $user->fresh()->password))->toBeTrue();
    });

    it('menolak konfirmasi yang tidak cocok', function () {
        $user = User::factory()->umb()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('OldSecret123'),
        ]);

        $this->withHeaders(profileHeaders($user))
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'OldSecret123',
                'password' => 'NewSecret456',
                'password_confirmation' => 'BedaSecret789',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });
});

describe('POST/DELETE /api/v1/profile/avatar', function () {

    it('mengunggah foto profil dan mengembalikan URL-nya', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $response = $this->withHeaders(profileHeaders($user))
            ->post('/api/v1/profile/avatar', [
                'avatar' => UploadedFile::fake()->image('foto.jpg', 512, 512),
            ])
            ->assertOk();

        expect($response->json('data.avatar_url'))->not->toBeNull();
        expect($user->fresh()->avatar_path)->not->toBeNull();
        Storage::disk('public')->assertExists($user->fresh()->avatar_path);
    });

    it('menolak berkas yang bukan gambar', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(profileHeaders($user))
            ->post('/api/v1/profile/avatar', [
                'avatar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);
    });

    it('menghapus foto profil', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(profileHeaders($user))
            ->post('/api/v1/profile/avatar', [
                'avatar' => UploadedFile::fake()->image('foto.jpg', 512, 512),
            ])
            ->assertOk();

        $this->withHeaders(profileHeaders($user))
            ->deleteJson('/api/v1/profile/avatar')
            ->assertOk()
            ->assertJsonPath('data.avatar_url', null);

        expect($user->fresh()->avatar_path)->toBeNull();
    });
});
