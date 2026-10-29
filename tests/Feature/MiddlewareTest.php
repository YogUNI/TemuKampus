<?php

use App\Enums\Role;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureProfileComplete;
use App\Http\Middleware\EnsureRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
|--------------------------------------------------------------------------
| Sub-step 4.7 — Middleware EnsureRole, EnsureActive, EnsureProfileComplete
| (docs/02-ARCHITECTURE.md §4.3 & §10)
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.7 Middleware suite', function () {
    /*
    |--------------------------------------------------------------------------
    | EnsureRole middleware
    |--------------------------------------------------------------------------
    */
    describe('EnsureRole middleware', function () {
        it('allows user with matching role to access route', function () {
            $user = User::factory()->superadmin()->create();

            $middleware = new EnsureRole;
            $request = Request::create('/admin', 'GET');
            $request->setUserResolver(fn () => $user);

            $passed = false;
            $response = $middleware->handle($request, function () use (&$passed) {
                $passed = true;

                return new Response('OK');
            }, 'superadmin');

            expect($passed)->toBeTrue();
            expect($response->getContent())->toBe('OK');
        });

        it('supports multiple roles in a single parameter (e.g. role:admin,superadmin)', function () {
            $adminUser = User::factory()->admin()->create();
            $superadminUser = User::factory()->superadmin()->create();

            $middleware = new EnsureRole;

            // Admin lolos
            $req1 = Request::create('/panel', 'GET');
            $req1->setUserResolver(fn () => $adminUser);
            $res1 = $middleware->handle($req1, fn () => new Response('OK-ADMIN'), 'admin,superadmin');
            expect($res1->getContent())->toBe('OK-ADMIN');

            // Superadmin lolos
            $req2 = Request::create('/panel', 'GET');
            $req2->setUserResolver(fn () => $superadminUser);
            $res2 = $middleware->handle($req2, fn () => new Response('OK-SUPER'), 'admin', 'superadmin');
            expect($res2->getContent())->toBe('OK-SUPER');
        });

        it('aborts with 403 when user does not have allowed role', function () {
            $normalUser = User::factory()->create([
                'role' => Role::User->value,
            ]);

            $middleware = new EnsureRole;
            $request = Request::create('/admin', 'GET');
            $request->setUserResolver(fn () => $normalUser);

            $this->expectException(HttpException::class);
            $middleware->handle($request, fn () => new Response('OK'), 'superadmin');
        });

        it('returns 403 json response when user lacks role on json request', function () {
            $normalUser = User::factory()->create([
                'role' => Role::User->value,
            ]);

            $middleware = new EnsureRole;
            $request = Request::create('/admin', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
            $request->setUserResolver(fn () => $normalUser);

            $response = $middleware->handle($request, fn () => new Response('OK'), 'superadmin');

            expect($response->getStatusCode())->toBe(403);
            expect(json_decode((string) $response->getContent(), true)['message'])
                ->toBe('Kamu tidak memiliki izin untuk mengakses halaman ini.');
        });

        it('redirects guests to login when accessing route with role middleware', function () {
            $middleware = new EnsureRole;
            $request = Request::create('/admin', 'GET');

            $response = $middleware->handle($request, fn () => new Response('OK'), 'superadmin');

            expect($response->isRedirection())->toBeTrue();
            expect($response->headers->get('Location'))->toBe(route('login'));
        });

        it('returns 401 json response when guest accesses role middleware via json request', function () {
            $middleware = new EnsureRole;
            $request = Request::create('/admin', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);

            $response = $middleware->handle($request, fn () => new Response('OK'), 'superadmin');

            expect($response->getStatusCode())->toBe(401);
            expect(json_decode((string) $response->getContent(), true)['message'])->toBe('Unauthenticated.');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | EnsureProfileComplete middleware
    |--------------------------------------------------------------------------
    */
    describe('EnsureProfileComplete middleware', function () {
        it('allows user with complete profile to proceed', function () {
            $user = User::factory()->umb()->create([
                'name' => 'Budi Sudarsono',
                'phone' => '+6281234567890',
            ]);

            $middleware = new EnsureProfileComplete;
            $request = Request::create('/e/sample-slug/daftar', 'GET');
            $request->setUserResolver(fn () => $user);

            $passed = false;
            $response = $middleware->handle($request, function () use (&$passed) {
                $passed = true;

                return new Response('OK-REGISTER');
            });

            expect($passed)->toBeTrue();
            expect($response->getContent())->toBe('OK-REGISTER');
        });

        it('redirects user with incomplete profile (missing phone) to profile page with warning message', function () {
            $user = User::factory()->umb()->create([
                'phone' => null,
            ]);

            $middleware = new EnsureProfileComplete;
            $request = Request::create('/e/sample-slug/daftar', 'GET');
            $request->setUserResolver(fn () => $user);

            $response = $middleware->handle($request, fn () => new Response('OK'));

            expect($response->isRedirection())->toBeTrue();
            expect($response->headers->get('Location'))->toBe(route('profile.show'));
            expect(session('warning'))->toBe('Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.');
        });

        it('returns 403 json response when incomplete profile makes json request', function () {
            $user = User::factory()->umb()->create([
                'phone' => null,
            ]);

            $middleware = new EnsureProfileComplete;
            $request = Request::create('/e/sample-slug/daftar', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
            $request->setUserResolver(fn () => $user);

            $response = $middleware->handle($request, fn () => new Response('OK'));

            expect($response->getStatusCode())->toBe(403);
            $data = json_decode((string) $response->getContent(), true);
            expect($data['message'])->toBe('Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.');
            expect($data['redirect'])->toBe(route('profile.show'));
        });

        it('redirects guests to login when accessing route with profile.complete middleware', function () {
            $middleware = new EnsureProfileComplete;
            $request = Request::create('/e/sample-slug/daftar', 'GET');

            $response = $middleware->handle($request, fn () => new Response('OK'));

            expect($response->isRedirection())->toBeTrue();
            expect($response->headers->get('Location'))->toBe(route('login'));
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Integration with actual web routes
    |--------------------------------------------------------------------------
    */
    describe('Route protection integration', function () {
        it('protects /admin with role:superadmin middleware alias', function () {
            $this->withoutVite();

            // 1. User biasa ditolak 403
            $user = User::factory()->create(['role' => Role::User->value]);
            $this->actingAs($user)->get('/admin')->assertForbidden();

            // 2. Panitia (admin) ditolak 403
            $admin = User::factory()->admin()->create();
            $this->actingAs($admin)->get('/admin')->assertForbidden();

            // 3. Superadmin diizinkan
            $superadmin = User::factory()->superadmin()->create();
            $this->actingAs($superadmin)->get('/admin')->assertOk();
        });

        it('protects /e/{slug}/daftar with profile.complete middleware alias', function () {
            $this->withoutVite();

            $event = Event::factory()->published()->create();

            // User dengan profil belum lengkap (phone kosong)
            $incompleteUser = User::factory()->umb()->create([
                'phone' => null,
            ]);

            $response = $this->actingAs($incompleteUser)->get('/e/'.$event->slug.'/daftar');

            $response->assertRedirect(route('profile.show'));
            $response->assertSessionHas('warning', 'Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.');

            // User dengan profil lengkap diizinkan
            $completeUser = User::factory()->umb()->create([
                'phone' => '+6281234567890',
            ]);

            $this->actingAs($completeUser)
                ->get('/e/'.$event->slug.'/daftar')
                ->assertOk();
        });
    });
});
