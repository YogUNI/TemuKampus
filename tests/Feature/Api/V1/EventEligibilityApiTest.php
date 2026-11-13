<?php

use App\Enums\OrganizationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;

/**
 * Kontrak status CTA pendaftaran (11 status PRD §7.4.1) untuk aplikasi.
 *
 * Dievaluasi `RegistrationGate` — service yang sama dengan halaman detail web,
 * jadi label & alasan tombol tidak pernah berbeda antara web dan aplikasi.
 */
function eligibilityEvent(array $attributes = []): Event
{
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    return Event::factory()->published()->create(array_merge([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'quota' => 20,
    ], $attributes));
}

it('tamu mendapat status guest dan label masuk', function () {
    $event = eligibilityEvent();

    $this->getJson('/api/v1/events/'.$event->slug.'/eligibility')
        ->assertOk()
        ->assertJsonPath('data.cta_state', 'guest')
        ->assertJsonPath('data.is_eligible', false)
        ->assertJsonPath('data.cta_label', 'Masuk untuk daftar')
        ->assertJsonPath('data.has_active_ticket', false);
});

it('peserta yang memenuhi syarat mendapat status open', function () {
    $event = eligibilityEvent();
    $user = User::factory()->umb()->create(['email_verified_at' => now()]);

    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/events/'.$event->slug.'/eligibility')
        ->assertOk()
        ->assertJsonPath('data.cta_state', 'open')
        ->assertJsonPath('data.is_eligible', true);
});

it('peserta yang sudah terdaftar mendapat status already_registered + kode tiket', function () {
    $event = eligibilityEvent();
    $user = User::factory()->umb()->create(['email_verified_at' => now()]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/events/'.$event->slug.'/eligibility')
        ->assertOk()
        ->assertJsonPath('data.cta_state', 'already_registered')
        ->assertJsonPath('data.has_active_ticket', true)
        ->assertJsonPath('data.ticket_code', $registration->ticket_code);
});

it('404 untuk acara yang tidak terlihat', function () {
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
    $draft = Event::factory()->draft()->create(['organization_id' => $org->id]);

    $this->getJson('/api/v1/events/'.$draft->slug.'/eligibility')->assertNotFound();
});
