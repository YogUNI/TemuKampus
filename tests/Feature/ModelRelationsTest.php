<?php

use App\Enums\Audience;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventFormField;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\DB;

it('links an event to its organization, creator and category', function () {
    $organization = makeOrganization();
    $creator = makeUser();
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);

    $event = makeEvent([
        'organization_id' => $organization->id,
        'created_by' => $creator->id,
        'category_id' => $category->id,
    ]);

    $loaded = Event::with(['organization', 'creator', 'category'])->findOrFail($event->id);

    expect($loaded->organization->is($organization))->toBeTrue()
        ->and($loaded->creator->is($creator))->toBeTrue()
        ->and($loaded->category->is($category))->toBeTrue()
        ->and($organization->events()->count())->toBe(1);
});

it('links members to organizations with their role', function () {
    $organization = makeOrganization();
    $user = makeUser();

    OrganizationMember::create([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $loaded = User::with('organizations')->findOrFail($user->id);

    expect($loaded->organizations)->toHaveCount(1)
        ->and($loaded->organizations->first()->is($organization))->toBeTrue()
        ->and($loaded->organizations->first()->pivot->role)->toBe(OrganizationRole::Owner->value);
});

it('attaches faculties and study programs to an event', function () {
    $faculty = Faculty::create(['code' => 'FIK', 'name' => 'Fakultas Ilmu Komputer']);
    $prodi = StudyProgram::create([
        'faculty_id' => $faculty->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $event = makeEvent(['audience' => Audience::Restricted]);
    $event->faculties()->attach($faculty->id);
    $event->studyPrograms()->attach($prodi->id);

    $loaded = Event::with(['faculties', 'studyPrograms'])->findOrFail($event->id);

    expect($loaded->faculties->pluck('code')->all())->toBe(['FIK'])
        ->and($loaded->studyPrograms->pluck('code')->all())->toBe(['415'])
        ->and($prodi->faculty->is($faculty))->toBeTrue();
});

it('derives the user faculty from the study program', function () {
    $faculty = Faculty::create(['code' => 'FIK', 'name' => 'Fakultas Ilmu Komputer']);
    $prodi = StudyProgram::create([
        'faculty_id' => $faculty->id,
        'code' => '418',
        'name' => 'Sistem Informasi',
    ]);

    $user = makeUser(['study_program_id' => $prodi->id]);

    $loaded = User::with('studyProgram.faculty')->findOrFail($user->id);

    expect($loaded->faculty()->is($faculty))->toBeTrue();
});

it('orders form fields by sort order', function () {
    $event = makeEvent();

    foreach ([['nama_instansi', 2], ['ukuran_kaos', 1]] as [$key, $order]) {
        EventFormField::create([
            'event_id' => $event->id,
            'key' => $key,
            'label' => str($key)->replace('_', ' ')->title()->toString(),
            'type' => 'text',
            'sort_order' => $order,
        ]);
    }

    $loaded = Event::with('formFields')->findOrFail($event->id);

    expect($loaded->formFields->pluck('key')->all())->toBe(['ukuran_kaos', 'nama_instansi']);
});

it('links registrations to the event, participant and status logs', function () {
    $event = makeEvent();
    $participant = makeUser();
    $verifier = makeUser();

    $registration = makeRegistration($event, $participant, RegistrationStatus::Confirmed, [], [
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);

    RegistrationStatusLog::create([
        'registration_id' => $registration->id,
        'from_status' => RegistrationStatus::PendingVerification->value,
        'to_status' => RegistrationStatus::Confirmed->value,
        'actor_id' => $verifier->id,
    ]);

    $loaded = Registration::with(['event', 'user', 'verifier', 'statusLogs.actor'])
        ->findOrFail($registration->id);

    expect($loaded->event->is($event))->toBeTrue()
        ->and($loaded->user->is($participant))->toBeTrue()
        ->and($loaded->verifier->is($verifier))->toBeTrue()
        ->and($loaded->statusLogs)->toHaveCount(1)
        ->and($loaded->statusLogs->first()->actor->is($verifier))->toBeTrue()
        ->and($event->registrations()->count())->toBe(1)
        ->and($participant->registrations()->count())->toBe(1);
});

it('links organiser applications to the applicant and reviewer', function () {
    $applicant = makeUser();
    $superadmin = makeUser();

    $application = OrganizerApplication::create([
        'user_id' => $applicant->id,
        'proposed_org_name' => 'UKM Fotografi',
        'proposed_org_type' => 'ukm',
        'reason' => 'Ingin mengadakan pameran foto kampus.',
    ]);

    $application->reviewed_by = $superadmin->id;
    $application->reviewed_at = now();
    $application->save();

    $loaded = OrganizerApplication::with(['user', 'reviewer'])->findOrFail($application->id);

    expect($loaded->user->is($applicant))->toBeTrue()
        ->and($loaded->reviewer->is($superadmin))->toBeTrue()
        ->and($applicant->organizerApplications()->count())->toBe(1)
        ->and($superadmin->reviewedApplications()->count())->toBe(1);
});

it('links moderation logs to the acting user', function () {
    $actor = makeUser();

    ModerationLog::create([
        'actor_id' => $actor->id,
        'action' => 'user.suspend',
        'target_type' => 'user',
        'target_id' => makeUser()->id,
    ]);

    $loaded = ModerationLog::with('actor')->firstOrFail();

    expect($loaded->actor->is($actor))->toBeTrue()
        ->and($actor->moderationLogs()->count())->toBe(1);
});

it('blocks lazy loading outside production', function () {
    // Laravel hanya menandai model dari hasil query berisi >1 baris,
    // karena lazy load pada satu model bukan N+1.
    makeEvent();
    makeEvent();

    $events = Event::all();

    expect(fn () => $events->first()->organization)->toThrow(LazyLoadingViolationException::class);
});

it('eager loads a catalogue without extra queries', function () {
    $organization = makeOrganization();
    makeEvent(['organization_id' => $organization->id], EventStatus::Published);
    makeEvent(['organization_id' => $organization->id], EventStatus::Published);

    $selects = [];
    DB::listen(function ($query) use (&$selects) {
        if (str_starts_with(strtolower($query->sql), 'select')) {
            $selects[] = $query->sql;
        }
    });

    $events = Event::with('organization')->visible()->get();
    $names = $events->map(fn (Event $event) => $event->organization->name)->all();

    // 1 select events + 1 select organizations; lazy loading akan menghasilkan 3.
    expect($names)->toHaveCount(2)
        ->and($selects)->toHaveCount(2);
});
