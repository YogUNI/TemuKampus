<?php

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\FormFieldType;
use App\Enums\OrganizationType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\EventFormField;
use App\Models\ModerationLog;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('casts user columns to enums and hashes the password', function () {
    $user = makeUser();

    expect($user->role)->toBe(Role::User)
        ->and($user->account_type)->toBe(AccountType::Umb)
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($user->password)->not->toBe('rahasia')
        ->and(Hash::check('rahasia', $user->password))->toBeTrue();
});

it('never serialises the password or remember token', function () {
    $array = makeUser()->toArray();

    expect($array)->not->toHaveKey('password')
        ->and($array)->not->toHaveKey('remember_token');
});

it('refuses to mass assign role, status and nim', function (string $column, mixed $value) {
    expect(fn () => User::create([
        'name' => 'Penyusup',
        'email' => 'penyusup@example.test',
        'password' => 'rahasia',
        $column => $value,
    ]))->toThrow(MassAssignmentException::class);
})->with([
    ['role', Role::Superadmin],
    ['status', UserStatus::Suspended],
    ['nim', '41522010001'],
]);

it('casts event columns', function () {
    $event = makeEvent([
        'format' => EventFormat::Online,
        'audience' => Audience::Public,
        'is_paid' => true,
        'price' => 25_000,
        'quota' => 100,
        'skp_points' => 2,
        'start_at' => '2026-11-10 09:00:00',
        'cohort_min' => 2022,
        'cohort_max' => 2026,
    ], EventStatus::Published);

    $event->refresh();

    expect($event->format)->toBe(EventFormat::Online)
        ->and($event->audience)->toBe(Audience::Public)
        ->and($event->status)->toBe(EventStatus::Published)
        ->and($event->is_paid)->toBeTrue()
        ->and($event->price)->toBe(25_000)
        ->and($event->quota)->toBe(100)
        ->and($event->skp_points)->toBe(2)
        ->and($event->cohort_min)->toBe(2022)
        ->and($event->cohort_max)->toBe(2026)
        ->and($event->start_at->format('Y-m-d H:i'))->toBe('2026-11-10 09:00');
});

it('encrypts the whatsapp link and online meeting url at rest', function () {
    $wa = 'https://chat.whatsapp.com/ABC123rahasia';
    $zoom = 'https://zoom.us/j/99887766';

    $event = makeEvent(['wa_group_link' => $wa, 'online_url' => $zoom]);

    $raw = DB::table('events')->where('id', $event->id)->first();

    expect($event->wa_group_link)->toBe($wa)
        ->and($event->online_url)->toBe($zoom)
        ->and($raw->wa_group_link)->not->toBe($wa)
        ->and($raw->wa_group_link)->not->toContain('chat.whatsapp.com')
        ->and($raw->online_url)->not->toContain('zoom.us');

    // tetap terbaca setelah diambil ulang dari database
    $fresh = Event::findOrFail($event->id);

    expect($fresh->wa_group_link)->toBe($wa)
        ->and($fresh->online_url)->toBe($zoom);
});

it('casts registration columns and keeps answers as an array', function () {
    $event = makeEvent();
    $user = makeUser();

    $registration = makeRegistration($event, $user, RegistrationStatus::NeedsRevision, [
        'amount_due' => 50_000,
        'unique_code' => 137,
        'answers' => ['ukuran_kaos' => 'L', 'alergi' => null],
        'payment_proof_path' => 'proofs/2026/11/acak.jpg',
        'payment_proof_hash' => str_repeat('a', 64),
    ]);

    $registration->refresh();

    expect($registration->status)->toBe(RegistrationStatus::NeedsRevision)
        ->and($registration->amount_due)->toBe(50_000)
        ->and($registration->unique_code)->toBe(137)
        ->and($registration->answers)->toEqual(['ukuran_kaos' => 'L', 'alergi' => null])
        ->and($registration->consent_at)->not->toBeNull();
});

it('casts form field options to an array', function () {
    $field = EventFormField::create([
        'event_id' => makeEvent()->id,
        'key' => 'ukuran_kaos',
        'label' => 'Ukuran kaos',
        'type' => FormFieldType::Select,
        'options' => ['S', 'M', 'L', 'XL'],
        'is_required' => true,
        'sort_order' => 2,
    ]);

    $field->refresh();

    expect($field->type)->toBe(FormFieldType::Select)
        ->and($field->options)->toBe(['S', 'M', 'L', 'XL'])
        ->and($field->is_required)->toBeTrue()
        ->and($field->sort_order)->toBe(2);
});

it('writes append-only logs without updated_at', function () {
    $registration = makeRegistration(makeEvent(), makeUser());
    $actor = makeUser();

    $log = RegistrationStatusLog::create([
        'registration_id' => $registration->id,
        'from_status' => RegistrationStatus::PendingVerification->value,
        'to_status' => RegistrationStatus::Confirmed->value,
        'actor_id' => $actor->id,
        'note' => 'Bukti transfer valid.',
    ]);

    expect($log->exists)->toBeTrue()
        ->and($log->timestamps)->toBeFalse();

    $row = DB::table('registration_status_logs')->where('id', $log->id)->first();

    expect($row->created_at)->not->toBeNull()
        ->and((array) $row)->not->toHaveKey('updated_at');
});

it('stores moderation log metadata as an array', function () {
    $actor = makeUser();

    $log = ModerationLog::create([
        'actor_id' => $actor->id,
        'action' => 'event.hide',
        'target_type' => 'event',
        'target_id' => 42,
        'reason' => 'Judul menyesatkan.',
        'meta' => ['previous_status' => 'published', 'report_count' => 3],
    ]);

    $log->refresh();

    expect($log->meta)->toEqual(['previous_status' => 'published', 'report_count' => 3])
        ->and($log->target_id)->toBe(42)
        ->and($log->timestamps)->toBeFalse();
});

it('casts organiser application columns', function () {
    $applicant = makeUser();

    $application = OrganizerApplication::create([
        'user_id' => $applicant->id,
        'proposed_org_name' => 'UKM Fotografi',
        'proposed_org_type' => OrganizationType::Ukm,
        'reason' => 'Ingin mengadakan pameran foto kampus.',
    ]);

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Pending)
        ->and($application->proposed_org_type)->toBe(OrganizationType::Ukm);
});

it('starts new registrations as pending verification', function () {
    expect((new Registration)->status)->toBe(RegistrationStatus::PendingVerification);
});

it('describes form field types for the organisers form builder', function () {
    expect(FormFieldType::Select->label())->toBe('Pilihan')
        ->and(FormFieldType::Select->needsOptions())->toBeTrue()
        ->and(FormFieldType::Checkbox->needsOptions())->toBeTrue()
        ->and(FormFieldType::Text->needsOptions())->toBeFalse()
        ->and(FormFieldType::Number->label())->toBe('Angka');
});

it('casts registration status through the enum helper', function () {
    $registration = makeRegistration(makeEvent(), makeUser(), RegistrationStatus::PendingVerification);

    expect($registration->status->isActive())->toBeTrue()
        ->and($registration->status->label())->toBe('Menunggu verifikasi')
        ->and(Registration::activeStatusValues())
        ->toBe(['pending_verification', 'needs_revision', 'confirmed']);
});
