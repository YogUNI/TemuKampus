<?php

use App\Enums\Audience;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| BR-04 Eligibility lewat scope Event::eligibleFor()
|--------------------------------------------------------------------------
*/

it('matches public, umb_only and restricted events for a UMB participant', function () {
    $faculty = Faculty::factory()->create();
    $program = StudyProgram::factory()->for($faculty)->create(['code' => '415']);
    $otherProgram = StudyProgram::factory()->create(['code' => '431']);

    $participant = User::factory()->umb()->create([
        'study_program_id' => $program->id,
        'cohort_year' => 2023,
    ]);

    $public = Event::factory()->published()->create(['audience' => Audience::Public]);
    $umbOnly = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);

    $byFaculty = Event::factory()->published()->restrictedTo(faculties: [$faculty])->create();
    $byProgram = Event::factory()->published()->restrictedTo(studyPrograms: [$program])->create();
    $otherProgramOnly = Event::factory()->published()->restrictedTo(studyPrograms: [$otherProgram])->create();
    $outOfCohort = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$program], cohortMin: 2024, cohortMax: 2025)
        ->create();
    $inCohort = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$program], cohortMin: 2022, cohortMax: 2023)
        ->create();

    $eligible = Event::query()->visible()->eligibleFor($participant)->pluck('id');

    expect($eligible)->toContain($public->id)
        ->toContain($umbOnly->id)
        ->toContain($byFaculty->id)
        ->toContain($byProgram->id)
        ->toContain($inCohort->id)
        ->not->toContain($otherProgramOnly->id)
        ->not->toContain($outOfCohort->id);
});

it('treats the faculty list and the study program list as OR', function () {
    $faculty = Faculty::factory()->create();
    $program = StudyProgram::factory()->for($faculty)->create(['code' => '415']);

    // Fakultas lain + prodi milik pengguna: lolos karena salah satu cocok.
    $mixed = Event::factory()->published()
        ->restrictedTo(
            faculties: [Faculty::factory()->create()],
            studyPrograms: [$program],
        )
        ->create();

    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    expect(Event::query()->visible()->eligibleFor($participant)->pluck('id'))->toContain($mixed->id);
});

it('excludes umb_only and restricted events for external accounts', function () {
    $program = StudyProgram::factory()->create();
    $external = User::factory()->external()->create();

    $public = Event::factory()->published()->create(['audience' => Audience::Public]);
    $umbOnly = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);
    $restricted = Event::factory()->published()->restrictedTo(studyPrograms: [$program])->create();

    $eligible = Event::query()->visible()->eligibleFor($external)->pluck('id');

    expect($eligible)->toContain($public->id)
        ->not->toContain($umbOnly->id)
        ->not->toContain($restricted->id);
});

it('treats a participant without a known study program as ineligible for restricted events', function () {
    $program = StudyProgram::factory()->create();

    $participant = User::factory()->umb()->create(['study_program_id' => null]);

    $umbOnly = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);
    $restricted = Event::factory()->published()->restrictedTo(studyPrograms: [$program])->create();

    $eligible = Event::query()->visible()->eligibleFor($participant)->pluck('id');

    expect($eligible)->toContain($umbOnly->id)
        ->not->toContain($restricted->id);
});

it('lets a restricted event without faculty or program lists pass for any UMB participant', function () {
    $program = StudyProgram::factory()->create();
    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    $open = Event::factory()->published()->restrictedTo()->create();

    expect(Event::query()->visible()->eligibleFor($participant)->pluck('id'))->toContain($open->id);
});

it('requires a verified email before a public event counts as eligible', function () {
    // BR-04: audience `public` = akun terverifikasi; `umb_only` cukup akun UMB.
    $unverified = User::factory()->umb()->unverified()->create();

    $public = Event::factory()->published()->create(['audience' => Audience::Public]);
    $umbOnly = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);

    $eligible = Event::query()->visible()->eligibleFor($unverified)->pluck('id');

    expect($eligible)->toContain($umbOnly->id)
        ->not->toContain($public->id);
});

it('never returns draft or hidden events even when eligible', function () {
    $program = StudyProgram::factory()->create();
    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    Event::factory()->draft()->create(['audience' => Audience::UmbOnly]);
    Event::factory()->hidden()->create(['audience' => Audience::UmbOnly]);

    expect(Event::query()->visible()->eligibleFor($participant)->count())->toBe(0);
});
