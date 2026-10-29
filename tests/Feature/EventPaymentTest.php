<?php

use App\Actions\Events\CreateEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Services\QrisProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

describe('Sub-step 6.6: Event Payment Settings, QRIS Processor, and Validation (F-13, BR-08, BR-09, BR-14, BR-19, BR-20, I5)', function () {

    beforeEach(function () {
        Storage::fake('public');
    });

    /**
     * Helper membuat gambar QRIS valid via GD
     */
    function createQrisImage(int $size = 400, string $format = 'png'): UploadedFile
    {
        $im = imagecreatetruecolor($size, $size);
        $bg = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefilledrectangle($im, 0, 0, $size, $size, (int) $bg);
        imagefilledrectangle($im, 50, 50, 150, 150, (int) $black);

        $tempPath = tempnam(sys_get_temp_dir(), 'test_qris_');

        if ($format === 'jpeg') {
            imagejpeg($im, $tempPath);
            $mime = 'image/jpeg';
        } elseif ($format === 'webp') {
            imagewebp($im, $tempPath);
            $mime = 'image/webp';
        } else {
            imagepng($im, $tempPath);
            $mime = 'image/png';
        }

        imagedestroy($im);

        return new UploadedFile($tempPath, 'qris.'.$format, $mime, null, true);
    }

    it('processes and converts uploaded QRIS image to WebP in qris/ directory (F-13)', function () {
        $processor = app(QrisProcessor::class);
        $file = createQrisImage(500, 'png');

        $path = $processor->process($file);

        expect($path)->toStartWith('qris/')
            ->and($path)->toEndWith('.webp');

        Storage::disk('public')->assertExists($path);
    });

    it('resets all payment fields to 0 or null when event is free according to BR-20', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Webinar Gratis Laravel',
            'category_id' => $category->id,
            'format' => EventFormat::Online->value,
            'audience' => Audience::UmbOnly->value,
            'is_paid' => false,
            // Coba selundupkan data pembayaran
            'price' => 50000,
            'use_unique_code' => true,
            'payment_bank_name' => 'Bank Mandiri',
            'payment_account_number' => '1234567890',
            'payment_account_name' => 'Panitia',
        ]);

        expect($event->is_paid)->toBeFalse()
            ->and($event->price)->toBe(0)
            ->and($event->use_unique_code)->toBeFalse()
            ->and($event->payment_bank_name)->toBeNull()
            ->and($event->payment_account_number)->toBeNull()
            ->and($event->payment_account_name)->toBeNull()
            ->and($event->payment_qris_path)->toBeNull();
    });

    it('requires price between 1000 and 10000000 for paid event (F-13)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // 1. Harga di bawah 1000
        $responseLow = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Workshop Berbayar Murah',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '500',
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '1234567890',
                'payment_account_name' => 'HIMTI',
            ]);

        $responseLow->assertSessionHasErrors(['price']);

        // 2. Harga di atas 10.000.000
        $responseHigh = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Workshop Berbayar Mahal',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '15000000',
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '1234567890',
                'payment_account_name' => 'HIMTI',
            ]);

        $responseHigh->assertSessionHasErrors(['price']);
    });

    it('requires at least bank account or QRIS when event is paid (I5, F-13)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // Berbayar tanpa rekening dan tanpa QRIS
        $response = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Workshop Tanpa Pembayaran',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '25000',
            ]);

        $response->assertSessionHasErrors(['payment_bank_name']);
    });

    it('validates account number length (5-30 digits) and numeric format (F-13)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // 1. Rekening terlalu pendek (< 5 digit)
        $responseShort = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Rekening Pendek',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '25000',
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '1234',
                'payment_account_name' => 'HIMTI',
            ]);

        $responseShort->assertSessionHasErrors(['payment_account_number']);

        // 2. Rekening mengandung huruf / simbol
        $responseAlpha = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Rekening Non-Angka',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '25000',
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '12345ABCDE',
                'payment_account_name' => 'HIMTI',
            ]);

        $responseAlpha->assertSessionHasErrors(['payment_account_number']);
    });

    it('rejects QRIS larger than 2MB or non-image format (F-13)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // QRIS melebihi 2048 KB (2.5 MB)
        $oversizedQris = UploadedFile::fake()->create('big_qris.png', 2500, 'image/png');

        $response = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'QRIS Besar',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'is_paid' => '1',
                'price' => '25000',
                'payment_qris' => $oversizedQris,
            ]);

        $response->assertSessionHasErrors(['payment_qris']);
    });

    it('creates paid event with QRIS and replaces/deletes old QRIS on update (F-13, BR-20)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $firstQris = createQrisImage(400, 'png');

        $createAction = app(CreateEvent::class);
        $event = $createAction->handle($user, $org, [
            'title' => 'Seminar Bisnis Digital',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::Public->value,
            'is_paid' => true,
            'price' => 50000,
            'payment_qris' => $firstQris,
        ]);

        $oldQrisPath = $event->payment_qris_path;
        expect($oldQrisPath)->not->toBeNull();
        Storage::disk('public')->assertExists($oldQrisPath);

        // Ganti dengan QRIS kedua
        $secondQris = createQrisImage(400, 'jpeg');
        $updateAction = app(UpdateEvent::class);
        $updatedEvent = $updateAction->handle($user, $event, [
            'payment_qris' => $secondQris,
        ]);

        $newQrisPath = $updatedEvent->payment_qris_path;
        expect($newQrisPath)->not->toBe($oldQrisPath);

        // File QRIS lama terhapus, QRIS baru ada
        Storage::disk('public')->assertMissing($oldQrisPath);
        Storage::disk('public')->assertExists($newQrisPath);

        // Ubah acara menjadi gratis -> QRIS terhapus (BR-20)
        $freeEvent = $updateAction->handle($user, $updatedEvent, [
            'is_paid' => false,
        ]);

        expect($freeEvent->payment_qris_path)->toBeNull();
        Storage::disk('public')->assertMissing($newQrisPath);
    });

    it('locks is_paid and price when event has active registrations (BR-14)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);

        $event = Event::factory()->for($org)->create([
            'is_paid' => true,
            'price' => 50000,
        ]);

        // Tambahkan pendaftaran aktif (confirmed)
        Registration::factory()->for($event)->create([
            'status' => RegistrationStatus::Confirmed,
        ]);

        $updateAction = app(UpdateEvent::class);

        // 1. Coba ubah is_paid ke gratis
        expect(fn () => $updateAction->handle($user, $event, ['is_paid' => false]))
            ->toThrow(ValidationException::class);

        // 2. Coba ubah price
        expect(fn () => $updateAction->handle($user, $event, ['price' => 75000]))
            ->toThrow(ValidationException::class);
    });
});
