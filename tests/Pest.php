<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Helper skema (dipakai beberapa feature test)
|--------------------------------------------------------------------------
*/

/**
 * @return array<string, array<string, mixed>>
 */
function columnsOf(string $table): array
{
    return collect(Schema::getColumns($table))->mapWithKeys(fn (array $c) => [$c['name'] => $c])->all();
}

function insertUser(string $email, ?string $nim = null): int
{
    return DB::table('users')->insertGetId([
        'name' => 'Raka Pratama',
        'email' => $email,
        'password' => bcrypt('rahasia'),
        'nim' => $nim,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function insertOrganization(string $slug, array $attributes = []): int
{
    return DB::table('organizations')->insertGetId(array_merge([
        'name' => 'HIMA TI',
        'slug' => $slug,
        'type' => 'hima',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function insertEvent(string $slug, array $attributes = []): int
{
    return DB::table('events')->insertGetId(array_merge([
        'organization_id' => insertOrganization('org-'.$slug),
        'created_by' => insertUser($slug.'@example.test'),
        'title' => 'Seminar Nasional',
        'slug' => $slug,
        'format' => 'offline',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function insertRegistration(int $eventId, int $userId, array $attributes = []): int
{
    return DB::table('registrations')->insertGetId(array_merge([
        'event_id' => $eventId,
        'user_id' => $userId,
        'ticket_code' => 'TK-'.strtoupper(Str::random(6)),
        'status' => 'confirmed',
        'amount_due' => 0,
        'consent_at' => now(),
    ], $attributes));
}
