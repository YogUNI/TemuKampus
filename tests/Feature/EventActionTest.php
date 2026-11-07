<?php

use App\Actions\Events\CreateEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('Sub-step 6.3: CreateEvent & UpdateEvent Actions and FormRequests', function () {

    it('creates a minimal draft event via CreateEvent action (F-10)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);

        $category = Category::factory()->create();

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Seminar Enterprise Laravel 13',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'is_paid' => false,
        ]);

        expect($event)->toBeInstanceOf(Event::class)
            ->and($event->title)->toBe('Seminar Enterprise Laravel 13')
            ->and($event->slug)->toBe('seminar-enterprise-laravel-13')
            ->and($event->organization_id)->toBe($org->id)
            ->and($event->created_by)->toBe($user->id)
            ->and($event->status)->toBe(EventStatus::Draft)
            ->and($event->is_paid)->toBeFalse()
            ->and($event->price)->toBe(0);
    });

    it('handles slug collisions by appending a counter suffix according to BR-25', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();

        $category = Category::factory()->create();

        // Buat event pertama dengan slug 'workshop-flutter'
        Event::factory()->draft()->for($org)->create([
            'title' => 'Workshop Flutter',
            'slug' => 'workshop-flutter',
        ]);

        $action = app(CreateEvent::class);

        // Buat event kedua dengan judul yang menghasilkan slug sama
        $event2 = $action->handle($user, $org, [
            'title' => 'Workshop Flutter',
            'category_id' => $category->id,
            'format' => EventFormat::Online->value,
            'audience' => Audience::Public->value,
            'is_paid' => false,
        ]);

        expect($event2->slug)->toBe('workshop-flutter-2');

        // Buat event ketiga
        $event3 = $action->handle($user, $org, [
            'title' => 'Workshop Flutter',
            'category_id' => $category->id,
            'format' => EventFormat::Online->value,
            'audience' => Audience::Public->value,
            'is_paid' => false,
        ]);

        expect($event3->slug)->toBe('workshop-flutter-3');
    });

    it('sanitizes Markdown description by stripping raw HTML tags according to BR-26', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        $category = Category::factory()->create();

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Workshop Keamanan Web',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'description' => "## Judul Aman\n<script>alert('XSS')</script>Ini paragraf **tebal** dan *miring*.<div onclick=\"hack()\">Klik</div>",
            'is_paid' => false,
        ]);

        expect($event->description)->not->toContain('<script>')
            ->and($event->description)->not->toContain('alert(')
            ->and($event->description)->not->toContain('<div')
            ->and($event->description)->toContain('## Judul Aman')
            ->and($event->description)->toContain('Ini paragraf **tebal** dan *miring*.');
    });

    it('automatically generates summary from description if summary is empty (F-10)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        $category = Category::factory()->create();

        $longDescription = 'Ini adalah deskripsi acara yang cukup panjang untuk menguji pemotongan otomatis ringkasan menjadi maksimal seratus enam puluh karakter pertama dari deskripsi teks.';

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Workshop UI/UX Design',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'summary' => '',
            'description' => $longDescription,
            'is_paid' => false,
        ]);

        expect($event->summary)->not->toBeNull()
            ->and(mb_strlen($event->summary))->toBeLessThanOrEqual(160)
            ->and($longDescription)->toContain($event->summary);
    });

    it('clears all payment fields when event is free according to BR-20', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        $category = Category::factory()->create();

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Kuliah Umum Gratis',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::Public->value,
            'is_paid' => false,
            'price' => 50000,
            'payment_bank_name' => 'BCA',
            'payment_account_number' => '1234567890',
            'payment_account_name' => 'Panitia',
            'payment_instructions' => 'Transfer segera',
        ]);

        expect($event->is_paid)->toBeFalse()
            ->and($event->price)->toBe(0)
            ->and($event->payment_bank_name)->toBeNull()
            ->and($event->payment_account_number)->toBeNull()
            ->and($event->payment_account_name)->toBeNull()
            ->and($event->payment_instructions)->toBeNull();
    });

    it('syncs pivot faculties and study programs for restricted audience and detaches for public', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        $category = Category::factory()->create();

        $faculty = Faculty::factory()->create();
        $prog1 = StudyProgram::factory()->for($faculty)->create();
        $prog2 = StudyProgram::factory()->for($faculty)->create();

        $actionCreate = app(CreateEvent::class);
        $event = $actionCreate->handle($user, $org, [
            'title' => 'Lomba Internal FASILKOM',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::Restricted->value,
            'faculty_ids' => [$faculty->id],
            'study_program_ids' => [$prog1->id, $prog2->id],
            'cohort_min' => 2022,
            'cohort_max' => 2025,
            'is_paid' => false,
        ]);

        expect($event->faculties)->toHaveCount(1)
            ->and($event->studyPrograms)->toHaveCount(2)
            ->and($event->cohort_min)->toBe(2022)
            ->and($event->cohort_max)->toBe(2025);

        // Update menjadi public -> pivot & cohort harus dibersihkan
        $actionUpdate = app(UpdateEvent::class);
        $updatedEvent = $actionUpdate->handle($user, $event, [
            'audience' => Audience::Public->value,
        ]);

        expect($updatedEvent->faculties)->toBeEmpty()
            ->and($updatedEvent->studyPrograms)->toBeEmpty()
            ->and($updatedEvent->cohort_min)->toBeNull()
            ->and($updatedEvent->cohort_max)->toBeNull();
    });

    it('enforces BR-14 edit-locks on is_paid, price, and quota when event has active registrations', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();

        $event = Event::factory()->published()->for($org)->create([
            'is_paid' => true,
            'price' => 25000,
            'quota' => 50,
        ]);

        // Tambah 5 pendaftaran aktif
        Registration::factory()->confirmed()->count(5)->for($event)->create();

        $actionUpdate = app(UpdateEvent::class);

        // 1. Mengubah is_paid ditolak
        expect(fn () => $actionUpdate->handle($user, $event, [
            'is_paid' => false,
        ]))->toThrow(ValidationException::class);

        // 2. Mengubah harga tiket ditolak
        expect(fn () => $actionUpdate->handle($user, $event, [
            'price' => 30000,
        ]))->toThrow(ValidationException::class);

        // 3. Menurunkan kuota di bawah pendaftar aktif (5) ditolak
        expect(fn () => $actionUpdate->handle($user, $event, [
            'quota' => 4,
        ]))->toThrow(ValidationException::class);

        // 4. Menaikkan kuota diizinkan
        $updated = $actionUpdate->handle($user, $event, [
            'quota' => 60,
        ]);
        expect($updated->quota)->toBe(60);
    });

    it('locks slug once event has been published according to Errata #6 & BR-25', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();

        $publishedEvent = Event::factory()->published()->for($org)->create([
            'title' => 'Judul Awal',
            'slug' => 'judul-awal',
            'published_at' => now(),
        ]);

        $actionUpdate = app(UpdateEvent::class);
        $updated = $actionUpdate->handle($user, $publishedEvent, [
            'title' => 'Judul Baru yang Mengubah Total',
            'slug' => 'judul-baru-yang-mengubah-total',
        ]);

        // Slug TIDAK boleh berubah karena sudah pernah terbit
        expect($updated->slug)->toBe('judul-awal')
            ->and($updated->title)->toBe('Judul Baru yang Mengubah Total');
    });

    it('creates draft event via POST /panitia/acara/buat endpoint with full validation', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $category = Category::factory()->create();

        $response = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->post(route('organizer.events.store'), [
                'title' => 'Pelatihan AI Developer 2026',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'online_url' => 'https://meet.google.com/abc-defg-hij',
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '0',
            ]);

        $event = Event::where('title', 'Pelatihan AI Developer 2026')->first();

        expect($event)->not->toBeNull()
            ->and($event->organization_id)->toBe($org->id)
            ->and($event->status)->toBe(EventStatus::Draft);

        $response->assertRedirect(route('organizer.events.edit', $event))
            ->assertSessionHas('status', 'Draf acara berhasil disimpan.');
    });

    it('redirects directly to preview when publish_now is submitted on event creation', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $category = Category::factory()->create();

        $response = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->post(route('organizer.events.store'), [
                'title' => 'Workshop Laravel 13 Terkini',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'online_url' => 'https://meet.google.com/xyz-uvwx-rst',
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '0',
                'publish_now' => '1',
            ]);

        $event = Event::where('title', 'Workshop Laravel 13 Terkini')->first();

        expect($event)->not->toBeNull()
            ->and($event->organization_id)->toBe($org->id)
            ->and($event->status)->toBe(EventStatus::Draft);

        $response->assertRedirect(route('organizer.events.preview', $event))
            ->assertSessionHas('status', __('event.wizard.saved_then_preview'));
    });

    it('updates event via PUT /panitia/acara/{event}/ubah endpoint', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $category = Category::factory()->create();
        $event = Event::factory()->draft()->for($org)->create([
            'title' => 'Judul Lama',
            'category_id' => $category->id,
            'is_paid' => false,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->put(route('organizer.events.update', $event), [
                'title' => 'Judul Baru Setelah Direvisi',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'location_name' => 'Gedung Rektorat Lt. 2',
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '0',
            ]);

        $event->refresh();

        expect($event->title)->toBe('Judul Baru Setelah Direvisi')
            ->and($event->location_name)->toBe('Gedung Rektorat Lt. 2');

        $response->assertRedirect(route('organizer.events.edit', $event))
            ->assertSessionHas('status', 'Draf acara berhasil diperbarui.');
    });

    it('validates business rule BR-21: duration max 14 days and registration close before event end', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $category = Category::factory()->create();

        // 1. Durasi > 14 hari harus ditolak
        $resDuration = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->post(route('organizer.events.store'), [
                'title' => 'Acara Terlalu Lama Sekali',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'start_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'end_at' => now()->addDays(20)->format('Y-m-d\TH:i'), // 18 hari (lebih dari 14 hari)
                'is_paid' => '0',
            ]);

        $resDuration->assertSessionHasErrors(['end_at']);

        // 2. registration_close_at melebihi end_at harus ditolak
        $resClose = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->post(route('organizer.events.store'), [
                'title' => 'Acara Pendaftaran Melebihi Waktu Selesai',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'start_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'end_at' => now()->addDays(6)->format('Y-m-d\TH:i'),
                'registration_close_at' => now()->addDays(7)->format('Y-m-d\TH:i'), // Melebihi end_at
                'is_paid' => '0',
            ]);

        $resClose->assertSessionHasErrors(['registration_close_at']);
    });

});
