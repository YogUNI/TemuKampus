<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci skema 2.2d terhadap docs/02-ARCHITECTURE.md §5.2 (tag `erd-v1`).
 * Helper ada di tests/Pest.php: columnsOf(), insertUser(), insertEvent(), insertRegistration().
 */
it('creates the registration and log tables', function () {
    expect(Schema::hasTable('registrations'))->toBeTrue()
        ->and(Schema::hasTable('registration_status_logs'))->toBeTrue()
        ->and(Schema::hasTable('moderation_logs'))->toBeTrue();
});

it('has all 20 documented registration columns in order', function () {
    expect(array_keys(columnsOf('registrations')))->toBe([
        'id', 'event_id', 'user_id', 'ticket_code', 'status', 'amount_due', 'unique_code',
        'payment_proof_path', 'payment_proof_hash', 'proof_uploaded_at', 'review_note', 'verified_by',
        'verified_at', 'answers', 'consent_at', 'checked_in_at', 'checked_in_by', 'cancelled_at',
        'created_at', 'updated_at',
    ]);
});

it('types and defaults the registration columns as documented', function () {
    $c = columnsOf('registrations');

    expect($c['ticket_code']['type'])->toBe('varchar(16)')
        ->and($c['status']['type'])->toBe('varchar(30)')
        ->and($c['amount_due']['type'])->toBe('int unsigned')
        ->and($c['amount_due']['nullable'])->toBeFalse()
        ->and($c['unique_code']['type'])->toBe('smallint unsigned')
        ->and($c['unique_code']['nullable'])->toBeTrue()
        ->and($c['payment_proof_path']['type'])->toBe('varchar(255)')
        ->and($c['payment_proof_hash']['type'])->toBe('char(64)')
        ->and($c['answers']['type'])->toBe('json')
        ->and($c['consent_at']['type'])->toBe('timestamp')
        ->and($c['consent_at']['nullable'])->toBeFalse()
        ->and($c['checked_in_at']['nullable'])->toBeTrue()
        ->and($c['cancelled_at']['nullable'])->toBeTrue();
});

it('indexes registrations as documented', function () {
    $indexes = collect(Schema::getIndexes('registrations'))->keyBy('name');

    expect($indexes['registrations_event_id_user_id_unique']['unique'])->toBeTrue()
        ->and($indexes['registrations_event_id_user_id_unique']['columns'])->toBe(['event_id', 'user_id'])
        ->and($indexes['registrations_ticket_code_unique']['unique'])->toBeTrue()
        ->and($indexes['registrations_event_id_status_index']['columns'])->toBe(['event_id', 'status'])
        ->and($indexes['registrations_event_id_payment_proof_hash_index']['columns'])
        ->toBe(['event_id', 'payment_proof_hash']);
});

it('applies the documented delete rules on registrations', function () {
    $foreign = collect(Schema::getForeignKeys('registrations'))->keyBy('columns.0');

    expect($foreign['event_id']['on_delete'])->toBe('restrict')
        ->and($foreign['user_id']['on_delete'])->toBe('restrict')
        ->and($foreign['verified_by']['on_delete'])->toBe('set null')
        ->and($foreign['checked_in_by']['on_delete'])->toBe('set null');
});

it('allows one registration per participant per event', function () {
    $eventId = insertEvent('seminar-nasional');
    $userId = insertUser('peserta@example.test');

    insertRegistration($eventId, $userId);

    expect(fn () => insertRegistration($eventId, $userId))->toThrow(QueryException::class);

    // event lain tetap boleh
    $otherEventId = insertEvent('workshop-ui');
    insertRegistration($otherEventId, $userId);

    expect(DB::table('registrations')->count())->toBe(2);
});

it('rejects duplicate ticket codes across events', function () {
    $first = insertEvent('seminar-nasional');
    $second = insertEvent('workshop-ui');
    $user = insertUser('peserta@example.test');

    insertRegistration($first, $user, ['ticket_code' => 'TK-7F3KQ9']);

    expect(fn () => insertRegistration($second, insertUser('lain@example.test'), ['ticket_code' => 'TK-7F3KQ9']))
        ->toThrow(QueryException::class);
});

it('keeps registrations when the event or participant cannot be deleted', function () {
    $eventId = insertEvent('seminar-nasional');
    $userId = insertUser('peserta@example.test');
    insertRegistration($eventId, $userId);

    expect(fn () => DB::table('events')->where('id', $eventId)->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('users')->where('id', $userId)->delete())
        ->toThrow(QueryException::class);

    expect(DB::table('registrations')->count())->toBe(1);
});

it('clears the verifier when that user is deleted', function () {
    $eventId = insertEvent('seminar-nasional');
    $userId = insertUser('peserta@example.test');
    $verifierId = insertUser('panitia@example.test');

    $registrationId = insertRegistration($eventId, $userId, [
        'verified_by' => $verifierId,
        'verified_at' => now(),
    ]);

    DB::table('users')->where('id', $verifierId)->delete();

    expect(DB::table('registrations')->where('id', $registrationId)->value('verified_by'))->toBeNull();
});

it('matches the documented registration_status_logs schema', function () {
    $c = columnsOf('registration_status_logs');

    expect(array_keys($c))->toBe([
        'id', 'registration_id', 'from_status', 'to_status', 'actor_id', 'note', 'created_at',
    ])
        ->and($c['from_status']['type'])->toBe('varchar(30)')
        ->and($c['from_status']['nullable'])->toBeTrue()
        ->and($c['to_status']['type'])->toBe('varchar(30)')
        ->and($c['to_status']['nullable'])->toBeFalse()
        ->and($c['created_at']['nullable'])->toBeFalse();

    // append-only: tidak ada updated_at
    expect($c)->not->toHaveKey('updated_at');

    $foreign = collect(Schema::getForeignKeys('registration_status_logs'))->keyBy('columns.0');
    expect($foreign['registration_id']['on_delete'])->toBe('cascade')
        ->and($foreign['actor_id']['on_delete'])->toBe('set null');
});

it('fills created_at automatically and removes logs with the registration', function () {
    $eventId = insertEvent('seminar-nasional');
    $userId = insertUser('peserta@example.test');
    $registrationId = insertRegistration($eventId, $userId);

    DB::table('registration_status_logs')->insert([
        'registration_id' => $registrationId,
        'from_status' => null,
        'to_status' => 'confirmed',
    ]);

    $log = DB::table('registration_status_logs')->first();

    expect($log->created_at)->not->toBeNull()
        ->and($log->from_status)->toBeNull();

    DB::table('registrations')->where('id', $registrationId)->delete();

    expect(DB::table('registration_status_logs')->count())->toBe(0);
});

it('matches the documented moderation_logs schema', function () {
    $c = columnsOf('moderation_logs');

    expect(array_keys($c))->toBe([
        'id', 'actor_id', 'action', 'target_type', 'target_id', 'reason', 'meta', 'created_at',
    ])
        ->and($c['action']['type'])->toBe('varchar(50)')
        ->and($c['target_type']['type'])->toBe('varchar(50)')
        ->and($c['target_id']['type'])->toBe('bigint unsigned')
        ->and($c['meta']['type'])->toBe('json')
        ->and($c['meta']['nullable'])->toBeTrue()
        ->and($c['created_at']['nullable'])->toBeFalse();

    expect($c)->not->toHaveKey('updated_at');

    $indexes = collect(Schema::getIndexes('moderation_logs'))->keyBy('name');
    expect($indexes['moderation_logs_target_type_target_id_index']['columns'])->toBe(['target_type', 'target_id']);

    $foreign = collect(Schema::getForeignKeys('moderation_logs'))->firstWhere('columns.0', 'actor_id');
    expect($foreign['on_delete'])->toBe('restrict');
});

it('records moderation logs without a foreign key on the target', function () {
    $actorId = insertUser('superadmin@example.test');
    $eventId = insertEvent('seminar-nasional');

    DB::table('moderation_logs')->insert([
        'actor_id' => $actorId,
        'action' => 'event.hide',
        'target_type' => 'event',
        'target_id' => $eventId,
        'reason' => 'Konten tidak pantas.',
    ]);

    $log = DB::table('moderation_logs')->first();

    expect($log->created_at)->not->toBeNull()
        ->and($log->target_id)->toBe($eventId);

    // target hilang tanpa merusak log (tidak ada FK ke target)
    DB::table('events')->where('id', $eventId)->delete();

    expect(DB::table('moderation_logs')->count())->toBe(1);
});

it('refuses to delete a moderation actor who has logs', function () {
    $actorId = insertUser('superadmin@example.test');

    DB::table('moderation_logs')->insert([
        'actor_id' => $actorId,
        'action' => 'user.suspend',
        'target_type' => 'user',
        'target_id' => 999,
    ]);

    expect(fn () => DB::table('users')->where('id', $actorId)->delete())
        ->toThrow(QueryException::class);
});
