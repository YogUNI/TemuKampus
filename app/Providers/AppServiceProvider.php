<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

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
    }
}
