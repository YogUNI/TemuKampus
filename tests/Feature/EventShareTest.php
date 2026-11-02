<?php

use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Services\EventPublishValidator;

/*
|--------------------------------------------------------------------------
| F-18 Berbagi, Open Graph, & Kalender ICS (Step 7.6)
|--------------------------------------------------------------------------
*/

it('downloads calendar ics file with valid headers and RFC 5545 content', function () {
    $event = Event::factory()->published()->create([
        'title' => 'Webinar Karir Teknologi',
        'summary' => 'Persiapan karir di industri IT.',
        'start_at' => now()->addDays(5)->setTime(14, 0),
        'end_at' => now()->addDays(5)->setTime(16, 0),
    ]);

    $this->withoutVite();

    $response = $this->get('/e/'.$event->slug.'/kalender.ics');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="'.$event->slug.'.ics"');

    $content = $response->getContent();

    expect($content)->toContain('BEGIN:VCALENDAR')
        ->and($content)->toContain('VERSION:2.0')
        ->and($content)->toContain('BEGIN:VEVENT')
        ->and($content)->toContain('UID:event-'.$event->id.'@temukampus')
        ->and($content)->toContain('SUMMARY:Webinar Karir Teknologi')
        ->and($content)->toContain('END:VEVENT')
        ->and($content)->toContain('END:VCALENDAR');

    // Unfolded content harus memuat URL canonical secara utuh
    $unfolded = preg_replace("/\r\n /", '', $content);
    expect($unfolded)->toContain('Daftar di: '.route('events.show', $event->slug));
});

it('hides draft event calendar from public and standard student, but allows organizer and superadmin', function () {
    $org = Organization::factory()->create();
    $organizer = User::factory()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $organizer->id,
    ]);
    $superadmin = User::factory()->superadmin()->create();
    $regularUser = User::factory()->umb()->create();

    $draftEvent = Event::factory()->draft()->create(['organization_id' => $org->id]);

    $this->withoutVite();

    $this->get('/e/'.$draftEvent->slug.'/kalender.ics')->assertNotFound();
    $this->actingAs($regularUser)->get('/e/'.$draftEvent->slug.'/kalender.ics')->assertNotFound();
    $this->actingAs($organizer)->get('/e/'.$draftEvent->slug.'/kalender.ics')->assertOk();
    $this->actingAs($superadmin)->get('/e/'.$draftEvent->slug.'/kalender.ics')->assertOk();
});

it('hides moderated hidden event calendar from public, but allows organizer and superadmin', function () {
    $org = Organization::factory()->create();
    $organizer = User::factory()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $organizer->id,
    ]);
    $superadmin = User::factory()->superadmin()->create();
    $regularUser = User::factory()->umb()->create();

    $hiddenEvent = Event::factory()->hidden()->create(['organization_id' => $org->id]);

    $this->withoutVite();

    $this->get('/e/'.$hiddenEvent->slug.'/kalender.ics')->assertNotFound();
    $this->actingAs($regularUser)->get('/e/'.$hiddenEvent->slug.'/kalender.ics')->assertNotFound();
    $this->actingAs($organizer)->get('/e/'.$hiddenEvent->slug.'/kalender.ics')->assertOk();
    $this->actingAs($superadmin)->get('/e/'.$hiddenEvent->slug.'/kalender.ics')->assertOk();
});

it('hides cancelled event calendar without registrants, but allows when registrants exist', function () {
    $cancelledEmpty = Event::factory()->cancelled()->create();
    $cancelledWithReg = Event::factory()->cancelled()->create();
    Registration::factory()->confirmed()->create(['event_id' => $cancelledWithReg->id]);

    $this->withoutVite();

    $this->get('/e/'.$cancelledEmpty->slug.'/kalender.ics')->assertNotFound();
    $this->get('/e/'.$cancelledWithReg->slug.'/kalender.ics')->assertOk();
});

it('renders canonical url meta tag and open graph metadata on event detail page', function () {
    $event = Event::factory()->published()->create([
        'title' => 'Workshop Desain Grafis',
        'summary' => 'Belajar Figma dan ilustrasi digital.',
        'poster_path' => 'posters/desain-grafis.jpg',
    ]);

    $this->withoutVite();

    $canonical = url('/e/'.$event->slug);

    $response = $this->get('/e/'.$event->slug.'?ref=whatsapp&source=share');

    $response->assertOk()
        // Canonical URL bersih tanpa query string (F-18)
        ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
        ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
        ->assertSee('<meta property="og:title" content="Workshop Desain Grafis">', false)
        ->assertSee('Belajar Figma dan ilustrasi digital.')
        ->assertSee('summary_large_image', false)
        ->assertSee('posters/desain-grafis.jpg', false)
        ->assertSee('<meta name="twitter:title" content="Workshop Desain Grafis">', false);
});

it('renders summary twitter card when event has no poster', function () {
    $event = Event::factory()->published()->create([
        'title' => 'Kumpul Komunitas Coding',
        'poster_path' => null,
    ]);

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertDontSee('summary_large_image');
});

it('renders whatsapp share link with properly formatted and url-encoded text', function () {
    $event = Event::factory()->published()->create([
        'title' => 'Seminar Technopreneurship',
        'start_at' => now()->addDays(7)->setTime(9, 0),
    ]);

    $this->withoutVite();

    $dateStr = $event->start_at->translatedFormat('j M Y');
    $expectedRaw = "{$event->title} — {$dateStr}\nDaftar di: ".url('/e/'.$event->slug);
    $expectedEncoded = rawurlencode($expectedRaw);

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('https://wa.me/?text='.$expectedEncoded, false)
        ->assertSee('Bagikan ke WhatsApp')
        ->assertSee('Salin tautan')
        ->assertSee(route('events.calendar', $event->slug), false);
});

it('validates that an event without end_at cannot be published', function () {
    $event = Event::factory()->draft()->create([
        'start_at' => now()->addDays(5),
        'end_at' => null,
    ]);

    $validator = app(EventPublishValidator::class);
    $checklist = $validator->checklist($event);

    expect($checklist['schedule']['passed'])->toBeFalse()
        ->and($checklist['schedule']['message'])->toContain('Waktu mulai dan selesai acara wajib diisi.');
});
