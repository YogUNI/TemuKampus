<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Sub-step 4.10 — Command users:prune-unverified
| Acuan: docs/01-PRD.md BR-29, docs/05-FEATURE-SPECS-B.md F-35,
| docs/02-ARCHITECTURE.md §16.3
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.10 Scheduled command users:prune-unverified', function () {
    it('prunes unverified user older than 7 days and releases their NIM (BR-29, F-35)', function () {
        $nim = '41524010088';
        $user = User::factory()->umb()->unverified()->create([
            'nim' => $nim,
            'created_at' => now()->subDays(8),
        ]);

        $this->artisan('users:prune-unverified')
            ->expectsOutputToContain('Berhasil membersihkan 1 akun belum terverifikasi (> 7 hari).')
            ->assertSuccessful();

        // Akun terhapus dari database
        expect(User::find($user->id))->toBeNull();

        // NIM berhasil dilepas, akun lain dapat mendaftar dengan NIM ini kembali
        $newUser = User::factory()->umb()->create([
            'nim' => $nim,
        ]);
        expect($newUser->nim)->toBe($nim);
    });

    it('does not prune unverified user younger than 7 days', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(3),
        ]);

        $this->artisan('users:prune-unverified')
            ->expectsOutputToContain('Tidak ada akun belum terverifikasi yang memenuhi kriteria pembersihan')
            ->assertSuccessful();

        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune verified users regardless of age', function () {
        $user = User::factory()->umb()->create([
            'email_verified_at' => now()->subDays(10),
            'created_at' => now()->subDays(20),
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune unverified users who have registered for an event', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        $organization = Organization::factory()->create();
        $category = Category::factory()->create();
        $event = Event::factory()->create([
            'organization_id' => $organization->id,
            'category_id' => $category->id,
        ]);

        Registration::factory()->create([
            'user_id' => $user->id,
            'event_id' => $event->id,
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        // Pengguna tidak dihapus karena memiliki pendaftaran
        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune unverified users who created an event', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        $organization = Organization::factory()->create();
        $category = Category::factory()->create();
        Event::factory()->create([
            'organization_id' => $organization->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune unverified users with organization memberships', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        $organization = Organization::factory()->create();
        OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune unverified users with organizer applications', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        OrganizerApplication::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        expect(User::find($user->id))->not->toBeNull();
    });

    it('does not prune unverified admin or superadmin users', function () {
        $admin = User::factory()->umb()->unverified()->admin()->create([
            'created_at' => now()->subDays(10),
        ]);

        $superadmin = User::factory()->umb()->unverified()->superadmin()->create([
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('users:prune-unverified')
            ->assertSuccessful();

        expect(User::find($admin->id))->not->toBeNull()
            ->and(User::find($superadmin->id))->not->toBeNull();
    });

    it('simulates pruning without deleting records when --dry-run option is passed', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('users:prune-unverified --dry-run')
            ->expectsOutputToContain('[DRY RUN] Ditemukan 1 akun belum terverifikasi (> 7 hari)')
            ->expectsOutputToContain('[DRY RUN] Tidak ada data yang dihapus dari database.')
            ->assertSuccessful();

        // Data tetap utuh di database
        expect(User::find($user->id))->not->toBeNull();
    });

    it('respects custom --days parameter threshold', function () {
        $user4DaysOld = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(4),
        ]);

        // Default 7 hari tidak menghapus akun 4 hari
        $this->artisan('users:prune-unverified')
            ->assertSuccessful();
        expect(User::find($user4DaysOld->id))->not->toBeNull();

        // Menggunakan threshold --days=3 menghapus akun 4 hari
        $this->artisan('users:prune-unverified --days=3')
            ->expectsOutputToContain('Berhasil membersihkan 1 akun belum terverifikasi (> 3 hari).')
            ->assertSuccessful();

        expect(User::find($user4DaysOld->id))->toBeNull();
    });

    it('rejects invalid --days parameter less than 1', function () {
        $this->artisan('users:prune-unverified --days=0')
            ->expectsOutputToContain('Jumlah hari harus berupa angka bulat positif (>= 1).')
            ->assertFailed();
    });

    it('cleans up sessions and password reset tokens when user is pruned', function () {
        $user = User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'dummy-session-prune',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test Agent',
                'payload' => serialize(['data']),
                'last_activity' => now()->timestamp,
            ]);
        }

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => 'dummy-reset-token',
            'created_at' => now(),
        ]);

        $this->artisan('users:prune-unverified')->assertSuccessful();

        expect(User::find($user->id))->toBeNull();
        expect(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0);

        if (Schema::hasTable('sessions')) {
            expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
        }
    });

    it('is idempotent when run multiple times consecutively', function () {
        User::factory()->umb()->unverified()->create([
            'created_at' => now()->subDays(10),
        ]);

        // Eksekusi pertama menghapus 1 akun
        $this->artisan('users:prune-unverified')
            ->expectsOutputToContain('Berhasil membersihkan 1 akun')
            ->assertSuccessful();

        // Eksekusi kedua tidak menemukan akun lagi dan berjalan sukses
        $this->artisan('users:prune-unverified')
            ->expectsOutputToContain('Tidak ada akun belum terverifikasi yang memenuhi kriteria pembersihan')
            ->assertSuccessful();
    });
});
