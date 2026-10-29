<?php

use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Support\Nim;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Sub-step 4.3a — Unit test Parser NIM (App\Support\Nim)
| Acuan: ARCHITECTURE §7.1, BR-01, BR-02, BR-03, E-01..E-03
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.3a Nim parser', function () {
    afterEach(function () {
        Carbon::setTestNow();
    });

    it('parses a valid 11-digit NIM correctly', function () {
        $nim = Nim::tryParse('41524010001');

        expect($nim)->not->toBeNull()
            ->and($nim?->value)->toBe('41524010001')
            ->and($nim?->programCode)->toBe('415')
            ->and($nim?->cohortYear)->toBe(2024)
            ->and($nim?->sequenceNumber())->toBe('010001')
            ->and((string) $nim)->toBe('41524010001');
    });

    it('parses cohort year 2000 up to current year', function (string $input, int $expectedYear) {
        $nim = Nim::tryParse($input);

        expect($nim)->not->toBeNull()
            ->and($nim?->cohortYear)->toBe($expectedYear);
    })->with([
        ['41500010001', 2000],
        ['41810010001', 2010],
        ['41520010001', 2020],
        ['41124010001', 2024],
        ['41825010001', 2025],
    ]);

    it('sanitizes spaces and hyphens before parsing (E-02)', function (string $input) {
        $nim = Nim::tryParse($input);

        expect($nim)->not->toBeNull()
            ->and($nim?->value)->toBe('41524010001')
            ->and($nim?->programCode)->toBe('415')
            ->and($nim?->cohortYear)->toBe(2024);
    })->with([
        'trailing and leading spaces' => '  41524010001  ',
        'space in between' => '41524 010001',
        'multiple spaces' => '415 24 010001',
        'hyphens' => '415-24-010001',
        'mixed space and hyphen' => ' 415-24 010001 ',
    ]);

    it('rejects input with spaces or hyphens when sanitize option is disabled', function () {
        expect(Nim::tryParse('415-24-010001', sanitize: false))->toBeNull()
            ->and(Nim::tryParse('41524 010001', sanitize: false))->toBeNull();
    });

    it('rejects NIMs with future cohort years beyond the current calendar year (BR-03, E-03)', function () {
        Carbon::setTestNow('2026-10-29 12:00:00');

        // Cohort 2026 is allowed in 2026.
        expect(Nim::tryParse('41526010001'))->not->toBeNull();

        // Cohort 2027 is in the future.
        expect(Nim::tryParse('41527010001'))->toBeNull();

        // Cohort 2099 is in the future.
        expect(Nim::tryParse('41599010001'))->toBeNull();
    });

    it('rejects strings that are not exactly 11 numeric digits (BR-01)', function (?string $invalid) {
        expect(Nim::tryParse($invalid))->toBeNull()
            ->and(Nim::isValid($invalid))->toBeFalse();
    })->with([
        'null' => null,
        'empty string' => '',
        'too short (10 digits)' => '4152401000',
        'too long (12 digits)' => '415240100001',
        'contains letters' => '41524ABC001',
        'contains special symbols' => '4152401000#',
        'scientific notation' => '1.234567890',
        'only letters' => 'ABCDEFGHIJK',
    ]);

    it('supports throwing parse method', function () {
        $nim = Nim::parse('41524010001');
        expect($nim->value)->toBe('41524010001');

        expect(fn () => Nim::parse('invalid-nim'))
            ->toThrow(InvalidArgumentException::class, 'NIM tidak valid: invalid-nim');
    });

    it('resolves associated study program from database when program code is registered (BR-02)', function () {
        $faculty = Faculty::factory()->create();
        $program = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'code' => '415',
            'name' => 'Teknik Informatika',
        ]);

        $nim = Nim::parse('41524010001');

        expect($nim->isKnownProgram())->toBeTrue()
            ->and($nim->studyProgram())->not->toBeNull()
            ->and($nim->studyProgram()?->id)->toBe($program->id)
            ->and($nim->studyProgram()?->name)->toBe('Teknik Informatika');
    });

    it('handles unknown study program prefixes gracefully with null study program (E-01)', function () {
        // 999 is not registered in study_programs.
        $nim = Nim::parse('99924010001');

        expect($nim)->not->toBeNull()
            ->and($nim->programCode)->toBe('999')
            ->and($nim->cohortYear)->toBe(2024)
            ->and($nim->isKnownProgram())->toBeFalse()
            ->and($nim->studyProgram())->toBeNull();
    });
});
