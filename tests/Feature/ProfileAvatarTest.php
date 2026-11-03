<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
||--------------------------------------------------------------------------
|| F-05 perluasan — Foto profil: unggah hasil crop/zoom, ganti, dan hapus
||--------------------------------------------------------------------------
*/

describe('Profile avatar upload', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('redirects guests away from the avatar endpoints', function () {
        $this->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('a.png')])
            ->assertRedirect('/login');

        $this->delete('/profil/avatar')
            ->assertRedirect('/login');
    });

    it('stores an uploaded avatar on the public disk with a random name', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)
            ->from('/profil')
            ->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('profil.png', 600, 600)]);

        $response->assertRedirect('/profil')
            ->assertSessionHas('status', 'Foto profil diperbarui.');

        $avatar = $user->fresh()->avatar_path;

        expect($avatar)->not->toBeNull()
            ->and(Storage::disk('public')->exists($avatar))->toBeTrue()
            // Nama file acak: tidak mengandung nama asli pengunggah.
            ->and(str_contains($avatar, 'profil.png'))->toBeFalse();

        // Halaman profil menampilkan gambar foto profil.
        $this->actingAs($user->fresh())
            ->get('/profil')
            ->assertOk()
            ->assertSee('storage/'.$avatar, false)
            ->assertSee('Foto profil', false);
    });

    it('replaces the previous avatar and deletes the old file', function () {
        Storage::fake('public');

        $user = User::factory()->umb()->create();

        $this->actingAs($user)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('lama.png')]);
        $old = $user->fresh()->avatar_path;

        $this->actingAs($user)
            ->from('/profil')
            ->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('baru.png')]);

        $new = $user->fresh()->avatar_path;

        expect($new)->not->toBe($old)
            ->and(Storage::disk('public')->exists($old))->toBeFalse()
            ->and(Storage::disk('public')->exists($new))->toBeTrue();
    });

    it('rejects files that are not allowed image types', function () {
        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)
            ->from('/profil')
            ->post('/profil/avatar', ['avatar' => UploadedFile::fake()->create('bukan-gambar.txt', 10)]);

        $response->assertSessionHasErrors('avatar');
        expect($user->fresh()->avatar_path)->toBeNull();
    });

    it('rejects avatars larger than 4 MB', function () {
        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)
            ->from('/profil')
            ->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('besar.png')->size(5000)]);

        $response->assertSessionHasErrors('avatar');
        expect($user->fresh()->avatar_path)->toBeNull();
    });

    it('removes the avatar and falls back to initials', function () {
        Storage::fake('public');

        $user = User::factory()->umb()->create();

        $this->actingAs($user)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('ada.png')]);
        $existing = $user->fresh()->avatar_path;

        $this->actingAs($user)
            ->from('/profil')
            ->delete('/profil/avatar')
            ->assertRedirect('/profil')
            ->assertSessionHas('status', 'Foto profil dihapus. Kembali ke inisial.');

        expect($user->fresh()->avatar_path)->toBeNull()
            ->and(Storage::disk('public')->exists($existing))->toBeFalse();
    });

    it('shows initials when no avatar is set', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create(['name' => 'Raka Pratama']);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Foto profil', false)
            ->assertSee('Ubah foto', false)
            ->assertDontSee('alt="Foto profil Raka Pratama"', false);
    });
});
