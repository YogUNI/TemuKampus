<?php

use App\Models\Event;
use App\Models\Organization;
use App\Services\ProofStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('proofs');
    $this->storage = new ProofStorage;

    $this->org = Organization::factory()->create();
    $this->event = Event::factory()->create([
        'organization_id' => $this->org->id,
        'price' => 25000,
    ]);
});

test('ProofStorage stores valid JPG proof and returns path and SHA-256 hash', function () {
    $file = UploadedFile::fake()->image('bukti_transfer.jpg', 600, 600)->size(1500); // 1.5 MB

    $result = $this->storage->store($file, $this->event);

    expect($result)->toHaveKeys(['path', 'hash', 'mime', 'size'])
        ->and($result['path'])->toStartWith("{$this->event->id}/")
        ->and($result['path'])->toEndWith('.jpg')
        ->and($result['mime'])->toBe('image/jpeg')
        ->and(strlen($result['hash']))->toBe(64); // SHA-256 hex string length

    expect($this->storage->exists($result['path']))->toBeTrue()
        ->and($this->storage->size($result['path']))->toBeGreaterThan(0);
});

test('ProofStorage stores valid PNG and WebP proofs with correct extensions', function () {
    $pngFile = UploadedFile::fake()->image('transfer.png', 400, 500)->size(800);
    $webpFile = UploadedFile::fake()->image('transfer.webp', 350, 350)->size(500);

    $pngResult = $this->storage->store($pngFile, $this->event);
    $webpResult = $this->storage->store($webpFile, $this->event);

    expect($pngResult['path'])->toEndWith('.png')
        ->and($pngResult['mime'])->toBe('image/png')
        ->and($this->storage->exists($pngResult['path']))->toBeTrue();

    expect($webpResult['path'])->toEndWith('.webp')
        ->and($webpResult['mime'])->toBe('image/webp')
        ->and($this->storage->exists($webpResult['path']))->toBeTrue();
});

test('ProofStorage rejects file exceeding maximum size of 4096 KB', function () {
    $oversizedFile = UploadedFile::fake()->image('bukti_besar.jpg', 800, 800)->size(4097); // 4097 KB > 4096 KB

    expect(fn () => $this->storage->store($oversizedFile, $this->event))
        ->toThrow(ValidationException::class);
});

test('ProofStorage rejects file with dimensions smaller than 300x300', function () {
    $smallWidthFile = UploadedFile::fake()->image('kecil.jpg', 250, 400);
    $smallHeightFile = UploadedFile::fake()->image('kecil2.jpg', 400, 200);

    expect(fn () => $this->storage->store($smallWidthFile, $this->event))
        ->toThrow(ValidationException::class);

    expect(fn () => $this->storage->store($smallHeightFile, $this->event))
        ->toThrow(ValidationException::class);
});

test('ProofStorage rejects non-image or fake extension files', function () {
    // Fake text file disguised as .jpg
    $fakeImage = UploadedFile::fake()->create('malicious.jpg', 500, 'text/plain');

    expect(fn () => $this->storage->store($fakeImage, $this->event))
        ->toThrow(ValidationException::class);
});

test('ProofStorage rejects SVG vector files per security rule', function () {
    $svgFile = UploadedFile::fake()->create('vector.svg', 100, 'image/svg+xml');

    expect(fn () => $this->storage->store($svgFile, $this->event))
        ->toThrow(ValidationException::class);
});

test('ProofStorage delete removes file from private disk and handles non-existent paths gracefully', function () {
    $file = UploadedFile::fake()->image('bukti.jpg', 500, 500)->size(300);
    $stored = $this->storage->store($file, $this->event);

    expect($this->storage->exists($stored['path']))->toBeTrue();

    $deleted = $this->storage->delete($stored['path']);
    expect($deleted)->toBeTrue()
        ->and($this->storage->exists($stored['path']))->toBeFalse();

    // Calling delete on already deleted or null path returns false without throwing
    expect($this->storage->delete($stored['path']))->toBeFalse()
        ->and($this->storage->delete(null))->toBeFalse()
        ->and($this->storage->delete(''))->toBeFalse();
});

test('ProofStorage response provides stream with strict security headers', function () {
    $file = UploadedFile::fake()->image('bukti.jpg', 500, 500)->size(300);
    $stored = $this->storage->store($file, $this->event);

    $response = $this->storage->response($stored['path']);

    expect($response->headers->get('Content-Disposition'))->toContain('inline')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('private');
});

test('ProofStorage response aborts with 404 when file does not exist', function () {
    expect(fn () => $this->storage->response('nonexistent/path.jpg'))
        ->toThrow(NotFoundHttpException::class);
});
