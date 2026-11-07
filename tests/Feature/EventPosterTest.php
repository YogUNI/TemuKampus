<?php

use App\Actions\Events\CreateEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\PosterVariant;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\PosterProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

describe('Sub-step 6.4: Event Poster validation, processing, and variants (F-11, ARCHITECTURE §12)', function () {

    beforeEach(function () {
        Storage::fake('public');
    });

    /**
     * Helper membuat UploadedFile gambar sungguhan via GD
     */
    if (! function_exists('createRealImage')) {
        function createRealImage(int $width, int $height, string $format = 'jpeg', string $name = 'poster.jpg'): UploadedFile
        {
            $im = imagecreatetruecolor($width, $height);
            $bg = imagecolorallocate($im, 36, 71, 245); // cobalt
            imagefilledrectangle($im, 0, 0, $width, $height, (int) $bg);

            $tempPath = tempnam(sys_get_temp_dir(), 'test_img_');

            if ($format === 'png') {
                imagepng($im, $tempPath);
                $mime = 'image/png';
            } elseif ($format === 'webp') {
                imagewebp($im, $tempPath);
                $mime = 'image/webp';
            } else {
                imagejpeg($im, $tempPath, 90);
                $mime = 'image/jpeg';
            }

            imagedestroy($im);

            return new UploadedFile($tempPath, $name, $mime, null, true);
        }
    }

    it('processes valid uploaded image into WebP main file and variants 800 and 1200 (F-11)', function () {
        $processor = app(PosterProcessor::class);

        // Buat gambar 1600x2000 (rasio 4:5, melebihi 1200px)
        $file = createRealImage(1600, 2000, 'jpeg', 'sample-poster.jpg');

        $mainPath = $processor->process($file);

        expect($mainPath)->toEndWith('.webp')
            ->and($mainPath)->toStartWith('posters/'.date('Y').'/');

        // Pastikan varian utama dan varian _800 serta _1200 tersimpan di disk public
        $path800 = preg_replace('/\.webp$/i', '_800.webp', $mainPath);
        $path1200 = preg_replace('/\.webp$/i', '_1200.webp', $mainPath);

        Storage::disk('public')->assertExists($mainPath);
        Storage::disk('public')->assertExists($path800);
        Storage::disk('public')->assertExists($path1200);

        // Verifikasi dimensi varian pada disk
        $disk = Storage::disk('public');
        $img800 = imagecreatefromstring((string) $disk->get($path800));
        $img1200 = imagecreatefromstring((string) $disk->get($path1200));

        expect(imagesx($img800))->toBe(800)
            ->and(imagesy($img800))->toBe(1000) // 2000 * (800 / 1600)
            ->and(imagesx($img1200))->toBe(1200)
            ->and(imagesy($img1200))->toBe(1500); // 2000 * (1200 / 1600)

        imagedestroy($img800);
        imagedestroy($img1200);
    });

    it('creates draft event with poster via CreateEvent action (F-10, F-11)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $poster = createRealImage(1080, 1350, 'png', 'poster.png');

        $action = app(CreateEvent::class);
        $event = $action->handle($user, $org, [
            'title' => 'Festival Budaya UMB 2026',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'poster' => $poster,
            'is_paid' => false,
        ]);

        expect($event->poster_path)->not->toBeNull()
            ->and($event->poster_path)->toEndWith('.webp');

        Storage::disk('public')->assertExists($event->poster_path);
        Storage::disk('public')->assertExists(preg_replace('/\.webp$/i', '_800.webp', $event->poster_path));
        Storage::disk('public')->assertExists(preg_replace('/\.webp$/i', '_1200.webp', $event->poster_path));

        expect($event->posterAlt())->toBe('Poster Festival Budaya UMB 2026');
        expect($event->posterUrl())->not->toBeNull();
        expect($event->posterSrcset())->toContain('800w');
    });

    it('deletes old poster variants when event poster is replaced (F-11 edge case)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $firstPoster = createRealImage(1080, 1350, 'jpeg', 'first.jpg');
        $createAction = app(CreateEvent::class);
        $event = $createAction->handle($user, $org, [
            'title' => 'Seminar Teknologi AI',
            'category_id' => $category->id,
            'format' => EventFormat::Online->value,
            'audience' => Audience::Public->value,
            'poster' => $firstPoster,
            'is_paid' => false,
        ]);

        $oldPosterPath = $event->poster_path;
        $oldPath800 = preg_replace('/\.webp$/i', '_800.webp', $oldPosterPath);
        $oldPath1200 = preg_replace('/\.webp$/i', '_1200.webp', $oldPosterPath);

        Storage::disk('public')->assertExists($oldPosterPath);

        // Ganti dengan poster kedua
        $secondPoster = createRealImage(800, 1000, 'webp', 'second.webp');
        $updateAction = app(UpdateEvent::class);
        $updatedEvent = $updateAction->handle($user, $event, [
            'poster' => $secondPoster,
        ]);

        $newPosterPath = $updatedEvent->poster_path;

        expect($newPosterPath)->not->toBe($oldPosterPath);

        // File lama terhapus dari disk
        Storage::disk('public')->assertMissing($oldPosterPath);
        Storage::disk('public')->assertMissing($oldPath800);
        Storage::disk('public')->assertMissing($oldPath1200);

        // File baru ada
        Storage::disk('public')->assertExists($newPosterPath);
    });

    it('deletes poster variants when remove_poster is requested (F-11)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $poster = createRealImage(1080, 1350, 'jpeg', 'initial.jpg');
        $createAction = app(CreateEvent::class);
        $event = $createAction->handle($user, $org, [
            'title' => 'Lomba Coding Kampus',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'poster' => $poster,
            'is_paid' => false,
        ]);

        $oldPosterPath = $event->poster_path;
        Storage::disk('public')->assertExists($oldPosterPath);

        $updateAction = app(UpdateEvent::class);
        $updatedEvent = $updateAction->handle($user, $event, [
            'remove_poster' => true,
        ]);

        expect($updatedEvent->poster_path)->toBeNull();
        Storage::disk('public')->assertMissing($oldPosterPath);
    });

    it('rejects poster smaller than minimum dimension 600x750 via HTTP endpoint (F-11)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // 400x500 di bawah 600x750
        $smallFile = createRealImage(400, 500, 'jpeg', 'too-small.jpg');

        $response = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Acara Dimensi Kecil',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'poster' => $smallFile,
                'is_paid' => '0',
            ]);

        $response->assertSessionHasErrors(['poster']);
    });

    it('rejects poster larger than 3MB via HTTP endpoint (F-11, ARCHITECTURE §12)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // Buat file palsu melebihi 3072 KB (misal 3500 KB)
        $oversized = UploadedFile::fake()->create('big_poster.jpg', 3500, 'image/jpeg');

        $response = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Acara File Besar',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'poster' => $oversized,
                'is_paid' => '0',
            ]);

        $response->assertSessionHasErrors(['poster']);
    });

    it('rejects SVG files (F-11, ARCHITECTURE §12)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        $svgFile = UploadedFile::fake()->create('vector.svg', 100, 'image/svg+xml');

        $response = $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id])
            ->post('/panitia/acara/buat', [
                'title' => 'Acara Gambar SVG',
                'category_id' => $category->id,
                'format' => EventFormat::Offline->value,
                'audience' => Audience::UmbOnly->value,
                'poster' => $svgFile,
                'is_paid' => '0',
            ]);

        $response->assertSessionHasErrors(['poster']);
    });

    it('rejects corrupted image with specific error message and preserves old poster (F-11 edge case)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $user = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        $category = Category::factory()->create();

        // 1. Buat event dengan poster valid awal
        $validPoster = createRealImage(800, 1000, 'jpeg', 'initial.jpg');
        $event = app(CreateEvent::class)->handle($user, $org, [
            'title' => 'Acara Gambar Rusak',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'poster' => $validPoster,
            'is_paid' => false,
        ]);

        $initialPosterPath = $event->poster_path;
        expect($initialPosterPath)->not->toBeNull();

        // 2. Buat file rusak (bukan header gambar yang valid)
        $corruptedFile = UploadedFile::fake()->createWithContent('corrupt.jpg', 'invalid-corrupt-data-content-string-bytes');

        $updateAction = app(UpdateEvent::class);

        try {
            $updateAction->handle($user, $event, [
                'poster' => $corruptedFile,
            ]);
            $this->fail('Harusnya melemparkan ValidationException');
        } catch (ValidationException $e) {
            expect($e->errors()['poster'][0])->toBe('Gambar tidak bisa diproses. Coba file lain.');
        }

        // Poster lama tetap ada dan utuh di database & disk
        $event->refresh();
        expect($event->poster_path)->toBe($initialPosterPath);
        Storage::disk('public')->assertExists($initialPosterPath);
    });

    it('returns fallback SVG url and logs warning when poster file is missing from disk (E-21)', function () {
        Log::spy();

        $event = Event::factory()->make([
            'id' => 999,
            'title' => 'Acara File Hilang',
            'poster_path' => 'posters/2026/missing_non_existent.webp',
        ]);

        // File sengaja tidak ada di disk public
        $url = $event->posterUrl();

        expect($url)->toContain('poster-fallback.svg');

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn ($message) => str_contains((string) $message, 'tidak ditemukan di disk'));
    });
});

describe('Varian poster 4:5 lintas platform (mobile + web)', function () {

    beforeEach(function () {
        Storage::fake('public');
    });

    /**
     * Baca dimensi berkas varian dari disk public.
     *
     * @return array{0: int, 1: int}
     */
    $variantSize = function (string $mainPath, int $width): array {
        $path = preg_replace('/\.webp$/i', "_{$width}.webp", $mainPath);
        $binary = (string) Storage::disk('public')->get($path);
        $image = imagecreatefromstring($binary);

        $size = [imagesx($image), imagesy($image)];
        imagedestroy($image);

        return $size;
    };

    it('menurunkan varian 1200/800/600/240 dari master 4:5 tanpa crop', function () use ($variantSize) {
        $processor = app(PosterProcessor::class);

        // 1080x1350 = keluaran cropper panitia (4:5)
        $mainPath = $processor->process(createRealImage(1080, 1350, 'jpeg', 'master.jpg'));

        $disk = Storage::disk('public');

        foreach (PosterVariant::widths() as $width) {
            $disk->assertExists(preg_replace('/\.webp$/i', "_{$width}.webp", $mainPath));
        }

        // Tidak pernah memperbesar di atas resolusi asli (1080 < 1200).
        expect($variantSize($mainPath, 1200))->toBe([1080, 1350])
            ->and($variantSize($mainPath, 800))->toBe([800, 1000])
            ->and($variantSize($mainPath, 600))->toBe([600, 750])
            ->and($variantSize($mainPath, 240))->toBe([240, 300]);
    });

    it('menormalkan poster non-4:5 menjadi 4:5 lewat center-crop', function () use ($variantSize) {
        $processor = app(PosterProcessor::class);

        // 1600x900 (16:9) — seolah-olah unggahan melewati cropper.
        $mainPath = $processor->process(createRealImage(1600, 900, 'jpeg', 'landscape.jpg'));

        // 900 * 0.8 = 720 -> master menjadi 720x900 (4:5)
        expect($variantSize($mainPath, 1200))->toBe([720, 900])
            ->and($variantSize($mainPath, 600))->toBe([600, 750])
            ->and($variantSize($mainPath, 240))->toBe([240, 300]);

        [$width, $height] = $variantSize($mainPath, 600);

        expect($width / $height)->toEqualWithDelta(PosterProcessor::MASTER_RATIO, 0.01);
    });

    it('menyediakan URL kartu, thumbnail, dan srcset lengkap untuk klien mobile', function () {
        $processor = app(PosterProcessor::class);
        $event = Event::factory()->make([
            'title' => 'Workshop UI/UX',
            'poster_path' => $processor->process(createRealImage(1080, 1350, 'jpeg', 'card.jpg')),
        ]);

        expect($event->posterCardUrl())->not->toBeNull()
            ->and($event->posterThumbUrl())->not->toBeNull()
            ->and($event->posterVariants())->toHaveKeys(['hero', 'medium', 'card', 'thumb'])
            ->and($event->posterSrcset())
            ->toContain('240w')
            ->toContain('600w')
            ->toContain('800w')
            ->toContain('1200w');
    });

    it('menghapus semua varian saat poster diganti', function () {
        $processor = app(PosterProcessor::class);

        $firstPath = $processor->process(createRealImage(1080, 1350, 'jpeg', 'first.jpg'));
        $processor->deleteVariants($firstPath);

        $disk = Storage::disk('public');
        $disk->assertMissing($firstPath);

        foreach (PosterVariant::widths() as $width) {
            $disk->assertMissing(preg_replace('/\.webp$/i', "_{$width}.webp", $firstPath));
        }
    });
    it('membuat ulang varian yang hilang tanpa mengubah path master', function () use ($variantSize) {
        $processor = app(PosterProcessor::class);
        $mainPath = $processor->process(createRealImage(1080, 1350, 'jpeg', 'legacy.jpg'));

        $disk = Storage::disk('public');
        $path600 = preg_replace('/\.webp$/i', '_600.webp', $mainPath);
        $path240 = preg_replace('/\.webp$/i', '_240.webp', $mainPath);

        // Simulasikan poster lama: hanya ada _800/_1200.
        $disk->delete([$path600, $path240]);
        $disk->assertMissing($path600);
        $disk->assertMissing($path240);

        expect($processor->generateVariantsFor($mainPath))->toBeTrue();

        $disk->assertExists($mainPath);
        $disk->assertExists($path600);
        $disk->assertExists($path240);
        expect($variantSize($mainPath, 600))->toBe([600, 750])
            ->and($variantSize($mainPath, 240))->toBe([240, 300]);
    });

    it('perintah posters:variants membackfill varian untuk acara lama', function () {
        $processor = app(PosterProcessor::class);
        $mainPath = $processor->process(createRealImage(1080, 1350, 'jpeg', 'legacy-event.jpg'));

        Event::factory()->create([
            'title' => 'Acara Lama Tanpa Varian Mobile',
            'poster_path' => $mainPath,
        ]);

        $disk = Storage::disk('public');
        $path600 = preg_replace('/\.webp$/i', '_600.webp', $mainPath);
        $disk->delete([$path600, preg_replace('/\.webp$/i', '_240.webp', $mainPath)]);

        $this->artisan('posters:variants')->assertSuccessful();

        $disk->assertExists($path600);
        $disk->assertExists(preg_replace('/\.webp$/i', '_240.webp', $mainPath));
    });
});
