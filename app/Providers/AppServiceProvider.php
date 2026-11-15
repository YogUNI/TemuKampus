<?php

namespace App\Providers;

use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Listeners\SendEmailVerificationCode;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Blocks db:wipe, migrate:fresh, migrate:refresh, migrate:reset and
        // migrate:rollback whenever the app runs in production.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Fail loudly on N+1 queries and on silently discarded attributes while
        // developing; production stays lenient (docs/02-ARCHITECTURE.md §4.2).
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::shouldBeStrict(! $this->app->isProduction());

        Date::use(CarbonImmutable::class);

        $this->configureRateLimiting();
        $this->registerGates();

        // Registrasi baru → email berisi kode verifikasi 6 angka + tautan
        // cadangan (V2.4). Listener memastikan setiap akun punya kode aktif.
        Event::listen(Registered::class, SendEmailVerificationCode::class);

        // Notifikasi in-app yang tersimpan juga diteruskan ke HP (FCM).
        //
        // JANGAN didaftarkan manual di sini: Laravel menemukan listener di
        // app/Listeners secara otomatis (event discovery). Mendaftarkannya lagi
        // membuat satu notifikasi terkirim DUA KALI ke perangkat.
        // Listener: App\Listeners\SendPushForDatabaseNotification

        /*
         * Livewire memuat skripnya di akhir <body> sebagai skrip klasik, sedangkan
         * bundle kita adalah ES module di <head>. Tanpa `defer`, Livewire jalan
         * lebih dulu dan menyalakan Alpine-nya sendiri, lalu bundle kita menyalakan
         * Alpine kedua — akibatnya `$wire`/`wire:model` mati. Dengan `defer`,
         * bundle kita (Alpine + komponen) dieksekusi lebih dulu dan Livewire
         * memakai instance Alpine yang sama.
         */
        Livewire::useScriptTagAttributes(['defer' => true]);
    }

    /**
     * Daftarkan Gate otorisasi global (docs/02-ARCHITECTURE.md §11).
     */
    protected function registerGates(): void
    {
        Gate::define('access-organizer-area', function (User $user): bool {
            if (! $user->isActive()) {
                return false;
            }

            if ($user->role === Role::Superadmin) {
                return true;
            }

            return $user->role === Role::Admin
                && $user->organizations()->where('organizations.status', OrganizationStatus::Active)->exists();
        });

        Gate::define('access-admin-area', function (User $user): bool {
            return $user->isActive() && $user->role === Role::Superadmin;
        });
    }

    /**
     * Konfigurasi rate limiter bernama (sub-step 4.8, docs/02-ARCHITECTURE.md §13).
     * - login: 5 per menit per (email+IP) (F-02)
     * - register: 5 per jam per IP (F-01)
     * - upload: 10 per menit per user/IP (F-07, §10.3, §10.4)
     * - organizer-application: 3 per hari per user/IP (F-07)
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $username = class_exists(Fortify::class) ? Fortify::username() : 'email';
            $throttleKey = Str::transliterate(Str::lower((string) $request->input($username, $request->input('email', ''))).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perHour(5)->by((string) $request->ip());
        });

        // Limiter API memakai kunci bernama: throttle numerik di Laravel
        // memakai satu ember per domain+IP, sehingga `throttle:3,1` pada satu
        // rute akan ikut menghabiskan jatah rute lain (429 palsu).
        RateLimiter::for('api-register', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('api-verify-code', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(20)->by((string) $key);
        });

        RateLimiter::for('api-forgot-password', function (Request $request): Limit {
            return Limit::perMinute(3)->by((string) $request->ip());
        });

        RateLimiter::for('api-reset-password', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('api-profile-password', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(5)->by((string) $key);
        });

        RateLimiter::for('api-resend-code', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(3)->by((string) $key);
        });

        RateLimiter::for('upload', function (Request $request): Limit {
            $user = $request->user();
            $key = $user ? (string) $user->getAuthIdentifier() : (string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('organizer-application', function (Request $request): Limit {
            $user = $request->user();
            $key = $user ? (string) $user->getAuthIdentifier() : (string) $request->ip();

            return Limit::perDay(3)->by($key);
        });

        // Pasang throttle:register pada rute POST /register Fortify (F-01, Arch §13)
        Event::listen(RouteMatched::class, function (RouteMatched $event): void {
            if ($event->route->getName() === 'register.store') {
                $event->route->middleware('throttle:register');
            }
        });
    }
}
