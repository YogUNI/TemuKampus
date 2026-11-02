<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

/*
| Retensi bukti pembayaran (BR-27, docs/02-ARCHITECTURE.md §16.3).
| Berkas dihapus setelah acara berakhir melewati masa retensi; baris tetap ada.
*/

beforeEach(function () {
    Storage::fake('proofs');

    $this->user = User::factory()->create();
});

/**
 * Buat pendaftaran dengan berkas bukti nyata di disk palsu.
 */
function proofRegistration(User $user, string $endAt, array $attributes = []): Registration
{
    $event = Event::factory()->published()->paid(25000)->create([
        'end_at' => $endAt,
    ]);

    $path = $event->id.'/bukti-'.uniqid().'.jpg';
    Storage::disk('proofs')->put($path, 'isi-bukti-transfer');

    return Registration::factory()->create(array_merge([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'payment_proof_path' => $path,
    ], $attributes));
}

it('deletes proofs for events that ended past the retention window', function () {
    $registration = proofRegistration($this->user, now()->subDays(120)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $this->artisan('proofs:purge')->assertSuccessful();

    Storage::disk('proofs')->assertMissing($path);

    expect($registration->fresh()->payment_proof_path)->toBeNull()
        ->and($registration->fresh())->not->toBeNull();
});

it('keeps proofs for events that ended inside the retention window', function () {
    $registration = proofRegistration($this->user, now()->subDays(30)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $this->artisan('proofs:purge')->assertSuccessful();

    Storage::disk('proofs')->assertExists($path);

    expect($registration->fresh()->payment_proof_path)->toBe($path);
});

it('keeps proofs for events that have not ended yet', function () {
    $registration = proofRegistration($this->user, now()->addDays(5)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $this->artisan('proofs:purge')->assertSuccessful();

    Storage::disk('proofs')->assertExists($path);

    expect($registration->fresh()->payment_proof_path)->toBe($path);
});

it('honours the retention window from config', function () {
    config(['temukampus.proof_retention_days' => 10]);

    $registration = proofRegistration($this->user, now()->subDays(20)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $this->artisan('proofs:purge')->assertSuccessful();

    Storage::disk('proofs')->assertMissing($path);
    expect($registration->fresh()->payment_proof_path)->toBeNull();
});

it('lets the retention window be overridden on the command line', function () {
    $registration = proofRegistration($this->user, now()->subDays(20)->toDateTimeString());
    $path = $registration->payment_proof_path;

    // Default 90 hari: belum waktunya dipurge.
    $this->artisan('proofs:purge')->assertSuccessful();
    Storage::disk('proofs')->assertExists($path);

    $this->artisan('proofs:purge', ['--days' => 10])->assertSuccessful();
    Storage::disk('proofs')->assertMissing($path);
});

it('rejects an invalid retention window', function (int $days) {
    $this->artisan('proofs:purge', ['--days' => $days])->assertFailed();
})->with([0, -3]);

it('changes nothing in a dry run', function () {
    $registration = proofRegistration($this->user, now()->subDays(200)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $this->artisan('proofs:purge', ['--dry-run' => true])->assertSuccessful();

    Storage::disk('proofs')->assertExists($path);
    expect($registration->fresh()->payment_proof_path)->toBe($path);
});

it('clears the path even when the file is already gone', function () {
    $registration = proofRegistration($this->user, now()->subDays(150)->toDateTimeString());
    $path = $registration->payment_proof_path;

    Storage::disk('proofs')->delete($path);

    $this->artisan('proofs:purge')->assertSuccessful();

    expect($registration->fresh()->payment_proof_path)->toBeNull();
});

it('leaves registrations without a proof untouched', function () {
    $event = Event::factory()->published()->create(['end_at' => now()->subDays(200)]);

    $registration = Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $this->user->id,
        'payment_proof_path' => null,
    ]);

    $this->artisan('proofs:purge')->assertSuccessful();

    expect($registration->fresh()->payment_proof_path)->toBeNull()
        ->and($registration->fresh()->status)->toBe($registration->status);
});

it('also purges proofs of soft-deleted events', function () {
    $registration = proofRegistration($this->user, now()->subDays(200)->toDateTimeString());
    $path = $registration->payment_proof_path;

    $registration->event->delete();

    $this->artisan('proofs:purge')->assertSuccessful();

    Storage::disk('proofs')->assertMissing($path);
    expect($registration->fresh()->payment_proof_path)->toBeNull();
});

it('reports the number of purged files', function () {
    proofRegistration($this->user, now()->subDays(120)->toDateTimeString());
    proofRegistration($this->user, now()->subDays(150)->toDateTimeString());

    $this->artisan('proofs:purge')
        ->expectsOutputToContain('2 berkas dihapus')
        ->assertSuccessful();
});

it('is registered on the daily schedule', function () {
    $events = collect(app(Schedule::class)->events())
        ->map(fn ($event) => (string) $event->command);

    expect($events->contains(fn (string $command): bool => str_contains($command, 'proofs:purge')))->toBeTrue();
});
