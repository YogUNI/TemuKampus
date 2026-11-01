<?php

use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| F-29 Ringkasan superadmin — angka, panel, cache, akses
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    // Cache 60 detik harus diisolasi antar tes (store array dipakai bersama).
    Cache::flush();
});

function superadmin(): User
{
    return User::factory()->superadmin()->create();
}

it('sends guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('forbids a committee member from opening the dashboard', function () {
    $this->withoutVite();

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('renders the four headline cards', function () {
    $this->withoutVite();

    $this->actingAs(superadmin())->get('/admin')
        ->assertOk()
        ->assertSee('Pengguna')
        ->assertSee('Organisasi aktif')
        ->assertSee('Event terbit mendatang')
        ->assertSee('Pengajuan menunggu')
        ->assertSee('pendaftaran dalam 30 hari terakhir')
        ->assertSee('Angka diperbarui otomatis setiap 60 detik.')
        ->assertSee('Data per');
});

it('counts only active organisations', function () {
    $admin = superadmin();

    Organization::factory()->create();
    Organization::factory()->suspended()->create();

    Cache::flush();

    expect($this->actingAs($admin)->get('/admin')->assertOk()->viewData('organizationsActive'))->toBe(1);
});

it('counts only published events that have not ended', function () {
    $admin = superadmin();

    Event::factory()->published()->count(2)->create([
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);
    Event::factory()->published()->ended()->create();
    Event::factory()->draft()->create();
    Event::factory()->hidden()->create();

    Cache::flush();

    expect($this->actingAs($admin)->get('/admin')->assertOk()->viewData('eventsUpcoming'))->toBe(2);
});

it('counts only applications that still wait for a decision', function () {
    $admin = superadmin();

    OrganizerApplication::factory()->count(2)->create();
    OrganizerApplication::factory()->approved()->create();
    OrganizerApplication::factory()->rejected()->create();

    Cache::flush();

    expect($this->actingAs($admin)->get('/admin')->assertOk()->viewData('applicationsPending'))->toBe(2);
});

it('explains what every number means', function () {
    $this->withoutVite();

    $this->actingAs(superadmin())->get('/admin')
        ->assertOk()
        ->assertSee('dalam 7 hari terakhir')
        ->assertSee('Tidak termasuk yang ditangguhkan')
        ->assertSee('Terbit, tidak disembunyikan, belum berakhir')
        ->assertSee('Perlu ditinjau');
});

it('lists only pending applications, newest first', function () {
    $admin = superadmin();

    $older = OrganizerApplication::factory()->create([
        'proposed_org_name' => 'UKM Robotika',
        'created_at' => now()->subDays(3),
    ]);
    $newer = OrganizerApplication::factory()->create([
        'proposed_org_name' => 'HIMA Arsitektur',
        'created_at' => now()->subDay(),
    ]);
    OrganizerApplication::factory()->approved()->create(['proposed_org_name' => 'UKM Sudah Disetujui']);

    $this->withoutVite();

    $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('UKM Robotika')
        ->and($html)->toContain('HIMA Arsitektur')
        ->and($html)->not->toContain('UKM Sudah Disetujui')
        ->and(strpos($html, 'HIMA Arsitektur'))->toBeLessThan(strpos($html, 'UKM Robotika'))
        ->and($html)->toContain('/admin/pengajuan/'.$newer->id);
});

it('shows an empty state when no application is waiting', function () {
    $this->withoutVite();

    $this->actingAs(superadmin())->get('/admin')
        ->assertOk()
        ->assertSee('Tidak ada pengajuan yang menunggu.');
});

it('lists moderation activity with Indonesian labels', function () {
    $admin = superadmin();
    $target = User::factory()->create(['name' => 'Raka Pratama']);

    ModerationLog::factory()->create([
        'actor_id' => $admin->id,
        'action' => 'user.suspend',
        'target_type' => 'user',
        'target_id' => $target->id,
        'created_at' => now(),
    ]);

    $this->withoutVite();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Aktivitas terbaru')
        ->assertSee('Menangguhkan akun')
        ->assertSee('Akun #'.$target->id)
        ->assertSee('oleh '.$admin->name);
});

it('shows an empty state when nothing was moderated yet', function () {
    $this->withoutVite();

    $this->actingAs(superadmin())->get('/admin')
        ->assertOk()
        ->assertSee('Belum ada aktivitas moderasi.');
});

it('lists accounts whose NIM matches no study programme', function () {
    $admin = superadmin();
    User::factory()->create(['name' => 'Nim Misterius', 'nim' => '99924010001', 'study_program_id' => null]);

    $this->withoutVite();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Akun dengan prodi tak dikenal')
        ->assertSee('Nim Misterius')
        ->assertSee('99924010001');
});

it('reports all clear when every NIM is recognised', function () {
    $admin = superadmin();
    $program = StudyProgram::factory()->create();

    User::factory()->create(['nim' => '41524010002', 'study_program_id' => $program->id]);

    $this->withoutVite();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Semua NIM dikenali sistem.');
});

it('caches the numbers for sixty seconds', function () {
    $admin = superadmin();

    $before = $this->actingAs($admin)->get('/admin')->assertOk()->viewData('usersTotal');

    User::factory()->count(3)->create();

    $after = $this->actingAs($admin)->get('/admin')->assertOk()->viewData('usersTotal');

    expect($after)->toBe($before);

    Cache::flush();

    expect($this->actingAs($admin)->get('/admin')->assertOk()->viewData('usersTotal'))
        ->toBe($before + 3);
});

it('clears cache and shows fresh numbers when refresh parameter is provided', function () {
    $admin = superadmin();

    $before = $this->actingAs($admin)->get('/admin')->assertOk()->viewData('usersTotal');

    User::factory()->count(2)->create();

    // Tanpa refresh: tetap nilai lama karena cache 60s
    $cached = $this->actingAs($admin)->get('/admin')->assertOk()->viewData('usersTotal');
    expect($cached)->toBe($before);

    // Dengan ?refresh=1: cache direset otomatis dan mengembalikan nilai baru
    $refreshed = $this->actingAs($admin)->get('/admin?refresh=1')->assertOk()->viewData('usersTotal');
    expect($refreshed)->toBe($before + 2);
});

it('displays the refresh button and deep links in the dashboard', function () {
    $this->withoutVite();

    $this->actingAs(superadmin())->get('/admin')
        ->assertOk()
        ->assertSee('Segarkan')
        ->assertSee('/admin?refresh=1')
        ->assertSee('/admin/pengguna')
        ->assertSee('/admin/organisasi')
        ->assertSee('/admin/acara');
});
