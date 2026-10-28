<?php

use App\Models\Category;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\StudyProgram;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| F-10 Wizard event panitia — tampilan (sub-step 3.3e)
|--------------------------------------------------------------------------
*/

function organizerWithOrganization(?Organization $organization = null): array
{
    $organization ??= Organization::factory()->create(['name' => 'HIMA TI']);
    $user = User::factory()->admin()->create();

    OrganizationMember::factory()->owner()->create([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
    ]);

    return [$user, $organization];
}

it('sends guests to the login page', function () {
    $this->get('/panitia/acara/buat')->assertRedirect('/login');
});

it('asks users without an organisation to apply first', function () {
    $this->withoutVite();

    $this->actingAs(User::factory()->create())
        ->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Kamu belum punya organisasi')
        ->assertSee('Ajukan jadi penyelenggara');
});

it('renders the four step wizard for an organisation member', function () {
    [$user, $organization] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Buat acara')
        ->assertSee($organization->name)
        ->assertSee('Draf — belum tampil di katalog')
        ->assertSee('Info')
        ->assertSee('Waktu &amp; tempat', false)
        ->assertSee('Peserta &amp; kuota', false)
        ->assertSee('Pembayaran')
        ->assertSee('eventWizard', false);
});

it('renders every step 1 field with its hint', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('name="title"', false)
        ->assertSee('name="slug"', false)
        ->assertSee('name="category_id"', false)
        ->assertSee('name="summary"', false)
        ->assertSee('name="description"', false)
        ->assertSee('5–160 karakter')
        ->assertSee('Maksimal 280 karakter')
        ->assertSee('Disarankan 1080×1350 px (4:5).')
        ->assertSee('Poster wajib saat publikasi.');
});

it('renders every step 2 field with the WIB marker', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/panitia/acara/buat')->assertOk()->getContent();

    expect($html)
        ->toContain('name="format"')
        ->toContain('value="offline"')
        ->toContain('value="online"')
        ->toContain('value="hybrid"')
        ->toContain('name="location_name"')
        ->toContain('name="online_url"')
        ->toContain('name="start_at"')
        ->toContain('name="end_at"')
        ->toContain('name="registration_open_at"')
        ->toContain('name="registration_close_at"')
        ->toContain('Disimpan terenkripsi')
        ->and(substr_count($html, 'WIB'))->toBeGreaterThanOrEqual(4);
});

it('renders every step 3 field, including the eligibility builder', function () {
    $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
    StudyProgram::factory()->for($faculty)->create(['name' => 'Teknik Informatika']);

    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/panitia/acara/buat')->assertOk()->getContent();

    expect($html)
        ->toContain('value="public"')
        ->toContain('value="umb_only"')
        ->toContain('value="restricted"')
        ->toContain('Fakultas Ilmu Komputer')
        ->toContain('Teknik Informatika')
        ->toContain('name="cohort_min"')
        ->toContain('name="cohort_max"')
        ->toContain('name="quota"')
        ->toContain('name="skp_points"')
        ->toContain('name="certificate_provided"')
        ->toContain('name="wa_group_link"')
        ->toContain('Ringkasan syarat');
});

it('renders every step 4 field', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/panitia/acara/buat')->assertOk()->getContent();

    expect($html)
        ->toContain('name="is_paid"')
        ->toContain('name="price"')
        ->toContain('name="use_unique_code"')
        ->toContain('name="payment_bank_name"')
        ->toContain('name="payment_account_number"')
        ->toContain('name="payment_account_name"')
        ->toContain('name="payment_instructions"')
        ->toContain('Pembayaran diperiksa manual oleh panitia.');
});

it('lists the categories from the database', function () {
    Category::factory()->create(['name' => 'Seminar']);
    Category::factory()->create(['name' => 'Lomba']);

    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Seminar')
        ->assertSee('Lomba');
});

it('locks the save buttons until the server side exists', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/panitia/acara/buat')->assertOk()->getContent();

    expect($html)->toContain('Simpan draf')
        ->and($html)->toContain('Publikasikan')
        ->and($html)->toContain('Aktif setelah sub-step 6.3')
        ->and(substr_count($html, 'disabled'))->toBeGreaterThanOrEqual(2);
});

it('ships the wizard strings for the live preview and validation', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Terbuka untuk umum, termasuk peserta dari luar UMB.', false)
        ->assertSee('Khusus mahasiswa Universitas Mercu Buana.', false)
        ->assertSee('Khusus: :targets.', false)
        ->assertSee('Judul 5–160 karakter.', false);
});

it('groups study programmes by faculty', function () {
    $faculty = Faculty::factory()->create(['name' => 'Fakultas Teknik']);
    StudyProgram::factory()->for($faculty)->create(['name' => 'Teknik Sipil']);

    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Fakultas Teknik')
        ->assertSee('Teknik Sipil');
});

it('states the publish rules the server will enforce', function () {
    [$user] = organizerWithOrganization();

    $this->withoutVite();

    $this->actingAs($user)->get('/panitia/acara/buat')
        ->assertOk()
        ->assertSee('Wajib 30–10.000 karakter saat publikasi.')
        ->assertSee('Host harus chat.whatsapp.com.')
        ->assertSee('Durasi acara maksimal 14 hari sejak waktu mulai.', false)
        ->assertSee('Alamat halaman minimal 3 karakter', false)
        ->assertSee('Mahasiswa UMB', false);
});
