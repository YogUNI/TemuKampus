<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci skema tabel referensi terhadap docs/02-ARCHITECTURE.md §5.2
 * (tag `erd-v1`). Kalau salah satu assertion ini gagal, migration dan
 * dokumen sudah tidak sinkron.
 */
it('creates the three reference tables', function () {
    expect(Schema::hasTable('faculties'))->toBeTrue()
        ->and(Schema::hasTable('study_programs'))->toBeTrue()
        ->and(Schema::hasTable('categories'))->toBeTrue();
});

it('matches the documented faculties schema', function () {
    $columns = collect(Schema::getColumns('faculties'))->mapWithKeys(fn (array $c) => [$c['name'] => $c]);

    expect($columns->keys()->all())->toBe(['id', 'code', 'name', 'created_at', 'updated_at'])
        ->and($columns['code']['type'])->toBe('varchar(20)')
        ->and($columns['code']['nullable'])->toBeFalse()
        ->and($columns['name']['type'])->toBe('varchar(150)');

    $unique = collect(Schema::getIndexes('faculties'))->firstWhere('name', 'faculties_code_unique');

    expect($unique['unique'])->toBeTrue()
        ->and($unique['columns'])->toBe(['code']);
});

it('matches the documented study_programs schema', function () {
    $columns = collect(Schema::getColumns('study_programs'))->mapWithKeys(fn (array $c) => [$c['name'] => $c]);

    expect($columns->keys()->all())->toBe([
        'id', 'faculty_id', 'code', 'name', 'degree_level', 'is_active', 'created_at', 'updated_at',
    ])
        ->and($columns['code']['type'])->toBe('char(3)')
        ->and($columns['name']['type'])->toBe('varchar(150)')
        ->and($columns['degree_level']['type'])->toBe('varchar(10)')
        ->and($columns['degree_level']['nullable'])->toBeTrue()
        ->and($columns['is_active']['type'])->toBe('tinyint(1)')
        ->and((string) $columns['is_active']['default'])->toBe('1');

    $unique = collect(Schema::getIndexes('study_programs'))->firstWhere('name', 'study_programs_code_unique');

    expect($unique['unique'])->toBeTrue()
        ->and($unique['columns'])->toBe(['code']);
});

it('restricts deleting a faculty that still owns study programs', function () {
    $foreignKeys = collect(Schema::getForeignKeys('study_programs'))->keyBy('columns.0');

    expect($foreignKeys->has('faculty_id'))->toBeTrue()
        ->and($foreignKeys['faculty_id']['foreign_table'])->toBe('faculties')
        ->and($foreignKeys['faculty_id']['foreign_columns'])->toBe(['id'])
        ->and($foreignKeys['faculty_id']['on_delete'])->toBe('restrict');

    $facultyId = DB::table('faculties')->insertGetId([
        'code' => 'FASILKOM',
        'name' => 'Fakultas Ilmu Komputer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('study_programs')->insert([
        'faculty_id' => $facultyId,
        'code' => '415',
        'name' => 'Teknik Informatika',
        'degree_level' => 'S1',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('faculties')->where('id', $facultyId)->delete())
        ->toThrow(QueryException::class);
});

it('matches the documented categories schema', function () {
    $columns = collect(Schema::getColumns('categories'))->mapWithKeys(fn (array $c) => [$c['name'] => $c]);

    expect($columns->keys()->all())->toBe(['id', 'name', 'slug', 'sort_order', 'created_at', 'updated_at'])
        ->and($columns['name']['type'])->toBe('varchar(60)')
        ->and($columns['slug']['type'])->toBe('varchar(80)')
        ->and($columns['sort_order']['type'])->toBe('smallint')
        ->and((string) $columns['sort_order']['default'])->toBe('0');

    $unique = collect(Schema::getIndexes('categories'))->firstWhere('name', 'categories_slug_unique');

    expect($unique['unique'])->toBeTrue()
        ->and($unique['columns'])->toBe(['slug']);
});

it('rejects duplicate codes and slugs', function () {
    DB::table('faculties')->insert(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);
    DB::table('categories')->insert(['name' => 'Seminar', 'slug' => 'seminar', 'sort_order' => 1]);

    expect(fn () => DB::table('faculties')->insert(['code' => 'FASILKOM', 'name' => 'Duplikat']))
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('categories')->insert(['name' => 'Seminar lagi', 'slug' => 'seminar']))
        ->toThrow(QueryException::class);
});
