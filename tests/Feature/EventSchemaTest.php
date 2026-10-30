<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci skema 2.2c terhadap docs/02-ARCHITECTURE.md §5.2 (tag `erd-v1`).
 * Helper ada di tests/Pest.php: columnsOf(), insertUser(), insertOrganization(), insertEvent().
 */
it('creates the event tables', function () {
    expect(Schema::hasTable('events'))->toBeTrue()
        ->and(Schema::hasTable('event_faculties'))->toBeTrue()
        ->and(Schema::hasTable('event_study_programs'))->toBeTrue()
        ->and(Schema::hasTable('event_form_fields'))->toBeTrue();
});

it('has all 43 documented event columns in order', function () {
    $columns = columnsOf('events');

    expect(array_keys($columns))->toBe([
        'id', 'organization_id', 'created_by', 'category_id', 'title', 'slug', 'summary', 'description',
        'poster_path', 'format', 'location_name', 'location_address', 'online_url', 'start_at', 'end_at',
        'registration_open_at', 'registration_close_at', 'quota', 'is_paid', 'price', 'use_unique_code',
        'payment_bank_name', 'payment_account_number', 'payment_account_name', 'payment_qris_path',
        'payment_instructions', 'skp_points', 'certificate_provided', 'audience', 'cohort_min', 'cohort_max',
        'wa_group_link', 'status', 'published_at', 'hidden_at', 'hidden_by', 'hidden_reason',
        'cancellation_reason', 'cancelled_at', 'cancelled_by', 'deleted_at',
        'created_at', 'updated_at',
    ]);
});

it('types and defaults the event columns as documented', function () {
    $c = columnsOf('events');

    expect($c['title']['type'])->toBe('varchar(160)')
        ->and($c['slug']['type'])->toBe('varchar(191)')
        ->and($c['summary']['type'])->toBe('varchar(280)')
        ->and($c['description']['type'])->toBe('text')
        ->and($c['format']['type'])->toBe('varchar(10)')
        ->and($c['online_url']['type'])->toBe('text')
        ->and($c['online_url']['nullable'])->toBeTrue()
        ->and($c['wa_group_link']['type'])->toBe('text')
        ->and($c['start_at']['type'])->toBe('datetime')
        ->and($c['start_at']['nullable'])->toBeTrue()
        ->and($c['registration_close_at']['type'])->toBe('datetime')
        ->and($c['quota']['type'])->toBe('int unsigned')
        ->and($c['quota']['nullable'])->toBeTrue()
        ->and($c['price']['type'])->toBe('int unsigned')
        ->and((string) $c['price']['default'])->toBe('0')
        ->and($c['skp_points']['type'])->toBe('smallint unsigned')
        ->and($c['skp_points']['nullable'])->toBeTrue()
        ->and($c['cohort_min']['type'])->toBe('smallint unsigned')
        ->and($c['cohort_max']['type'])->toBe('smallint unsigned')
        ->and($c['payment_bank_name']['type'])->toBe('varchar(100)')
        ->and($c['payment_account_number']['type'])->toBe('varchar(50)')
        ->and($c['payment_account_name']['type'])->toBe('varchar(150)')
        ->and($c['payment_qris_path']['type'])->toBe('varchar(255)')
        ->and((string) $c['is_paid']['default'])->toBe('0')
        ->and((string) $c['use_unique_code']['default'])->toBe('1')
        ->and((string) $c['certificate_provided']['default'])->toBe('0')
        ->and((string) $c['audience']['default'])->toBe('umb_only')
        ->and((string) $c['status']['default'])->toBe('draft')
        ->and($c['published_at']['nullable'])->toBeTrue()
        ->and($c['hidden_at']['nullable'])->toBeTrue()
        ->and($c['deleted_at']['nullable'])->toBeTrue();
});

it('indexes events as documented', function () {
    $indexes = collect(Schema::getIndexes('events'))->keyBy('name');

    expect($indexes['events_slug_unique']['unique'])->toBeTrue()
        ->and($indexes['events_slug_unique']['columns'])->toBe(['slug'])
        ->and($indexes['events_status_start_at_index']['columns'])->toBe(['status', 'start_at'])
        ->and($indexes['events_hidden_at_index']['columns'])->toBe(['hidden_at'])
        ->and($indexes['events_skp_points_index']['columns'])->toBe(['skp_points'])
        ->and($indexes['events_organization_id_foreign']['columns'])->toBe(['organization_id'])
        ->and($indexes['events_category_id_foreign']['columns'])->toBe(['category_id']);
});

it('applies the documented delete rules on events', function () {
    $foreign = collect(Schema::getForeignKeys('events'))->keyBy('columns.0');

    expect($foreign['organization_id']['foreign_table'])->toBe('organizations')
        ->and($foreign['organization_id']['on_delete'])->toBe('restrict')
        ->and($foreign['created_by']['foreign_table'])->toBe('users')
        ->and($foreign['created_by']['on_delete'])->toBe('restrict')
        ->and($foreign['category_id']['on_delete'])->toBe('set null')
        ->and($foreign['hidden_by']['on_delete'])->toBe('set null');
});

it('refuses to delete an organization that still owns events', function () {
    $organizationId = insertOrganization('hima-ti');
    $userId = insertUser('panitia@example.test');

    DB::table('events')->insert([
        'organization_id' => $organizationId,
        'created_by' => $userId,
        'title' => 'Seminar Nasional',
        'slug' => 'seminar-nasional',
        'format' => 'offline',
    ]);

    expect(fn () => DB::table('organizations')->where('id', $organizationId)->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('users')->where('id', $userId)->delete())
        ->toThrow(QueryException::class);
});

it('clears the event category when the category is deleted', function () {
    $categoryId = DB::table('categories')->insertGetId([
        'name' => 'Seminar',
        'slug' => 'seminar',
        'sort_order' => 1,
    ]);

    $eventId = insertEvent('seminar-nasional', ['category_id' => $categoryId]);

    DB::table('categories')->where('id', $categoryId)->delete();

    expect(DB::table('events')->where('id', $eventId)->value('category_id'))->toBeNull();
});

it('rejects duplicate event slugs', function () {
    insertEvent('seminar-nasional');

    expect(fn () => insertEvent('seminar-nasional'))->toThrow(QueryException::class);
});

it('keeps deleted events out of normal queries but in the table', function () {
    $eventId = insertEvent('seminar-nasional');

    DB::table('events')->where('id', $eventId)->update(['deleted_at' => now()]);

    expect(DB::table('events')->whereNull('deleted_at')->count())->toBe(0)
        ->and(DB::table('events')->count())->toBe(1);
});

it('uses composite primary keys for the event pivots', function () {
    $facultyPk = collect(Schema::getIndexes('event_faculties'))->firstWhere('name', 'primary');
    $programPk = collect(Schema::getIndexes('event_study_programs'))->firstWhere('name', 'primary');

    expect($facultyPk['columns'])->toBe(['event_id', 'faculty_id'])
        ->and($programPk['columns'])->toBe(['event_id', 'study_program_id'])
        ->and(array_keys(columnsOf('event_faculties')))->toBe(['event_id', 'faculty_id'])
        ->and(array_keys(columnsOf('event_study_programs')))->toBe(['event_id', 'study_program_id']);
});

it('cascades the eligibility pivots when the event is deleted', function () {
    $facultyId = DB::table('faculties')->insertGetId(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);
    $programId = DB::table('study_programs')->insertGetId([
        'faculty_id' => $facultyId,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);
    $eventId = insertEvent('seminar-nasional');

    DB::table('event_faculties')->insert(['event_id' => $eventId, 'faculty_id' => $facultyId]);
    DB::table('event_study_programs')->insert(['event_id' => $eventId, 'study_program_id' => $programId]);

    expect(DB::table('event_faculties')->count())->toBe(1)
        ->and(DB::table('event_study_programs')->count())->toBe(1);

    DB::table('events')->where('id', $eventId)->delete();

    expect(DB::table('event_faculties')->count())->toBe(0)
        ->and(DB::table('event_study_programs')->count())->toBe(0);
});

it('rejects a duplicate pivot row', function () {
    $facultyId = DB::table('faculties')->insertGetId(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);
    $eventId = insertEvent('seminar-nasional');

    DB::table('event_faculties')->insert(['event_id' => $eventId, 'faculty_id' => $facultyId]);

    expect(fn () => DB::table('event_faculties')->insert(['event_id' => $eventId, 'faculty_id' => $facultyId]))
        ->toThrow(QueryException::class);
});

it('matches the documented event_form_fields schema', function () {
    $c = columnsOf('event_form_fields');

    expect(array_keys($c))->toBe([
        'id', 'event_id', 'key', 'label', 'type', 'options', 'is_required', 'help_text', 'sort_order',
        'created_at', 'updated_at',
    ])
        ->and($c['key']['type'])->toBe('varchar(60)')
        ->and($c['label']['type'])->toBe('varchar(160)')
        ->and($c['type']['type'])->toBe('varchar(20)')
        ->and($c['options']['type'])->toBe('json')
        ->and($c['options']['nullable'])->toBeTrue()
        ->and((string) $c['is_required']['default'])->toBe('0')
        ->and($c['help_text']['type'])->toBe('varchar(255)')
        ->and((string) $c['sort_order']['default'])->toBe('0');

    $unique = collect(Schema::getIndexes('event_form_fields'))->firstWhere('name', 'event_form_fields_event_id_key_unique');

    expect($unique['unique'])->toBeTrue()
        ->and($unique['columns'])->toBe(['event_id', 'key']);

    $foreign = collect(Schema::getForeignKeys('event_form_fields'))->firstWhere('columns.0', 'event_id');

    expect($foreign['on_delete'])->toBe('cascade');
});

it('keeps form field keys unique per event, not globally', function () {
    $firstEvent = insertEvent('seminar-nasional');
    $secondEvent = insertEvent('workshop-ui');

    DB::table('event_form_fields')->insert([
        'event_id' => $firstEvent,
        'key' => 'ukuran_jersey',
        'label' => 'Ukuran jersey',
        'type' => 'select',
        'sort_order' => 1,
    ]);

    DB::table('event_form_fields')->insert([
        'event_id' => $secondEvent,
        'key' => 'ukuran_jersey',
        'label' => 'Ukuran jersey',
        'type' => 'select',
        'sort_order' => 1,
    ]);

    expect(DB::table('event_form_fields')->count())->toBe(2);

    expect(fn () => DB::table('event_form_fields')->insert([
        'event_id' => $firstEvent,
        'key' => 'ukuran_jersey',
        'label' => 'Duplikat',
        'type' => 'select',
    ]))->toThrow(QueryException::class);
});

it('removes form fields when the event is deleted', function () {
    $eventId = insertEvent('seminar-nasional');

    DB::table('event_form_fields')->insert([
        'event_id' => $eventId,
        'key' => 'asal_sekolah',
        'label' => 'Asal sekolah',
        'type' => 'text',
    ]);

    DB::table('events')->where('id', $eventId)->delete();

    expect(DB::table('event_form_fields')->count())->toBe(0);
});
