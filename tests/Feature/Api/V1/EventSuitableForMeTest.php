<?php

use App\Enums\OrganizationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\StudyProgram;
use App\Models\User;

/**
 * Filter "cocok untuk saya" pada katalog API.
 *
 * Memakai scope Event::eligibleFor() — aturan yang sama dengan beranda dan
 * katalog web, jadi acara terbatas tidak pernah bocor ke aplikasi.
 */
function suitableEvent(array $studyPrograms): Event
{
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    return Event::factory()->published()->restrictedTo(studyPrograms: $studyPrograms)->create([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(3),
    ]);
}

function suitableUser(StudyProgram $program): User
{
    return User::factory()->umb()->create([
        'email_verified_at' => now(),
        'study_program_id' => $program->id,
    ]);
}

it('menyembunyikan acara terbatas milik prodi lain saat suitable_for_me=1', function () {
    $myProgram = StudyProgram::factory()->create();
    $otherProgram = StudyProgram::factory()->create();

    suitableEvent([$otherProgram]);
    $mine = suitableEvent([$myProgram]);

    $user = suitableUser($myProgram);
    $token = $user->createToken('test')->plainTextToken;

    // Tanpa filter, acara prodi lain tetap terlihat (katalog publik).
    $all = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/events?per_page=20')
        ->assertOk();

    expect($all->json('data'))->toHaveCount(2);

    // Dengan filter, hanya acara yang memang untuk prodinya.
    $filtered = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/events?suitable_for_me=1&per_page=20')
        ->assertOk();

    expect($filtered->json('data'))->toHaveCount(1);
    expect($filtered->json('data.0.id'))->toBe($mine->id);
});

it('menerima nama parameter web (cocok=1) dengan hasil yang sama', function () {
    $myProgram = StudyProgram::factory()->create();
    $otherProgram = StudyProgram::factory()->create();

    suitableEvent([$otherProgram]);
    $mine = suitableEvent([$myProgram]);

    $token = suitableUser($myProgram)->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/events?cocok=1&per_page=20')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);
});

it('tidak menyaring apa pun untuk tamu tanpa token', function () {
    $program = StudyProgram::factory()->create();
    suitableEvent([$program]);
    suitableEvent([StudyProgram::factory()->create()]);

    $this->getJson('/api/v1/events?suitable_for_me=1&per_page=20')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
