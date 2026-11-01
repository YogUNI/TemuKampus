<?php

use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->withoutVite();
});

it('denies guests, regular users, and panitia from accessing moderation logs', function () {
    $routes = [
        '/admin/log',
        '/admin/log/export',
    ];

    foreach ($routes as $route) {
        $this->get($route)->assertRedirect('/login');
    }

    $user = User::factory()->umb()->create();
    foreach ($routes as $route) {
        $this->actingAs($user)->get($route)->assertForbidden();
    }

    $panitia = User::factory()->umb()->admin()->create();
    foreach ($routes as $route) {
        $this->actingAs($panitia)->get($route)->assertForbidden();
    }
});

it('renders moderation logs index with metrics and list', function () {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Super Admin UMB']);

    $log1 = ModerationLog::create([
        'actor_id' => $superadmin->id,
        'action' => 'event.hide',
        'target_type' => 'event',
        'target_id' => 10,
        'reason' => 'Poster mengandung unsur SARA',
        'meta' => [
            'event_title' => 'Konser Musik Kampus 2026',
        ],
    ]);

    $log2 = ModerationLog::create([
        'actor_id' => $superadmin->id,
        'action' => 'user.suspend',
        'target_type' => 'user',
        'target_id' => 20,
        'reason' => 'Penyalahgunaan akun mahasiswa',
        'meta' => [
            'user_name' => 'Ahmad Jailani',
            'nim' => '41522010099',
        ],
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/log');

    $response->assertOk()
        ->assertSee('Log Moderasi')
        ->assertSee('Riwayat audit seluruh tindakan moderasi')
        ->assertSee('Total Log')
        ->assertSee('Hari Ini')
        ->assertSee('Super Admin UMB')
        ->assertSee('Menyembunyikan acara')
        ->assertSee('Konser Musik Kampus 2026')
        ->assertSee('Poster mengandung unsur SARA')
        ->assertSee('Menangguhkan akun pengguna')
        ->assertSee('Ahmad Jailani')
        ->assertSee('Penyalahgunaan akun mahasiswa');
});

it('filters moderation logs by action, target type, actor, keyword, and date range', function () {
    $admin1 = User::factory()->superadmin()->create(['name' => 'Admin Satu', 'email' => 'admin1@temukampus.test']);
    $admin2 = User::factory()->superadmin()->create(['name' => 'Admin Dua', 'email' => 'admin2@temukampus.test']);

    // Log 1: event.hide by admin1
    $log1 = ModerationLog::create([
        'actor_id' => $admin1->id,
        'action' => 'event.hide',
        'target_type' => 'event',
        'target_id' => 101,
        'reason' => 'Judul provokatif',
        'meta' => ['event_title' => 'Acara Provokatif'],
        'created_at' => Carbon::now()->subDays(5),
    ]);

    // Log 2: user.suspend by admin2
    $log2 = ModerationLog::create([
        'actor_id' => $admin2->id,
        'action' => 'user.suspend',
        'target_type' => 'user',
        'target_id' => 202,
        'reason' => 'Akun spammer',
        'meta' => ['user_name' => 'Spammer User'],
        'created_at' => Carbon::now(),
    ]);

    // 1. Filter by action
    $actionResponse = $this->actingAs($admin1)->get('/admin/log?action=event.hide');
    $actionResponse->assertOk()
        ->assertSee('Acara Provokatif')
        ->assertDontSee('Spammer User');

    // 2. Filter by target_type
    $typeResponse = $this->actingAs($admin1)->get('/admin/log?target_type=user');
    $typeResponse->assertOk()
        ->assertSee('Spammer User')
        ->assertDontSee('Acara Provokatif');

    // 3. Filter by actor_id
    $actorResponse = $this->actingAs($admin1)->get("/admin/log?actor_id={$admin2->id}");
    $actorResponse->assertOk()
        ->assertSee('Spammer User')
        ->assertDontSee('Acara Provokatif');

    // 4. Filter by search keyword (q)
    $searchResponse = $this->actingAs($admin1)->get('/admin/log?q=provokatif');
    $searchResponse->assertOk()
        ->assertSee('Acara Provokatif')
        ->assertDontSee('Spammer User');

    // 5. Filter by date range (only today)
    $todayStr = Carbon::today()->toDateString();
    $dateResponse = $this->actingAs($admin1)->get("/admin/log?date_from={$todayStr}&date_to={$todayStr}");
    $dateResponse->assertOk()
        ->assertSee('Spammer User')
        ->assertDontSee('Acara Provokatif');
});

it('exports moderation logs to CSV with proper headers and data', function () {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Super Admin Export', 'email' => 'superadmin.export@temukampus.test']);

    ModerationLog::create([
        'actor_id' => $superadmin->id,
        'action' => 'organization.suspend',
        'target_type' => 'organization',
        'target_id' => 88,
        'reason' => 'Organisasi tidak aktif 2 semester',
        'meta' => [
            'organization_name' => 'HIMA Tidak Aktif',
            'organization_slug' => 'hima-nonaktif',
        ],
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/log/export');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    // Retrieve streamed content
    $content = $response->streamedContent();

    expect($content)->toContain('Super Admin Export')
        ->toContain('superadmin.export@temukampus.test')
        ->toContain('Menangguhkan organisasi')
        ->toContain('Organisasi')
        ->toContain('88')
        ->toContain('HIMA Tidak Aktif')
        ->toContain('Organisasi tidak aktif 2 semester');
});
