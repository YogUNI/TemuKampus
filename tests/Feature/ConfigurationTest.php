<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

it('loads the domain configuration from docs/02-ARCHITECTURE.md §16.2', function () {
    expect(config('temukampus.proof_retention_days'))->toBe(90)
        ->and(config('temukampus.max_proof_kb'))->toBe(4096)
        ->and(config('temukampus.max_poster_kb'))->toBe(3072)
        ->and(config('temukampus.must_verify_email'))->toBeTrue()
        ->and(config('temukampus.unique_code_max'))->toBe(999)
        ->and(config('temukampus.unique_code_ttl_minutes'))->toBe(120)
        ->and(config('temukampus.ticket_code_prefix'))->toBe('TK')
        ->and(config('temukampus.unverified_prune_days'))->toBe(7);
});

it('stores payment proofs on a private disk', function () {
    expect(config('filesystems.disks.proofs.driver'))->toBe('local')
        ->and(config('filesystems.disks.proofs.root'))->toBe(storage_path('app/private/proofs'))
        ->and(config('filesystems.disks.proofs.serve'))->toBeFalse();
});

it('serves the public disk from storage/app/public', function () {
    expect(config('filesystems.disks.public.root'))->toBe(storage_path('app/public'))
        ->and(config('filesystems.disks.public.visibility'))->toBe('public');
});

it('guards against lazy loading and silently discarded attributes outside production', function () {
    expect(app()->isProduction())->toBeFalse()
        ->and(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});

it('uses immutable carbon dates', function () {
    expect(Date::now())->toBeInstanceOf(CarbonImmutable::class);
});
