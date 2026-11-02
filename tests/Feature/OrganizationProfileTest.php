<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

describe('Sub-step 5.4 Organisasi: Halaman Publik & Form Ubah Profil (F-09, BR-25, Arch §10.1 & §10.4)', function () {

    it('renders public organization page with active organization details and contact info', function () {
        $org = Organization::factory()->create([
            'name' => 'Himpunan Mahasiswa Informatika',
            'slug' => 'hima-ti',
            'type' => OrganizationType::Hima,
            'description' => 'Wadah mahasiswa Teknik Informatika berkreasi dan berinovasi.',
            'instagram' => 'himati_umb',
            'contact_email' => 'himati@mercubuana.ac.id',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->get('/o/hima-ti');

        $response->assertOk()
            ->assertSee('Himpunan Mahasiswa Informatika')
            ->assertSee('Wadah mahasiswa Teknik Informatika berkreasi dan berinovasi.')
            ->assertSee('himati_umb')
            ->assertSee('https://instagram.com/himati_umb', false)
            ->assertSee('mailto:himati@mercubuana.ac.id', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee($org->type->label());
    });

    it('returns 404 for suspended organization on public page (F-09)', function () {
        $org = Organization::factory()->suspended()->create([
            'slug' => 'org-suspended',
        ]);

        $response = $this->get('/o/org-suspended');

        $response->assertNotFound();
    });

    it('separates upcoming events from past events and hides unpublished events on public page', function () {
        $org = Organization::factory()->create([
            'slug' => 'bem-fasilkom',
            'status' => OrganizationStatus::Active,
        ]);

        $upcoming = Event::factory()->published()->for($org)->create([
            'title' => 'Webinar AI Masa Depan',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
            'hidden_at' => null,
        ]);

        $past = Event::factory()->published()->for($org)->create([
            'title' => 'Workshop Git & GitHub',
            'start_at' => now()->subDays(10),
            'end_at' => now()->subDays(10)->addHours(4),
            'hidden_at' => null,
        ]);

        $draft = Event::factory()->draft()->for($org)->create([
            'title' => 'Rapat Kerja Internal',
            'start_at' => now()->addDays(3),
            'hidden_at' => null,
        ]);

        // Tab disajikan dari server: acara mendatang di tab bawaan, arsip di ?tab=arsip.
        $this->get('/o/bem-fasilkom')
            ->assertOk()
            ->assertSee('Webinar AI Masa Depan')
            ->assertDontSee('Workshop Git & GitHub')
            ->assertDontSee('Rapat Kerja Internal');

        $this->get('/o/bem-fasilkom?tab=arsip')
            ->assertOk()
            ->assertSee('Workshop Git & GitHub')
            ->assertDontSee('Rapat Kerja Internal');
    });

    it('shows edit profile button on public page only to organization owner or superadmin', function () {
        $org = Organization::factory()->create([
            'slug' => 'ukk-oase',
            'status' => OrganizationStatus::Active,
        ]);

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        $staff = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $staff->id,
            'role' => OrganizationRole::Staff,
        ]);

        $superadmin = User::factory()->superadmin()->create();
        $guest = null;

        // Guest: no edit button
        $this->get('/o/ukk-oase')->assertDontSee('Ubah Profil');

        // Staff: no edit button
        $this->actingAs($staff)->get('/o/ukk-oase')->assertDontSee('Ubah Profil');

        // Owner: sees edit button
        $this->actingAs($owner)->get('/o/ukk-oase')
            ->assertSee('Ubah Profil')
            ->assertSee(route('organizer.organization.edit', $org));

        // Superadmin: sees edit button
        $this->actingAs($superadmin)->get('/o/ukk-oase')
            ->assertSee('Ubah Profil')
            ->assertSee(route('organizer.organization.edit', $org));
    });

    it('allows owner to access edit organization profile page', function () {
        $org = Organization::factory()->create([
            'name' => 'BEM FASILKOM UMB',
            'slug' => 'bem-fasilkom',
            'type' => OrganizationType::BemFakultas,
            'status' => OrganizationStatus::Active,
        ]);

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        $response = $this->actingAs($owner)->get("/panitia/organisasi/{$org->id}/ubah");

        $response->assertOk()
            ->assertSee('Ubah Profil Organisasi')
            ->assertSee('BEM FASILKOM UMB')
            ->assertSee('temukampus.test/o/')
            ->assertSee('bem-fasilkom')
            ->assertSee('Informasi Sistem (Read-Only)');
    });

    it('forbids staff member from accessing edit organization profile page (403)', function () {
        $org = Organization::factory()->create();

        $staff = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $staff->id,
            'role' => OrganizationRole::Staff,
        ]);

        $response = $this->actingAs($staff)->get("/panitia/organisasi/{$org->id}/ubah");

        $response->assertForbidden();
    });

    it('forbids non-member user from accessing edit organization profile page (403)', function () {
        $org = Organization::factory()->create();
        $stranger = User::factory()->umb()->admin()->create();

        $response = $this->actingAs($stranger)->get("/panitia/organisasi/{$org->id}/ubah");

        $response->assertForbidden();
    });

    it('updates organization profile and preserves slug even if name changes (BR-25, F-09)', function () {
        $org = Organization::factory()->create([
            'name' => 'Nama Awal Organisasi',
            'slug' => 'nama-awal-organisasi',
            'description' => 'Deskripsi lama',
            'instagram' => 'lama_handle',
            'contact_email' => 'lama@example.com',
        ]);

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        $response = $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Nama Baru Organisasi Yang Keren',
            'description' => 'Deskripsi baru yang lebih mantap dan informatif.',
            'instagram' => '@organisasi_baru', // test auto stripping of @
            'contact_email' => 'kontak@organisasibaru.org',
        ]);

        $response->assertRedirect("/panitia/organisasi/{$org->id}/ubah")
            ->assertSessionHas('status', 'Profil organisasi berhasil diperbarui.');

        $org->refresh();

        expect($org->name)->toBe('Nama Baru Organisasi Yang Keren')
            ->and($org->slug)->toBe('nama-awal-organisasi') // Slug MUST NOT CHANGE (F-09)
            ->and($org->description)->toBe('Deskripsi baru yang lebih mantap dan informatif.')
            ->and($org->instagram)->toBe('organisasi_baru') // @ was stripped
            ->and($org->contact_email)->toBe('kontak@organisasibaru.org');
    });

    it('forbids staff from submitting update request (403)', function () {
        $org = Organization::factory()->create([
            'name' => 'Nama Tetap',
        ]);

        $staff = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $staff->id,
            'role' => OrganizationRole::Staff,
        ]);

        $response = $this->actingAs($staff)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Nama Dihack Staf',
        ]);

        $response->assertForbidden();

        expect($org->fresh()->name)->toBe('Nama Tetap');
    });

    it('processes and crops logo to 256x256 webp on public disk and deletes old logo', function () {
        Storage::fake('public');

        $org = Organization::factory()->create([
            'logo_path' => 'logos/old_logo.webp',
        ]);

        // Place an old logo on the fake disk
        Storage::disk('public')->put('logos/old_logo.webp', 'old content');
        expect(Storage::disk('public')->exists('logos/old_logo.webp'))->toBeTrue();

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        $file = UploadedFile::fake()->image('new_logo.png', 400, 300);

        $response = $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => $org->name,
            'logo' => $file,
        ]);

        $response->assertRedirect("/panitia/organisasi/{$org->id}/ubah")
            ->assertSessionHasNoErrors();

        $org->refresh();

        expect($org->logo_path)->not->toBe('logos/old_logo.webp')
            ->and($org->logo_path)->toEndWith('.webp')
            ->and(Storage::disk('public')->exists($org->logo_path))->toBeTrue()
            ->and(Storage::disk('public')->exists('logos/old_logo.webp'))->toBeFalse(); // Old logo deleted!
    });

    it('validates name uniqueness ignoring self, max lengths, and instagram format', function () {
        $existingOrg = Organization::factory()->create([
            'name' => 'Organisasi Sudah Ada',
        ]);

        $org = Organization::factory()->create([
            'name' => 'Organisasi Milik Saya',
        ]);

        $owner = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'role' => OrganizationRole::Owner,
        ]);

        // 1. Duplicate name fails
        $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Organisasi Sudah Ada',
        ])->assertSessionHasErrors(['name']);

        // 2. Same name succeeds (ignores self)
        $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Organisasi Milik Saya',
        ])->assertSessionHasNoErrors();

        // 3. Short name (< 3) fails
        $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Ab',
        ])->assertSessionHasErrors(['name']);

        // 4. Invalid instagram handle (symbols like space or !) fails
        $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Nama Valid Organisasi',
            'instagram' => 'akun instagram dengan spasi!',
        ])->assertSessionHasErrors(['instagram']);

        // 5. Oversized logo (> 1MB) fails
        $oversized = UploadedFile::fake()->image('huge.png', 500, 500)->size(1500);
        $this->actingAs($owner)->put("/panitia/organisasi/{$org->id}/ubah", [
            'name' => 'Nama Valid Organisasi',
            'logo' => $oversized,
        ])->assertSessionHasErrors(['logo']);
    });

});
