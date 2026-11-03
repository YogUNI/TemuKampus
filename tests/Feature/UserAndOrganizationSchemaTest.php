<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci skema 2.2b terhadap docs/02-ARCHITECTURE.md §5.2 (tag `erd-v1`).
 * Helper `columnsOf()`, `insertUser()`, `insertOrganization()` ada di tests/Pest.php.
 */
it('adds every documented column to users', function () {
    $columns = columnsOf('users');

    expect(array_keys($columns))->toBe([
        'id', 'name', 'email', 'email_verified_at', 'verification_code_hash',
        'verification_code_expires_at', 'verification_attempts', 'password', 'role', 'account_type', 'nim',
        'study_program_id', 'cohort_year', 'phone', 'avatar_path', 'institution_name', 'terms_accepted_at',
        'status', 'suspended_at', 'suspended_reason', 'remember_token', 'created_at', 'updated_at',
    ]);

    // Panjang kolom bawaan skeleton disamakan dengan kamus data.
    expect($columns['name']['type'])->toBe('varchar(120)')
        ->and($columns['email']['type'])->toBe('varchar(191)')
        ->and($columns['verification_code_hash']['type'])->toBe('varchar(64)')
        ->and($columns['verification_code_hash']['nullable'])->toBeTrue()
        ->and($columns['verification_code_expires_at']['nullable'])->toBeTrue()
        ->and($columns['verification_attempts']['type'])->toBe('smallint unsigned')
        ->and((string) $columns['verification_attempts']['default'])->toBe('0')
        ->and($columns['avatar_path']['type'])->toBe('varchar(255)')
        ->and($columns['avatar_path']['nullable'])->toBeTrue()
        ->and($columns['role']['type'])->toBe('varchar(20)')
        ->and((string) $columns['role']['default'])->toBe('user')
        ->and($columns['account_type']['type'])->toBe('varchar(20)')
        ->and((string) $columns['account_type']['default'])->toBe('umb')
        ->and($columns['nim']['type'])->toBe('char(11)')
        ->and($columns['nim']['nullable'])->toBeTrue()
        ->and($columns['cohort_year']['type'])->toBe('smallint unsigned')
        ->and($columns['cohort_year']['nullable'])->toBeTrue()
        ->and($columns['phone']['type'])->toBe('varchar(20)')
        ->and($columns['institution_name']['type'])->toBe('varchar(150)')
        ->and($columns['terms_accepted_at']['type'])->toBe('timestamp')
        ->and($columns['status']['type'])->toBe('varchar(20)')
        ->and((string) $columns['status']['default'])->toBe('active')
        ->and($columns['suspended_reason']['type'])->toBe('text');
});

it('indexes and constrains the new users columns', function () {
    $indexes = collect(Schema::getIndexes('users'))->keyBy('name');

    expect($indexes['users_nim_unique']['unique'])->toBeTrue()
        ->and($indexes['users_nim_unique']['columns'])->toBe(['nim'])
        ->and($indexes['users_role_index']['columns'])->toBe(['role'])
        ->and($indexes['users_status_index']['columns'])->toBe(['status']);

    $foreign = collect(Schema::getForeignKeys('users'))->firstWhere('columns.0', 'study_program_id');

    expect($foreign['foreign_table'])->toBe('study_programs')
        ->and($foreign['on_delete'])->toBe('set null');
});

it('allows many users without a NIM but never duplicates one', function () {
    insertUser('a@example.test');
    insertUser('b@example.test');

    expect(DB::table('users')->whereNull('nim')->count())->toBe(2);

    insertUser('c@example.test', '41524010001');

    expect(fn () => insertUser('d@example.test', '41524010001'))
        ->toThrow(QueryException::class);
});

it('nulls the user study program when the program is deleted', function () {
    $facultyId = DB::table('faculties')->insertGetId(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);
    $programId = DB::table('study_programs')->insertGetId([
        'faculty_id' => $facultyId,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $userId = DB::table('users')->insertGetId([
        'name' => 'Raka',
        'email' => 'raka@example.test',
        'password' => bcrypt('rahasia'),
        'nim' => '41524010001',
        'study_program_id' => $programId,
    ]);

    DB::table('study_programs')->where('id', $programId)->delete();

    expect(DB::table('users')->where('id', $userId)->value('study_program_id'))->toBeNull();
});

it('matches the documented organizations schema', function () {
    $columns = columnsOf('organizations');

    expect(array_keys($columns))->toBe([
        'id', 'name', 'slug', 'type', 'faculty_id', 'study_program_id', 'logo_path',
        'description', 'instagram', 'contact_email', 'status', 'created_at', 'updated_at',
    ])
        ->and($columns['name']['type'])->toBe('varchar(150)')
        ->and($columns['slug']['type'])->toBe('varchar(191)')
        ->and($columns['type']['type'])->toBe('varchar(30)')
        ->and($columns['logo_path']['type'])->toBe('varchar(255)')
        ->and($columns['instagram']['type'])->toBe('varchar(60)')
        ->and($columns['contact_email']['type'])->toBe('varchar(150)')
        ->and($columns['status']['type'])->toBe('varchar(20)')
        ->and((string) $columns['status']['default'])->toBe('active');

    $indexes = collect(Schema::getIndexes('organizations'))->keyBy('name');
    expect($indexes['organizations_slug_unique']['unique'])->toBeTrue();

    $foreign = collect(Schema::getForeignKeys('organizations'))->keyBy('columns.0');
    expect($foreign['faculty_id']['on_delete'])->toBe('set null')
        ->and($foreign['study_program_id']['on_delete'])->toBe('set null');
});

it('nulls organization scope columns when the faculty or program is deleted', function () {
    $facultyId = DB::table('faculties')->insertGetId(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);
    $programId = DB::table('study_programs')->insertGetId([
        'faculty_id' => $facultyId,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $orgId = insertOrganization('hima-ti', ['faculty_id' => $facultyId, 'study_program_id' => $programId]);

    // Prodi dihapus lebih dulu: FK study_programs.faculty_id memakai RESTRICT,
    // jadi fakultas tidak bisa dihapus selama prodi masih ada.
    DB::table('study_programs')->where('id', $programId)->delete();

    expect(DB::table('organizations')->where('id', $orgId)->value('study_program_id'))->toBeNull();

    DB::table('faculties')->where('id', $facultyId)->delete();

    $org = DB::table('organizations')->where('id', $orgId)->first();

    expect($org->faculty_id)->toBeNull()
        ->and($org->study_program_id)->toBeNull();
});

it('enforces one membership row per user and organization', function () {
    $userId = insertUser('anggota@example.test');
    $orgId = insertOrganization('bem-fasilkom');

    DB::table('organization_members')->insert([
        'organization_id' => $orgId,
        'user_id' => $userId,
        'role' => 'owner',
    ]);

    expect(fn () => DB::table('organization_members')->insert([
        'organization_id' => $orgId,
        'user_id' => $userId,
        'role' => 'staff',
    ]))->toThrow(QueryException::class);
});

it('cascades memberships when the user or organization is removed', function () {
    $userId = insertUser('hapus@example.test');
    $orgId = insertOrganization('ukm-oase');

    DB::table('organization_members')->insert([
        'organization_id' => $orgId,
        'user_id' => $userId,
        'role' => 'staff',
    ]);

    DB::table('users')->where('id', $userId)->delete();
    expect(DB::table('organization_members')->count())->toBe(0);

    $secondUser = insertUser('hapus2@example.test');
    DB::table('organization_members')->insert([
        'organization_id' => $orgId,
        'user_id' => $secondUser,
        'role' => 'staff',
    ]);

    DB::table('organizations')->where('id', $orgId)->delete();
    expect(DB::table('organization_members')->count())->toBe(0);
});

it('matches the documented organizer_applications schema', function () {
    $columns = columnsOf('organizer_applications');

    expect(array_keys($columns))->toBe([
        'id', 'user_id', 'organization_id', 'proposed_org_name', 'proposed_org_type', 'reason',
        'status', 'reviewed_by', 'reviewed_at', 'review_note', 'created_at', 'updated_at',
    ])
        ->and($columns['proposed_org_name']['type'])->toBe('varchar(150)')
        ->and($columns['proposed_org_type']['type'])->toBe('varchar(30)')
        ->and($columns['proposed_org_type']['nullable'])->toBeTrue()
        ->and($columns['reason']['nullable'])->toBeFalse()
        ->and((string) $columns['status']['default'])->toBe('pending')
        ->and($columns['reviewed_at']['type'])->toBe('timestamp');

    $indexes = collect(Schema::getIndexes('organizer_applications'))->keyBy('name');
    expect($indexes)->toHaveKey('organizer_applications_user_id_status_index')
        ->and($indexes['organizer_applications_user_id_status_index']['columns'])->toBe(['user_id', 'status']);

    $foreign = collect(Schema::getForeignKeys('organizer_applications'))->keyBy('columns.0');
    expect($foreign['user_id']['on_delete'])->toBe('cascade')
        ->and($foreign['organization_id']['on_delete'])->toBe('set null')
        ->and($foreign['reviewed_by']['foreign_table'])->toBe('users')
        ->and($foreign['reviewed_by']['on_delete'])->toBe('set null');
});

it('keeps applications but clears the organization link when the organization is deleted', function () {
    $userId = insertUser('pengaju@example.test');
    $orgId = insertOrganization('dpm-fakultas');

    $applicationId = DB::table('organizer_applications')->insertGetId([
        'user_id' => $userId,
        'organization_id' => $orgId,
        'reason' => 'Ingin mengelola event fakultas.',
    ]);

    DB::table('organizations')->where('id', $orgId)->delete();

    $application = DB::table('organizer_applications')->where('id', $applicationId)->first();

    expect($application)->not->toBeNull()
        ->and($application->organization_id)->toBeNull()
        ->and($application->status)->toBe('pending');
});

it('removes applications when the applicant is deleted', function () {
    $userId = insertUser('dihapus@example.test');

    DB::table('organizer_applications')->insert([
        'user_id' => $userId,
        'proposed_org_name' => 'Komunitas Baru',
        'proposed_org_type' => 'lainnya',
        'reason' => 'Ingin membuat organisasi baru.',
    ]);

    DB::table('users')->where('id', $userId)->delete();

    expect(DB::table('organizer_applications')->count())->toBe(0);
});
