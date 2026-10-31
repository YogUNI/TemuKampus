<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Step 9.2: Authorized Proof Route for Organizers (F-25, Arch §12)', function () {

    if (! function_exists('createProofTestOrg')) {
        /**
         * Helper membuat organisasi dan panitia.
         *
         * @return array{user: User, organization: Organization}
         */
        function createProofTestOrg(string $name = 'Himpunan Mahasiswa Informatika'): array
        {
            $org = Organization::factory()->create([
                'status' => OrganizationStatus::Active,
                'name' => $name,
            ]);

            $user = User::factory()->umb()->admin()->create();

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'role' => OrganizationRole::Owner,
            ]);

            return ['user' => $user, 'organization' => $org];
        }
    }

    beforeEach(function () {
        Storage::fake('proofs');
        $this->storage = new ProofStorage;
    });

    // =========================================================================
    // 1. Otorisasi & Pencegahan IDOR
    // =========================================================================

    it('redirects guest to login page when accessing organizer proof route', function () {
        $registration = Registration::factory()->withProof()->create();

        $this->get(route('organizer.registrations.proof', $registration))
            ->assertRedirect(route('login'));
    });

    it('blocks regular users without admin or superadmin role with 403 Forbidden', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $regularUser = User::factory()->umb()->create(['role' => Role::User]);

        $file = UploadedFile::fake()->image('bukti.jpg', 600, 600);
        $stored = $this->storage->store($file, $event);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $regularUser->id,
            'payment_proof_path' => $stored['path'],
        ]);

        // Pengguna biasa dilarang mengakses rute area /panitia meskipun dia adalah pemilik registrasi
        $this->actingAs($regularUser)
            ->get(route('organizer.registrations.proof', $registration))
            ->assertForbidden();
    });

    it('blocks panitia from another organization with 403 Forbidden (IDOR isolation)', function () {
        ['user' => $panitiaA, 'organization' => $orgA] = createProofTestOrg('Org A');
        ['user' => $panitiaB, 'organization' => $orgB] = createProofTestOrg('Org B');

        $eventA = Event::factory()->published()->for($orgA)->create();

        $file = UploadedFile::fake()->image('bukti.jpg', 600, 600);
        $stored = $this->storage->store($file, $eventA);

        $registrationA = Registration::factory()->pending()->create([
            'event_id' => $eventA->id,
            'payment_proof_path' => $stored['path'],
        ]);

        // Panitia B tidak boleh mengintip bukti bayar acara Org A
        $this->actingAs($panitiaB)
            ->get(route('organizer.registrations.proof', $registrationA))
            ->assertForbidden();
    });

    it('blocks suspended panitia and redirects to login with suspension notice', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $file = UploadedFile::fake()->image('bukti.jpg', 600, 600);
        $stored = $this->storage->store($file, $event);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $stored['path'],
        ]);

        $panitia->forceFill([
            'status' => UserStatus::Suspended->value,
            'suspended_at' => now(),
            'suspended_reason' => 'Pelanggaran aturan kepanitiaan',
        ])->save();

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.proof', $registration))
            ->assertRedirect(route('login'));
    });

    // =========================================================================
    // 2. Akses Berhasil & Streaming Response
    // =========================================================================

    it('allows panitia of the event organization to stream the payment proof', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $file = UploadedFile::fake()->image('bukti_transfer.jpg', 600, 600);
        $stored = $this->storage->store($file, $event);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $stored['path'],
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.proof', $registration));

        $response->assertOk();
    });

    it('allows superadmin to stream payment proof of any event', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $superadmin = User::factory()->umb()->superadmin()->create();
        $event = Event::factory()->published()->for($org)->create();

        $file = UploadedFile::fake()->image('bukti_transfer.jpg', 600, 600);
        $stored = $this->storage->store($file, $event);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $stored['path'],
        ]);

        $response = $this->actingAs($superadmin)
            ->get(route('organizer.registrations.proof', $registration));

        $response->assertOk();
    });

    // =========================================================================
    // 3. Verifikasi Header Keamanan (Arch §12)
    // =========================================================================

    it('returns strict security headers on streamed proof response', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $file = UploadedFile::fake()->image('bukti_transfer.jpg', 600, 600);
        $stored = $this->storage->store($file, $event);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $stored['path'],
        ]);

        $response = $this->actingAs($panitia)
            ->get(route('organizer.registrations.proof', $registration));

        $response->assertOk();

        // 1. Content-Disposition: inline
        $response->assertHeader('Content-Disposition', 'inline');

        // 2. X-Content-Type-Options: nosniff
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        // 3. Cache-Control: private
        $cacheControl = (string) $response->headers->get('Cache-Control');
        expect($cacheControl)->toContain('private');

        // 4. Content-Type: image/jpeg
        $contentType = (string) $response->headers->get('Content-Type');
        expect($contentType)->toContain('image/jpeg');
    });

    it('streams PNG and WebP proofs with correct content types', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $pngFile = UploadedFile::fake()->image('struk.png', 500, 500);
        $webpFile = UploadedFile::fake()->image('struk.webp', 500, 500);

        $storedPng = $this->storage->store($pngFile, $event);
        $storedWebp = $this->storage->store($webpFile, $event);

        $regPng = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $storedPng['path'],
        ]);

        $regWebp = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => $storedWebp['path'],
        ]);

        // PNG test
        $resPng = $this->actingAs($panitia)->get(route('organizer.registrations.proof', $regPng));
        $resPng->assertOk();
        expect((string) $resPng->headers->get('Content-Type'))->toContain('image/png');

        // WebP test
        $resWebp = $this->actingAs($panitia)->get(route('organizer.registrations.proof', $regWebp));
        $resWebp->assertOk();
        expect((string) $resWebp->headers->get('Content-Type'))->toContain('image/webp');
    });

    // =========================================================================
    // 4. Penanganan 404 Not Found
    // =========================================================================

    it('returns 404 Not Found when registration has no payment proof path', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'payment_proof_path' => null,
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.proof', $registration))
            ->assertNotFound();
    });

    it('returns 404 Not Found when proof file is missing from disk', function () {
        ['user' => $panitia, 'organization' => $org] = createProofTestOrg();
        $event = Event::factory()->published()->for($org)->create();

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'payment_proof_path' => "{$event->id}/berkas_yang_tidak_ada.jpg",
        ]);

        $this->actingAs($panitia)
            ->get(route('organizer.registrations.proof', $registration))
            ->assertNotFound();
    });

});
