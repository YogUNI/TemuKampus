<?php

use App\Actions\Events\CancelEvent;
use App\Actions\Events\DeleteEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UnpublishEvent;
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
use App\Models\User;
use App\Notifications\EventCancelledNotification;
use App\Services\EventPublishValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

describe('Sub-step 6.7: Preview, Publish, Unpublish, Cancel, and Delete Event (F-14)', function () {

    beforeEach(function () {
        Storage::fake('public');
        Notification::fake();
    });

    /**
     * Helper membuat user panitia pemilik organisasi aktif.
     *
     * @return array{user: User, organization: Organization}
     */
    function createOrganizer(): array
    {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => OrganizationRole::Owner,
        ]);

        return ['user' => $user, 'organization' => $org];
    }

    /**
     * Helper membuat draf event yang memenuhi seluruh syarat publikasi.
     */
    function createPublishReadyDraft(Organization $org, User $user): Event
    {
        $category = Category::factory()->create();

        // Buat file poster palsu di disk public
        $posterPath = 'posters/2026/test_ready.webp';
        Storage::disk('public')->put($posterPath, 'fake-webp-content');

        return Event::factory()->draft()->create([
            'organization_id' => $org->id,
            'created_by' => $user->id,
            'category_id' => $category->id,
            'title' => 'Workshop UI/UX Design System 2026',
            'summary' => 'Workshop mendalam tentang perancangan UI tokens',
            'description' => 'Ini adalah deskripsi acara yang sangat lengkap dan memenuhi batas minimal tiga puluh karakter untuk publikasi.',
            'poster_path' => $posterPath,
            'format' => EventFormat::Offline,
            'location_name' => 'Gedung Rektorat Tower Lt. 3 UMB',
            'location_address' => 'Jl. Meruya Selatan No. 1, Jakarta Barat',
            'start_at' => now()->addDays(5)->setTime(9, 0),
            'end_at' => now()->addDays(5)->setTime(16, 0),
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(4),
            'quota' => 100,
            'audience' => Audience::UmbOnly,
            'is_paid' => false,
            'price' => 0,
        ]);
    }

    // =========================================================================
    // 1. Otorisasi & Pencegahan IDOR
    // =========================================================================

    it('blocks guests from previewing, publishing, unpublishing, cancelling, or deleting events', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);

        $this->get(route('organizer.events.preview', $event))->assertRedirect(route('login'));
        $this->post(route('organizer.events.publish', $event))->assertRedirect(route('login'));
        $this->post(route('organizer.events.unpublish', $event))->assertRedirect(route('login'));
        $this->post(route('organizer.events.cancel', $event))->assertRedirect(route('login'));
        $this->delete(route('organizer.events.destroy', $event))->assertRedirect(route('login'));
    });

    it('blocks unauthorized organizer from accessing other organization events (IDOR barrier)', function () {
        $dataA = createOrganizer();
        $dataB = createOrganizer();

        $eventA = createPublishReadyDraft($dataA['organization'], $dataA['user']);

        // Panitia B tidak boleh mengakses event milik Panitia A
        $this->actingAs($dataB['user'])->get(route('organizer.events.preview', $eventA))->assertForbidden();
        $this->actingAs($dataB['user'])->post(route('organizer.events.publish', $eventA))->assertForbidden();
        $this->actingAs($dataB['user'])->post(route('organizer.events.unpublish', $eventA))->assertForbidden();
        $this->actingAs($dataB['user'])->post(route('organizer.events.cancel', $eventA), [
            'cancellation_reason' => 'Mencoba membatalkan tanpa otorisasi',
        ])->assertForbidden();
        $this->actingAs($dataB['user'])->delete(route('organizer.events.destroy', $eventA))->assertForbidden();
    });

    // =========================================================================
    // 2. Validasi Kelengkapan Publikasi (Checklist F-14)
    // =========================================================================

    it('validates all required publication checklist items via EventPublishValidator', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $validator = app(EventPublishValidator::class);

        // Awalnya valid
        expect($validator->passes($event))->toBeTrue()
            ->and($validator->errors($event))->toBeEmpty();

        // 1. Poster hilang (BR-31 / Errata #5)
        $event->poster_path = null;
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('poster');
        $event->poster_path = 'posters/2026/test_ready.webp';

        // 2. Judul kurang dari 5 karakter
        $event->title = 'ABCD';
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('title');
        $event->title = 'Workshop UI/UX Design System 2026';

        // 3. Deskripsi kurang dari 30 karakter (Errata #2)
        $event->description = 'Terlalu pendek';
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('description');
        $event->description = 'Ini adalah deskripsi acara yang sangat lengkap dan memenuhi batas minimal tiga puluh karakter untuk publikasi.';

        // 4. Kategori kosong
        $event->category_id = null;
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('category');
        $event->category_id = Category::factory()->create()->id;

        // 5. Format online tanpa online_url
        $event->format = EventFormat::Online;
        $event->online_url = null;
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('location');
        $event->online_url = 'https://meet.google.com/abc-defg-hij';
        expect($validator->passes($event))->toBeTrue();
        $event->format = EventFormat::Offline;

        // 6. Jadwal di masa lalu (BR-21)
        $event->start_at = now()->subDays(2);
        $event->end_at = now()->subDays(1);
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('schedule');
        $event->start_at = now()->addDays(5);
        $event->end_at = now()->addDays(5)->addHours(4);

        // 7. Durasi melebihi 14 hari
        $event->end_at = $event->start_at->copy()->addDays(15);
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('schedule');
        $event->end_at = $event->start_at->copy()->addHours(4);

        // 8. Berbayar tanpa rekening dan tanpa QRIS (BR-19, I5)
        $event->is_paid = true;
        $event->price = 50000;
        $event->payment_bank_name = null;
        $event->payment_account_number = null;
        $event->payment_account_name = null;
        $event->payment_qris_path = null;
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('payment');

        // Lengkapi dengan nomor rekening bank
        $event->payment_bank_name = 'BCA';
        $event->payment_account_number = '1234567890';
        $event->payment_account_name = 'Panitia Workshop';
        expect($validator->passes($event))->toBeTrue();

        // 9. Audience restricted tanpa kriteria (BR-04)
        $event->audience = Audience::Restricted;
        expect($validator->passes($event))->toBeFalse()
            ->and($validator->errors($event))->toHaveKey('eligibility');

        // Tambahkan satu fakultas
        $faculty = Faculty::factory()->create();
        $event->faculties()->attach($faculty->id);
        expect($validator->passes($event))->toBeTrue();
    });

    // =========================================================================
    // 3. Publikasikan Acara (PublishEvent)
    // =========================================================================

    it('successfully publishes a complete draft event', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->published_at = null;
        $event->save();

        $action = app(PublishEvent::class);
        $published = $action->handle($data['user'], $event);

        expect($published->status)->toBe(EventStatus::Published)
            ->and($published->published_at)->not->toBeNull()
            ->and($published->isPublished())->toBeTrue()
            ->and($published->wasEverPublished())->toBeTrue();
    });

    it('publishes via HTTP POST route with success toast and locks slug', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.events.publish', $event));

        $response->assertRedirect(route('organizer.events.preview', $event))
            ->assertSessionHas('status', 'Dipublikasikan. Bagikan link-nya ke temanmu.');

        $event->refresh();
        expect($event->isPublished())->toBeTrue();

        // Cek bahwa slug terkunci saat publikasi pertama (Errata #6)
        expect($event->wasEverPublished())->toBeTrue();
    });

    it('blocks publication of hidden event by superadmin (BR-15)', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'hidden_at' => now(),
            'hidden_reason' => 'Melanggar norma kampus',
        ])->save();

        $this->actingAs($data['user'])
            ->post(route('organizer.events.publish', $event))
            ->assertForbidden();
    });

    // =========================================================================
    // 4. Batal Publikasi Acara (UnpublishEvent)
    // =========================================================================

    it('allows unpublishing a published event when active registrations count is 0 (BR-28)', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'status' => EventStatus::Published,
            'published_at' => now()->subDay(),
        ])->save();

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.events.unpublish', $event));

        $response->assertRedirect(route('organizer.events.edit', $event))
            ->assertSessionHas('status', 'Publikasi acara dibatalkan. Acara kembali menjadi draf.');

        $event->refresh();
        expect($event->status)->toBe(EventStatus::Draft)
            ->and($event->isDraft())->toBeTrue();
    });

    it('strictly forbids unpublishing when active registrations exist (BR-28)', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'status' => EventStatus::Published,
            'published_at' => now()->subDay(),
        ])->save();

        // Buat satu pendaftar terkonfirmasi
        $participant = User::factory()->umb()->create();
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
        ]);

        // Coba batal publikasi via Action
        $action = app(UnpublishEvent::class);

        expect(fn () => $action->handle($data['user'], $event))
            ->toThrow(ValidationException::class);

        // Coba via HTTP: Policy unpublish() menolak (403)
        $this->actingAs($data['user'])
            ->post(route('organizer.events.unpublish', $event))
            ->assertForbidden();

        $event->refresh();
        expect($event->isPublished())->toBeTrue();
    });

    // =========================================================================
    // 5. Batalkan Acara (CancelEvent)
    // =========================================================================

    it('cancels an event with reason, sets cancelled fields, and notifies active registrants', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'status' => EventStatus::Published,
            'published_at' => now()->subDay(),
        ])->save();

        // Buat pendaftar aktif (confirmed dan pending_verification)
        $activeUser1 = User::factory()->umb()->create();
        $activeUser2 = User::factory()->umb()->create();
        $cancelledUser = User::factory()->umb()->create();

        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $activeUser1->id,
        ]);
        Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $activeUser2->id,
        ]);
        Registration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'user_id' => $cancelledUser->id,
        ]);

        $reason = 'Acara dibatalkan karena narasumber utama berhalangan hadir dan aula kampus direnovasi.';

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.events.cancel', $event), [
                'cancellation_reason' => $reason,
            ]);

        $response->assertRedirect(route('organizer.events.preview', $event))
            ->assertSessionHas('status', 'Event dibatalkan. Peserta dikabari lewat email.');

        $event->refresh();
        expect($event->status)->toBe(EventStatus::Cancelled)
            ->and($event->isCancelled())->toBeTrue()
            ->and($event->cancellation_reason)->toBe($reason)
            ->and($event->cancelled_at)->not->toBeNull()
            ->and($event->cancelled_by)->toBe($data['user']->id);

        // Notifikasi terkirim ke peserta aktif
        Notification::assertSentTo($activeUser1, EventCancelledNotification::class);
        Notification::assertSentTo($activeUser2, EventCancelledNotification::class);

        // Peserta yang sudah membatalkan sendiri TIDAK dikirimi notifikasi
        Notification::assertNotSentTo($cancelledUser, EventCancelledNotification::class);
    });

    it('requires cancellation reason to be between 10 and 500 characters', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill(['status' => EventStatus::Published])->save();

        $this->actingAs($data['user'])
            ->post(route('organizer.events.cancel', $event), [
                'cancellation_reason' => 'Pendek',
            ])
            ->assertSessionHasErrors('cancellation_reason');

        $this->actingAs($data['user'])
            ->post(route('organizer.events.cancel', $event), [
                'cancellation_reason' => str_repeat('A', 501),
            ])
            ->assertSessionHasErrors('cancellation_reason');
    });

    // =========================================================================
    // 6. Hapus Acara (DeleteEvent)
    // =========================================================================

    it('allows deleting an empty draft event and cleans up storage files', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);

        $posterMain = 'posters/2026/test_del.webp';
        $poster800 = 'posters/2026/test_del_800.webp';
        $poster1200 = 'posters/2026/test_del_1200.webp';
        $qrisPath = 'qris/2026/qris_del.png';

        Storage::disk('public')->put($posterMain, 'content');
        Storage::disk('public')->put($poster800, 'content-800');
        Storage::disk('public')->put($poster1200, 'content-1200');
        Storage::disk('public')->put($qrisPath, 'content-qris');

        $event->poster_path = $posterMain;
        $event->payment_qris_path = $qrisPath;
        $event->save();

        $response = $this->actingAs($data['user'])
            ->delete(route('organizer.events.destroy', $event));

        $response->assertRedirect(route('organizer.events.index'))
            ->assertSessionHas('status', 'Draf acara berhasil dihapus.');

        // Soft deleted
        expect(Event::withTrashed()->find($event->id)->trashed())->toBeTrue();

        // Berkas di disk public terhapus
        Storage::disk('public')->assertMissing($posterMain);
        Storage::disk('public')->assertMissing($poster800);
        Storage::disk('public')->assertMissing($poster1200);
        Storage::disk('public')->assertMissing($qrisPath);
    });

    it('forbids deleting an event that is published or has any registrations', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill(['status' => EventStatus::Published])->save();

        // Published event tidak boleh dihapus
        $this->actingAs($data['user'])
            ->delete(route('organizer.events.destroy', $event))
            ->assertForbidden();

        // Draf tetapi memiliki pendaftaran
        $event->forceFill(['status' => EventStatus::Draft])->save();
        $participant = User::factory()->umb()->create();
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
        ]);

        $this->actingAs($data['user'])
            ->delete(route('organizer.events.destroy', $event))
            ->assertForbidden();
    });

    // =========================================================================
    // 7. Halaman Pratinjau (Preview Page View)
    // =========================================================================

    it('renders the preview page with checklist and event details for draft event', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);

        $response = $this->actingAs($data['user'])
            ->get(route('organizer.events.preview', $event));

        $response->assertOk()
            ->assertSee('Pratinjau — belum dipublikasikan')
            ->assertSee('Checklist Kelengkapan Publikasi')
            ->assertSee('Publikasikan Acara')
            ->assertSee('Workshop UI/UX Design System 2026')
            ->assertSee($data['organization']->name);
    });

    it('renders share options and cancellation button on published event preview', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'status' => EventStatus::Published,
            'published_at' => now()->subDay(),
        ])->save();

        $response = $this->actingAs($data['user'])
            ->get(route('organizer.events.preview', $event));

        $response->assertOk()
            ->assertSee('Acara ini sedang aktif dan dipublikasikan.')
            ->assertSee('Salin Link')
            ->assertSee('Bagikan ke WhatsApp')
            ->assertSee('Batal Publikasi')
            ->assertSee('Batalkan Acara');
    });

    it('renders cancellation banner with reason on cancelled event preview', function () {
        $data = createOrganizer();
        $event = createPublishReadyDraft($data['organization'], $data['user']);
        $event->forceFill([
            'status' => EventStatus::Cancelled,
            'cancellation_reason' => 'Aula rektorat terendam banjir mendadak.',
            'cancelled_at' => now(),
            'cancelled_by' => $data['user']->id,
        ])->save();

        $response = $this->actingAs($data['user'])
            ->get(route('organizer.events.preview', $event));

        $response->assertOk()
            ->assertSee('Acara ini telah dibatalkan.')
            ->assertSee('Aula rektorat terendam banjir mendadak.')
            ->assertSee('Urus pengembalian dana peserta secara langsung');
    });
});
