<?php

use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Sub-step 3.4 — QA Responsif, Aksesibilitas WCAG 2.2 AA, dan Anti-Slop
|--------------------------------------------------------------------------
*/

it('ensures all 11 main pages render with an h1 element', function () {
    $this->withoutVite();

    $organization = Organization::factory()->create(['name' => 'HIMA TI']);

    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $organization->id,
        'user_id' => $admin->id,
    ]);

    $user = User::factory()->umb()->create();

    $event = Event::factory()->published()->create([
        'organization_id' => $organization->id,
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);

    // 1. Beranda
    $res = $this->get('/')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 2. Acara
    $res = $this->get('/acara')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 3. Detail Event
    $res = $this->get('/e/'.$event->slug)->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 4. Login
    $res = $this->get('/login')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 5. Register
    $res = $this->get('/register')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 6. Tiket Saya (auth)
    $res = $this->actingAs($user)->get('/tiket')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 7. Detail Tiket (auth)
    $res = $this->actingAs($user)->get('/tiket/'.$registration->ticket_code)->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 8. Wizard Panitia (admin)
    $res = $this->actingAs($admin)->get('/panitia/acara/buat')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 9. Dashboard Superadmin (superadmin)
    $res = $this->actingAs($superadmin)->get('/admin')->assertOk();
    expect($res->getContent())->toMatch('/<h1[^>]*>/i');

    // 10. Dev Komponen (view)
    $devKomponenHtml = view('dev.komponen')->render();
    expect($devKomponenHtml)->toMatch('/<h1[^>]*>/i');

    // 11. Dev Halaman (view)
    $devHalamanHtml = view('dev.halaman', [
        'events' => Event::query()->take(2)->get(),
        'registration' => $registration,
        'registrations' => Registration::query()->paginate(5),
        'stats' => [
            ['label' => 'Pendaftaran aktif', 'value' => 10, 'hint' => 'Dihitung terhadap kuota', 'icon' => 'ticket'],
        ],
        'tabs' => [
            ['id' => 'semua', 'label' => 'Semua', 'count' => 10],
            ['id' => 'menunggu', 'label' => 'Menunggu', 'count' => 5],
            ['id' => 'terkonfirmasi', 'label' => 'Terkonfirmasi', 'count' => 5],
        ],
    ])->render();
    expect($devHalamanHtml)->toMatch('/<h1[^>]*>/i');
});

it('ensures skip links and viewport-fit meta exist across all layouts', function () {
    $this->withoutVite();

    $superadmin = User::factory()->superadmin()->create();

    // App layout
    $appHtml = $this->get('/')->assertOk()->getContent();
    expect($appHtml)
        ->toContain('href="#konten"')
        ->toContain('id="konten"')
        ->toContain('content="width=device-width, initial-scale=1, viewport-fit=cover"');

    // Auth layout
    $authHtml = $this->get('/login')->assertOk()->getContent();
    expect($authHtml)
        ->toContain('href="#konten"')
        ->toContain('id="konten"')
        ->toContain('content="width=device-width, initial-scale=1, viewport-fit=cover"');

    // Panel layout
    $panelHtml = $this->actingAs($superadmin)->get('/admin')->assertOk()->getContent();
    expect($panelHtml)
        ->toContain('href="#konten"')
        ->toContain('id="konten"')
        ->toContain('content="width=device-width, initial-scale=1, viewport-fit=cover"');
});

it('strictly enforces no hardcoded hex color codes in any blade view file', function () {
    $viewFiles = glob(resource_path('views/**/*.blade.php'));
    $nestedFiles = glob(resource_path('views/**/**/*.blade.php'));
    $allFiles = array_unique(array_merge($viewFiles ?: [], $nestedFiles ?: []));

    $violations = [];

    foreach ($allFiles as $file) {
        $content = file_get_contents($file);
        if ($content === false) {
            continue;
        }

        // Pattern matches #abc or #abcdef, but avoids Blade comments or URL fragments
        if (preg_match_all('/(?<!&|&amp;)#(?:[0-9a-fA-F]{3,4}){1,2}\b/', $content, $matches)) {
            $violations[$file] = $matches[0];
        }
    }

    expect($violations)->toBeEmpty();
});

it('strictly enforces no middle dot separators in any blade view file', function () {
    $viewFiles = glob(resource_path('views/**/*.blade.php'));
    $nestedFiles = glob(resource_path('views/**/**/*.blade.php'));
    $allFiles = array_unique(array_merge($viewFiles ?: [], $nestedFiles ?: []));

    $violations = [];

    foreach ($allFiles as $file) {
        $content = file_get_contents($file);
        if ($content === false) {
            continue;
        }

        if (str_contains($content, '·')) {
            $violations[] = $file;
        }
    }

    expect($violations)->toBeEmpty();
});

it('keeps the auth panel legible with an inverted mark on cobalt', function () {
    $this->withoutVite();

    $html = $this->get('/login')->getContent();

    expect($html)
        // Panel Cobalt memakai tiket putih + takik Cobalt, bukan putih di atas putih.
        ->toContain('bg-cobalt-500')
        ->toContain('fill-white')
        ->not->toContain('text-signal-500');
});
