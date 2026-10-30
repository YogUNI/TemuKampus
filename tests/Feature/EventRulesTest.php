<?php

use App\Actions\Events\CreateEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Services\EventPublishValidator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

describe('Sub-step 6.9: Event Business Rules Comprehensive Test Suite (BR-14, BR-19, BR-20, BR-21, BR-25, BR-26, BR-31, EventPolicy)', function () {

    beforeEach(function () {
        Storage::fake('public');
    });

    /**
     * Helper membuat user panitia pemilik organisasi aktif.
     *
     * @return array{user: User, organization: Organization}
     */
    function setupOrganizer(): array
    {
        $org = Organization::factory()->create([
            'status' => OrganizationStatus::Active,
            'name' => 'BEM Fakultas Ilmu Komputer',
        ]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => OrganizationRole::Owner,
        ]);

        return ['user' => $user, 'organization' => $org];
    }

    /**
     * Helper membuat draf event lengkap siap publish.
     */
    function setupPublishableEvent(Organization $org, User $user, bool $isPaid = false): Event
    {
        $category = Category::factory()->create();

        $posterPath = 'posters/2026/rule_test.webp';
        Storage::disk('public')->put($posterPath, 'fake-poster-content');

        $data = [
            'organization_id' => $org->id,
            'created_by' => $user->id,
            'category_id' => $category->id,
            'title' => 'Konferensi Nasional Teknologi Informasi 2026',
            'summary' => 'Konferensi tahunan Fasilkom UMB',
            'description' => 'Ini adalah teks deskripsi acara yang sangat lengkap dan memenuhi batas tiga puluh karakter.',
            'poster_path' => $posterPath,
            'format' => EventFormat::Offline,
            'location_name' => 'Auditorium Tower UMB Lt. 7',
            'location_address' => 'Jl. Meruya Selatan No. 1, Jakarta Barat',
            'start_at' => now()->addDays(10)->setTime(8, 30),
            'end_at' => now()->addDays(10)->setTime(16, 0),
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(9),
            'quota' => 150,
            'audience' => Audience::UmbOnly,
            'is_paid' => $isPaid,
            'price' => $isPaid ? 50000 : 0,
            'use_unique_code' => $isPaid,
        ];

        if ($isPaid) {
            $data['payment_bank_name'] = 'BCA';
            $data['payment_account_number'] = '1234567890';
            $data['payment_account_name'] = 'Kemahasiswaan UMB';
        }

        return Event::factory()->draft()->create($data);
    }

    // =========================================================================
    // 1. BR-14: Edit-lock Setelah Ada Pendaftaran Aktif
    // =========================================================================

    describe('BR-14: Edit-lock with active registrations', function () {
        it('forbids reducing quota below active registrations count (E-16)', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);
            $event->quota = 50;
            $event->save();

            // Buat 3 pendaftar aktif (2 confirmed + 1 pending)
            $p1 = User::factory()->umb()->create();
            $p2 = User::factory()->umb()->create();
            $p3 = User::factory()->umb()->create();

            Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $p1->id]);
            Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $p2->id]);
            Registration::factory()->pending()->create(['event_id' => $event->id, 'user_id' => $p3->id]);

            $updateAction = app(UpdateEvent::class);

            // Coba turunkan kuota menjadi 2 (di bawah 3 aktif) -> ditolak E-16
            expect(fn () => $updateAction->handle($data['user'], $event, [
                'quota' => 2,
            ]))->toThrow(ValidationException::class);

            // Turunkan kuota menjadi 3 atau 10 (sama dengan atau di atas 3 aktif) -> diizinkan
            $updated = $updateAction->handle($data['user'], $event, [
                'quota' => 3,
            ]);
            expect($updated->quota)->toBe(3);
        });

        it('locks is_paid and price permanently once active registrations exist (E-17)', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            // Buat 1 pendaftar aktif
            $p1 = User::factory()->umb()->create();
            Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $p1->id]);

            $updateAction = app(UpdateEvent::class);

            // Coba ubah gratis <-> berbayar (is_paid) -> ditolak E-17
            expect(fn () => $updateAction->handle($data['user'], $event, [
                'is_paid' => false,
            ]))->toThrow(ValidationException::class);

            // Coba ubah harga tiket (price) -> ditolak E-17
            expect(fn () => $updateAction->handle($data['user'], $event, [
                'price' => 75000,
            ]))->toThrow(ValidationException::class);
        });

        it('allows updating schedule and eligibility even when active registrations exist', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);

            // Buat 1 pendaftar aktif
            $p1 = User::factory()->umb()->create();
            Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $p1->id]);

            $updateAction = app(UpdateEvent::class);

            $newStart = now()->addDays(12)->setTime(9, 0);
            $newEnd = now()->addDays(12)->setTime(17, 0);

            $faculty = Faculty::factory()->create();

            $updated = $updateAction->handle($data['user'], $event, [
                'start_at' => $newStart,
                'end_at' => $newEnd,
                'audience' => Audience::Restricted->value,
                'faculty_ids' => [$faculty->id],
            ]);

            expect($updated->start_at->equalTo($newStart))->toBeTrue()
                ->and($updated->end_at->equalTo($newEnd))->toBeTrue()
                ->and($updated->audience)->toBe(Audience::Restricted)
                ->and($updated->faculties()->pluck('faculties.id')->all())->toBe([$faculty->id]);

            // Peserta lama tetap terdaftar di database
            expect(Registration::where('event_id', $event->id)->where('user_id', $p1->id)->exists())->toBeTrue();
        });
    });

    // =========================================================================
    // 2. BR-19 & I5: Validasi Pembayaran saat Publikasi
    // =========================================================================

    describe('BR-19 & I5: Conditional Payment Validation for Publication', function () {
        it('blocks publishing paid event if both bank details and QRIS are missing', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            // Kosongkan rekening dan QRIS
            $event->payment_bank_name = null;
            $event->payment_account_number = null;
            $event->payment_account_name = null;
            $event->payment_qris_path = null;
            $event->save();

            $validator = app(EventPublishValidator::class);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('payment');

            $publishAction = app(PublishEvent::class);
            expect(fn () => $publishAction->handle($data['user'], $event))
                ->toThrow(ValidationException::class);
        });

        it('blocks publishing paid event if bank details are incomplete and no QRIS', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            // Hanya isi bank dan nomor, tanpa nama pemilik
            $event->payment_bank_name = 'BCA';
            $event->payment_account_number = '1234567890';
            $event->payment_account_name = null;
            $event->payment_qris_path = null;
            $event->save();

            $validator = app(EventPublishValidator::class);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('payment');
        });

        it('allows publishing paid event with complete bank details even without QRIS', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            $event->payment_bank_name = 'Bank Mandiri';
            $event->payment_account_number = '1370012345678';
            $event->payment_account_name = 'HIMA Sistem Informasi UMB';
            $event->payment_qris_path = null;
            $event->save();

            $validator = app(EventPublishValidator::class);
            expect($validator->passes($event))->toBeTrue();
        });

        it('allows publishing paid event with QRIS even without bank account details', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            $qrisPath = 'qris/2026/valid_qris.png';
            Storage::disk('public')->put($qrisPath, 'qris-image-content');

            $event->payment_bank_name = null;
            $event->payment_account_number = null;
            $event->payment_account_name = null;
            $event->payment_qris_path = $qrisPath;
            $event->save();

            $validator = app(EventPublishValidator::class);
            expect($validator->passes($event))->toBeTrue();
        });
    });

    // =========================================================================
    // 3. BR-20: Event Gratis Membersihkan Seluruh Field Pembayaran
    // =========================================================================

    describe('BR-20: Free Event Cleanses Payment Data', function () {
        it('clears price, unique code flag, bank accounts, and instructions when event is free', function () {
            $data = setupOrganizer();
            $category = Category::factory()->create();

            $createAction = app(CreateEvent::class);

            // Buat event gratis tetapi input client menyertakan data bank/harga
            $event = $createAction->handle($data['user'], $data['organization'], [
                'title' => 'Seminar Teknologi Cloud Gratis',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'online_url' => 'https://meet.google.com/abc-defg-hij',
                'audience' => Audience::UmbOnly->value,
                'is_paid' => false,
                'price' => 50000, // Harus diabaikan server (BR-20)
                'use_unique_code' => true,
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '1234567890',
                'payment_account_name' => 'Panitia',
                'payment_instructions' => 'Instruksi pembayaran',
            ]);

            expect($event->is_paid)->toBeFalse()
                ->and($event->price)->toBe(0)
                ->and($event->use_unique_code)->toBeFalse()
                ->and($event->payment_bank_name)->toBeNull()
                ->and($event->payment_account_number)->toBeNull()
                ->and($event->payment_account_name)->toBeNull()
                ->and($event->payment_instructions)->toBeNull()
                ->and($event->payment_qris_path)->toBeNull();
        });

        it('cleanses old payment fields and removes QRIS file when updating paid draft to free', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user'], isPaid: true);

            $qrisPath = 'qris/2026/will_be_deleted.png';
            Storage::disk('public')->put($qrisPath, 'qris-content');
            $event->payment_qris_path = $qrisPath;
            $event->save();

            $updateAction = app(UpdateEvent::class);

            // Ubah menjadi gratis saat draf belum ada peserta
            $updated = $updateAction->handle($data['user'], $event, [
                'is_paid' => false,
            ]);

            expect($updated->is_paid)->toBeFalse()
                ->and($updated->price)->toBe(0)
                ->and($updated->payment_bank_name)->toBeNull()
                ->and($updated->payment_account_number)->toBeNull()
                ->and($updated->payment_account_name)->toBeNull()
                ->and($updated->payment_instructions)->toBeNull()
                ->and($updated->payment_qris_path)->toBeNull();

            // Berkas QRIS terhapus dari storage
            Storage::disk('public')->assertMissing($qrisPath);
        });
    });

    // =========================================================================
    // 4. BR-21: Validasi Waktu dan Kuota Acara
    // =========================================================================

    describe('BR-21: Schedule and Quota Invariants', function () {
        it('enforces start_at in future, end_at > start_at, and max duration 14 days', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);
            $validator = app(EventPublishValidator::class);

            // 1. start_at di masa lalu -> ditolak
            $event->start_at = now()->subHour();
            $event->end_at = now()->addHours(2);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('schedule');

            // 2. end_at <= start_at -> ditolak
            $event->start_at = now()->addDays(2);
            $event->end_at = now()->addDays(2);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('schedule');

            // 3. Durasi > 14 hari berturut-turut -> ditolak
            $event->start_at = now()->addDays(2);
            $event->end_at = now()->addDays(17);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('schedule');

            // 4. Durasi <= 14 hari di masa depan -> lolos
            $event->start_at = now()->addDays(2);
            $event->end_at = now()->addDays(5);
            $event->registration_close_at = now()->addDays(4);
            expect($validator->passes($event))->toBeTrue();
        });

        it('enforces quota >= 1 if filled, and permits null quota for unlimited capacity', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);
            $validator = app(EventPublishValidator::class);

            // Kuota 0 -> ditolak
            $event->quota = 0;
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('quota');

            // Kuota 100 -> lolos
            $event->quota = 100;
            expect($validator->passes($event))->toBeTrue();

            // Kuota null (tanpa batas) -> lolos
            $event->quota = null;
            expect($validator->passes($event))->toBeTrue();
        });
    });

    // =========================================================================
    // 5. BR-25 & Errata #6: Siklus Hidup Slug & Penguncian
    // =========================================================================

    describe('BR-25 & Errata #6: Slug Uniqueness & Lock after Publication', function () {
        it('generates slug with incremental suffix on collision', function () {
            $data = setupOrganizer();
            $category = Category::factory()->create();
            $createAction = app(CreateEvent::class);

            $e1 = $createAction->handle($data['user'], $data['organization'], [
                'title' => 'Webinar Cloud AWS',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'audience' => Audience::Public->value,
                'is_paid' => false,
            ]);
            expect($e1->slug)->toBe('webinar-cloud-aws');

            $e2 = $createAction->handle($data['user'], $data['organization'], [
                'title' => 'Webinar Cloud AWS',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'audience' => Audience::Public->value,
                'is_paid' => false,
            ]);
            expect($e2->slug)->toBe('webinar-cloud-aws-2');

            $e3 = $createAction->handle($data['user'], $data['organization'], [
                'title' => 'Webinar Cloud AWS',
                'category_id' => $category->id,
                'format' => EventFormat::Online->value,
                'audience' => Audience::Public->value,
                'is_paid' => false,
            ]);
            expect($e3->slug)->toBe('webinar-cloud-aws-3');
        });

        it('allows slug customization during draft, but locks slug permanently once published', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);
            $updateAction = app(UpdateEvent::class);

            // Saat draf: ubah slug diizinkan
            $updated = $updateAction->handle($data['user'], $event, [
                'title' => $event->title,
                'slug' => 'custom-slug-draf-baru',
            ]);
            expect($updated->slug)->toBe('custom-slug-draf-baru');

            // Publikasikan acara
            $publishAction = app(PublishEvent::class);
            $published = $publishAction->handle($data['user'], $updated);
            expect($published->isPublished())->toBeTrue()
                ->and($published->wasEverPublished())->toBeTrue();

            // Setelah dipublikasikan: coba ubah slug dan judul
            $afterPublishUpdate = $updateAction->handle($data['user'], $published, [
                'title' => 'Judul Acara Berubah Total 2026',
                'slug' => 'coba-ganti-slug-setelah-publish',
            ]);

            // Judul berhasil berubah, namun SLUG TETAP TERKUNCI (Errata #6 / BR-25)
            expect($afterPublishUpdate->title)->toBe('Judul Acara Berubah Total 2026')
                ->and($afterPublishUpdate->slug)->toBe('custom-slug-draf-baru');
        });
    });

    // =========================================================================
    // 6. BR-26: Sanitasi Konten Deskripsi Markdown
    // =========================================================================

    describe('BR-26: Markdown Description Sanitization', function () {
        it('strips dangerous script and raw HTML tags while preserving markdown text', function () {
            $data = setupOrganizer();
            $category = Category::factory()->create();
            $createAction = app(CreateEvent::class);

            $maliciousHtml = "<script>alert('xss');</script><strong>Teks Tebal</strong><iframe src='http://evil.com'></iframe>\n\n# Judul Markdown\n* Poin satu\n* Poin dua";

            $event = $createAction->handle($data['user'], $data['organization'], [
                'title' => 'Seminar Keamanan Siber Terapan',
                'category_id' => $category->id,
                'description' => $maliciousHtml,
                'format' => EventFormat::Online->value,
                'audience' => Audience::Public->value,
                'is_paid' => false,
            ]);

            // Tag script, iframe, dan tag HTML mentah dibersihkan
            expect($event->description)->not->toContain('<script>')
                ->and($event->description)->not->toContain('alert(')
                ->and($event->description)->not->toContain('<iframe>')
                ->and($event->description)->toContain('Teks Tebal')
                ->and($event->description)->toContain('# Judul Markdown')
                ->and($event->description)->toContain('* Poin satu');
        });
    });

    // =========================================================================
    // 7. BR-31: Poster Wajib saat Publish
    // =========================================================================

    describe('BR-31: Poster Required for Publication', function () {
        it('allows saving draft without poster, but blocks publishing until poster is uploaded', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);

            // Hapus poster
            $event->poster_path = null;
            $event->save();

            // Draf tetap tersimpan tanpa poster (Errata #2)
            expect($event->isDraft())->toBeTrue()
                ->and($event->poster_path)->toBeNull();

            // Coba publikasikan -> ditolak per BR-31
            $validator = app(EventPublishValidator::class);
            expect($validator->passes($event))->toBeFalse()
                ->and($validator->errors($event))->toHaveKey('poster');

            $publishAction = app(PublishEvent::class);
            expect(fn () => $publishAction->handle($data['user'], $event))
                ->toThrow(ValidationException::class);
        });
    });

    // =========================================================================
    // 8. EventPolicy: Matriks Otorisasi Menyeluruh
    // =========================================================================

    describe('EventPolicy Authorization Invariants', function () {
        it('denies regular users from all organizer actions', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);

            $regularUser = User::factory()->umb()->create(['role' => Role::User]);

            expect(Gate::forUser($regularUser)->allows('create', [Event::class, $data['organization']]))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('viewAny', Event::class))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('update', $event))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('publish', $event))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('unpublish', $event))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('cancel', $event))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('delete', $event))->toBeFalse()
                ->and(Gate::forUser($regularUser)->allows('viewRegistrants', $event))->toBeFalse();
        });

        it('denies admin of Organization A from mutating events of Organization B (IDOR guard)', function () {
            $dataA = setupOrganizer();
            $dataB = setupOrganizer();

            $eventA = setupPublishableEvent($dataA['organization'], $dataA['user']);

            // Admin B mencoba mengutak-atik event milik Organisasi A
            expect(Gate::forUser($dataB['user'])->allows('update', $eventA))->toBeFalse()
                ->and(Gate::forUser($dataB['user'])->allows('publish', $eventA))->toBeFalse()
                ->and(Gate::forUser($dataB['user'])->allows('unpublish', $eventA))->toBeFalse()
                ->and(Gate::forUser($dataB['user'])->allows('cancel', $eventA))->toBeFalse()
                ->and(Gate::forUser($dataB['user'])->allows('delete', $eventA))->toBeFalse()
                ->and(Gate::forUser($dataB['user'])->allows('viewRegistrants', $eventA))->toBeFalse();
        });

        it('denies organizers from modifying or publishing hidden events (BR-15)', function () {
            $data = setupOrganizer();
            $event = setupPublishableEvent($data['organization'], $data['user']);
            $event->hidden_at = now();
            $event->hidden_reason = 'Disembunyikan Superadmin';
            $event->save();

            // Panitia organisasi pemilik terblokir tombol ubah dan publikasikan (BR-15)
            expect(Gate::forUser($data['user'])->allows('update', $event))->toBeFalse()
                ->and(Gate::forUser($data['user'])->allows('publish', $event))->toBeFalse();

            // Superadmin tetap memiliki otorisasi penuh
            $superadmin = User::factory()->umb()->superadmin()->create();
            expect(Gate::forUser($superadmin)->allows('update', $event))->toBeTrue()
                ->and(Gate::forUser($superadmin)->allows('publish', $event))->toBeTrue();
        });
    });
});
