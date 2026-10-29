<?php

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\FormFieldType;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventFormField;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| User
|--------------------------------------------------------------------------
*/

it('creates a UMB participant with a syntactically valid NIM', function () {
    $user = User::factory()->umb()->create();

    expect($user->nim)->toMatch('/^\d{11}$/')
        ->and(UserFactory::STUDY_PROGRAM_CODES)->toContain(substr($user->nim, 0, 3))
        ->and(2000 + (int) substr($user->nim, 3, 2))->toBe($user->cohort_year)
        ->and($user->account_type)->toBe(AccountType::Umb)
        ->and($user->role)->toBe(Role::User)
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($user->email_verified_at)->not->toBeNull();
});

it('links a UMB participant to the study programme named by the NIM', function () {
    $program = StudyProgram::factory()->create(['code' => '415']);

    $user = User::factory()->umb()->create();

    expect($user->study_program_id)->toBe($program->id)
        ->and(substr($user->nim, 0, 3))->toBe('415');
});

it('builds an unknown-NIM participant without a study programme link', function () {
    StudyProgram::factory()->create(['code' => '415']);

    $user = User::factory()->umb()->withUnknownNim()->create();

    expect($user->study_program_id)->toBeNull()
        ->and($user->nim)->toMatch('/^\d{11}$/')
        ->and(substr($user->nim, 0, 3))->toBeIn(['777', '888', '999']);
});

it('never repeats a NIM inside one run', function () {
    $nims = User::factory()->umb()->count(25)->create()->pluck('nim');

    expect($nims->unique())->toHaveCount(25);
});

it('creates an external participant without a NIM', function () {
    $user = User::factory()->external()->create();

    expect($user->account_type)->toBe(AccountType::External)
        ->and($user->nim)->toBeNull()
        ->and($user->institution_name)->not->toBeNull();
});

it('creates staff accounts with the requested role and status', function () {
    expect(User::factory()->superadmin()->create()->role)->toBe(Role::Superadmin)
        ->and(User::factory()->admin()->create()->role)->toBe(Role::Admin);

    $suspended = User::factory()->suspended()->create();

    expect($suspended->status)->toBe(UserStatus::Suspended)
        ->and($suspended->suspended_at)->not->toBeNull();

    expect(User::factory()->unverified()->create()->email_verified_at)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Referensi & organisasi
|--------------------------------------------------------------------------
*/

it('creates reference data with unique codes', function () {
    $faculty = Faculty::factory()->create();
    $program = StudyProgram::factory()->for($faculty)->create();
    $category = Category::factory()->create();

    expect($faculty->code)->not->toBeEmpty()
        ->and($program->faculty_id)->toBe($faculty->id)
        ->and($program->code)->toMatch('/^\d{3}$/')
        ->and($category->slug)->toBe(str()->slug($category->name));
});

it('creates organizations with type and moderation status', function () {
    $hima = Organization::factory()->ofType(OrganizationType::Hima)->create();
    $suspended = Organization::factory()->suspended()->create();

    expect($hima->type)->toBe(OrganizationType::Hima)
        ->and($hima->status)->toBe(OrganizationStatus::Active)
        ->and($suspended->status)->toBe(OrganizationStatus::Suspended)
        ->and(Organization::active()->pluck('id')->all())->toBe([$hima->id]);
});

it('creates an organisation program studi that follows the faculty', function () {
    $program = StudyProgram::factory()->create();
    $organization = Organization::factory()->forStudyProgram($program)->create();

    expect($organization->study_program_id)->toBe($program->id)
        ->and($organization->faculty_id)->toBe($program->faculty_id);
});

it('creates members with owner and staff roles', function () {
    $member = OrganizationMember::factory()->owner()->create();

    expect($member->role->value)->toBe('owner')
        ->and(OrganizationMember::factory()->staff()->create()->role->value)->toBe('staff');
});

it('creates organiser applications in every status', function () {
    expect(OrganizerApplication::factory()->create()->status)->toBe(ApplicationStatus::Pending)
        ->and(OrganizerApplication::factory()->approved()->create()->status)->toBe(ApplicationStatus::Approved)
        ->and(OrganizerApplication::factory()->rejected()->create()->status)->toBe(ApplicationStatus::Rejected);

    expect(OrganizerApplication::pending()->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Event
|--------------------------------------------------------------------------
*/

it('creates a draft event that is not visible yet', function () {
    $event = Event::factory()->create();

    expect($event->status)->toBe(EventStatus::Draft)
        ->and($event->published_at)->toBeNull()
        ->and(Event::visible()->count())->toBe(0)
        ->and($event->organization)->toBeInstanceOf(Organization::class);
});

it('creates published events that appear in the catalogue', function () {
    $event = Event::factory()->published()->create();

    expect($event->status)->toBe(EventStatus::Published)
        ->and($event->published_at)->not->toBeNull()
        ->and(Event::visible()->pluck('id')->all())->toBe([$event->id])
        ->and($event->isRegistrable())->toBeTrue();
});

it('keeps hidden events published but out of the catalogue', function () {
    $hidden = Event::factory()->hidden()->create();
    $visible = Event::factory()->published()->create();

    expect($hidden->status)->toBe(EventStatus::Published)
        ->and($hidden->hidden_at)->not->toBeNull()
        ->and(Event::visible()->pluck('id')->all())->toBe([$visible->id]);
});

it('creates paid and free events', function () {
    $paid = Event::factory()->paid(50_000)->create();
    $free = Event::factory()->free()->create();
    $manual = Event::factory()->paid(30_000, uniqueCode: false)->create();

    expect($paid->is_paid)->toBeTrue()
        ->and($paid->price)->toBe(50_000)
        ->and($paid->use_unique_code)->toBeTrue()
        ->and($paid->payment_bank_name)->not->toBeNull()
        ->and($free->is_paid)->toBeFalse()
        ->and($free->price)->toBe(0)
        ->and($manual->use_unique_code)->toBeFalse();
});

it('creates online and hybrid events with an encrypted meeting link', function () {
    $online = Event::factory()->online()->create();
    $hybrid = Event::factory()->hybrid()->create();

    expect($online->format)->toBe(EventFormat::Online)
        ->and($online->online_url)->toStartWith('https://zoom.us/j/')
        ->and($hybrid->format)->toBe(EventFormat::Hybrid)
        ->and($hybrid->online_url)->toStartWith('https://zoom.us/j/')
        ->and(DB::table('events')->where('id', $online->id)->value('online_url'))
        ->not->toContain('zoom.us');
});

it('restricts an event to faculties, study programs and cohort range', function () {
    $faculty = Faculty::factory()->create();
    $program = StudyProgram::factory()->for($faculty)->create();

    $event = Event::factory()
        ->restrictedTo(faculties: [$faculty], studyPrograms: [$program], cohortMin: 2022, cohortMax: 2024)
        ->create();

    $event->refresh();

    expect($event->audience)->toBe(Audience::Restricted)
        ->and($event->cohort_min)->toBe(2022)
        ->and($event->cohort_max)->toBe(2024)
        ->and($event->faculties->pluck('id')->all())->toBe([$faculty->id])
        ->and($event->studyPrograms->pluck('id')->all())->toBe([$program->id]);
});

it('fills the quota when creating a full event', function () {
    $event = Event::factory()->full(3)->create();

    expect($event->quota)->toBe(3)
        ->and($event->registrationsCount)->toBe(3)
        ->and(Registration::where('event_id', $event->id)->active()->count())->toBe(3)
        // pendaftaran tetap "terbuka" menurut waktu; kepenuhan kuota diperiksa Action
        ->and($event->isRegistrable())->toBeTrue();
});

it('creates events with every time window state', function () {
    $ended = Event::factory()->ended()->create();
    $ongoing = Event::factory()->ongoing()->create();
    $notOpen = Event::factory()->windowNotOpen()->create();
    $closed = Event::factory()->windowClosed()->create();

    expect($ended->hasEnded())->toBeTrue()
        ->and($ended->isRegistrable())->toBeFalse()
        ->and($ongoing->isRegistrable())->toBeTrue()
        ->and($notOpen->isRegistrable())->toBeFalse()
        ->and($closed->isRegistrable())->toBeFalse()
        ->and(Event::ongoing()->pluck('id')->all())->toBe([$ongoing->id]);
});

it('creates events without a quota', function () {
    expect(Event::factory()->withoutQuota()->create()->quota)->toBeNull();
});

it('creates several events with their own organisations', function () {
    $events = Event::factory()->published()->count(3)->create();

    expect($events)->toHaveCount(3)
        ->and(Organization::count())->toBe(3)
        ->and(Event::visible()->count())->toBe(3);
});

/*
|--------------------------------------------------------------------------
| Form fields, registrations, log
|--------------------------------------------------------------------------
*/

it('creates form fields with options and ordering', function () {
    $event = Event::factory()->create();

    EventFormField::factory()->for($event)->select(['S', 'M', 'L'])->required()->ordered(2)->create();

    $field = $event->formFields()->firstOrFail();

    expect($field->type)->toBe(FormFieldType::Select)
        ->and($field->options)->toBe(['S', 'M', 'L'])
        ->and($field->is_required)->toBeTrue()
        ->and($field->sort_order)->toBe(2);
});

it('creates registrations in every status', function () {
    $cases = [
        'pending' => RegistrationStatus::PendingVerification,
        'confirmed' => RegistrationStatus::Confirmed,
        'needsRevision' => RegistrationStatus::NeedsRevision,
        'rejected' => RegistrationStatus::Rejected,
        'cancelled' => RegistrationStatus::Cancelled,
    ];

    foreach ($cases as $state => $expected) {
        $registration = Registration::factory()->{$state}()->create();

        expect($registration->status)->toBe($expected);
    }
});

it('creates confirmed registrations with a verification timestamp', function () {
    $registration = Registration::factory()->confirmed()->create();

    expect($registration->verified_at)->not->toBeNull()
        ->and($registration->cancelled_at)->toBeNull();

    expect(Registration::factory()->cancelled()->create()->cancelled_at)->not->toBeNull();
});

it('generates unique ticket codes without ambiguous characters', function () {
    $codes = Registration::factory()->count(30)->create()->pluck('ticket_code');

    expect($codes->unique())->toHaveCount(30);

    foreach ($codes as $code) {
        expect($code)->toMatch('/^TK-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/');
    }
});

it('attaches a payment proof with a stable hash', function () {
    $path = 'proofs/2026/11/contoh.jpg';

    $registration = Registration::factory()->withProof($path)->create();

    expect($registration->payment_proof_path)->toBe($path)
        ->and($registration->payment_proof_hash)->toBe(hash('sha256', $path))
        ->and($registration->proof_uploaded_at)->not->toBeNull();

    // tanpa path eksplisit, tiap model mendapat berkas berbeda
    $two = Registration::factory()->withProof()->count(2)->create();

    expect($two->pluck('payment_proof_hash')->unique())->toHaveCount(2);
});

it('marks a registration as present at the door', function () {
    $registration = Registration::factory()->checkedIn()->create();

    expect($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->checked_in_at)->not->toBeNull();
});

it('creates status log entries without updated_at', function () {
    $registration = Registration::factory()->confirmed()->create();

    RegistrationStatusLog::factory()
        ->transition(RegistrationStatus::PendingVerification, RegistrationStatus::Confirmed)
        ->forRegistration($registration)
        ->create();

    $row = DB::table('registration_status_logs')->first();

    expect($row->created_at)->not->toBeNull()
        ->and((array) $row)->not->toHaveKey('updated_at')
        ->and($registration->statusLogs()->count())->toBe(1);
});

it('creates moderation log entries', function () {
    $event = Event::factory()->create();

    $log = ModerationLog::factory()->hideEvent($event->id)->create();

    expect($log->action)->toBe('event.hide')
        ->and($log->target_id)->toBe($event->id)
        ->and($log->actor->role)->toBe(Role::Superadmin)
        ->and($log->timestamps)->toBeFalse();
});
