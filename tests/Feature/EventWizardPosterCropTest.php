<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

if (! function_exists('createCropTestOrganizerWithOrg')) {
    function createCropTestOrganizerWithOrg(?Organization $organization = null): array
    {
        $organization ??= Organization::factory()->create(['name' => 'HIMA TI']);
        $user = User::factory()->admin()->create();

        OrganizationMember::factory()->owner()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
        ]);

        return [$user, $organization];
    }
}

it('renders interactive 4:5 poster crop modal and preview controls in the wizard', function () {
    [$user, $organization] = createCropTestOrganizerWithOrg();

    $this->withoutVite();

    $response = $this->actingAs($user)
        ->get('/panitia/acara/buat');

    $response->assertOk()
        ->assertSee('Sesuaikan Ukuran Poster')
        ->assertSee('x-ref="cropViewport"', false)
        ->assertSee('Tingkat Zoom')
        ->assertSee('Pusatkan')
        ->assertSee('Gunakan Poster')
        ->assertSee('4:5 (1080×1350)')
        ->assertSee('Sesuaikan Potongan (4:5)');
});

it('successfully saves event draft with cropped 1080x1350 poster', function () {
    [$user, $organization] = createCropTestOrganizerWithOrg();
    $category = Category::factory()->create();

    // 1080x1350 adalah dimensi ekspor canvas cropper 4:5
    $croppedImage = UploadedFile::fake()->image('poster-cropped.jpg', 1080, 1350);

    $response = $this->actingAs($user)
        ->withSession(['active_organization_id' => $organization->id])
        ->post('/panitia/acara/buat', [
            'title' => 'Workshop UI/UX Desain Modern',
            'category_id' => $category->id,
            'format' => EventFormat::Offline->value,
            'audience' => Audience::UmbOnly->value,
            'poster' => $croppedImage,
            'is_paid' => '0',
        ]);

    $response->assertSessionHasNoErrors();

    $event = Event::where('title', 'Workshop UI/UX Desain Modern')->first();
    expect($event)->not->toBeNull()
        ->and($event->poster_path)->not->toBeNull();

    Storage::disk('public')->assertExists($event->poster_path);
});
