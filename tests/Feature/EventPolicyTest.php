<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('Sub-step 6.1 EventPolicy + Test Akses Lintas Organisasi / IDOR (Arch §11, BR-13, BR-14, BR-15, BR-28)', function () {

    it('allows guest to view visible published event, but denies draft or hidden events', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $visibleEvent = Event::factory()->published()->for($org)->create(['hidden_at' => null]);
        $draftEvent = Event::factory()->draft()->for($org)->create();
        $hiddenEvent = Event::factory()->hidden()->for($org)->create();

        // 1. Guest: bisa lihat event visible
        expect(Gate::forUser(null)->allows('view', $visibleEvent))->toBeTrue()
            // Guest tidak bisa lihat draft
            ->and(Gate::forUser(null)->allows('view', $draftEvent))->toBeFalse()
            // Guest tidak bisa lihat hidden
            ->and(Gate::forUser(null)->allows('view', $hiddenEvent))->toBeFalse();
    });

    it('denies public from viewing events belonging to suspended organization', function () {
        $suspendedOrg = Organization::factory()->suspended()->create();
        $event = Event::factory()->published()->for($suspendedOrg)->create();

        $regularUser = User::factory()->umb()->create();

        // Publik/tamu ditolak
        expect(Gate::forUser(null)->allows('view', $event))->toBeFalse()
            ->and(Gate::forUser($regularUser)->allows('view', $event))->toBeFalse();

        // Superadmin tetap boleh
        $superadmin = User::factory()->superadmin()->create();
        expect(Gate::forUser($superadmin)->allows('view', $event))->toBeTrue();
    });

    it('allows organization member and superadmin to view their draft or hidden events, but denies other org admins (IDOR guard)', function () {
        $orgA = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $orgB = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $adminA = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgA->id, 'user_id' => $adminA->id, 'role' => OrganizationRole::Owner]);

        $adminB = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgB->id, 'user_id' => $adminB->id, 'role' => OrganizationRole::Owner]);

        $draftA = Event::factory()->draft()->for($orgA)->create();
        $hiddenA = Event::factory()->hidden()->for($orgA)->create();

        // Anggota org A bisa lihat draft & hidden milik org A
        expect($adminA->can('view', $draftA))->toBeTrue()
            ->and($adminA->can('view', $hiddenA))->toBeTrue();

        // IDOR GUARD: Admin org B DITOLAK melihat draft & hidden milik org A
        expect($adminB->can('view', $draftA))->toBeFalse()
            ->and($adminB->can('view', $hiddenA))->toBeFalse();
    });

    it('allows confirmed participant to view cancelled event, but denies non-participants', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $cancelledEvent = Event::factory()->cancelled()->for($org)->create();

        $confirmedUser = User::factory()->umb()->create();
        Registration::factory()->confirmed()->for($cancelledEvent)->for($confirmedUser)->create();

        $stranger = User::factory()->umb()->create();

        // Peserta confirmed boleh melihat halaman event dibatalkan
        expect($confirmedUser->can('view', $cancelledEvent))->toBeTrue();

        // Pengguna luar yang tidak terdaftar ditolak
        expect($stranger->can('view', $cancelledEvent))->toBeFalse();
    });

    it('authorizes event creation only for admins of active organizations and superadmins', function () {
        $activeOrg = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $suspendedOrg = Organization::factory()->suspended()->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $activeOrg->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $adminSuspendedOrg = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $suspendedOrg->id, 'user_id' => $adminSuspendedOrg->id, 'role' => OrganizationRole::Owner]);

        $regularUser = User::factory()->umb()->create(['role' => Role::User]);
        $superadmin = User::factory()->superadmin()->create();

        // Admin org aktif -> boleh
        expect($admin->can('create', [Event::class, $activeOrg]))->toBeTrue();

        // Admin org suspended -> ditolak
        expect($adminSuspendedOrg->can('create', [Event::class, $suspendedOrg]))->toBeFalse();

        // User biasa -> ditolak
        expect($regularUser->can('create', [Event::class, $activeOrg]))->toBeFalse();

        // Superadmin -> boleh
        expect($superadmin->can('create', [Event::class, $activeOrg]))->toBeTrue();
    });

    it('enforces IDOR protection on update: allows only event org members, forbids other org admins (Arch §11)', function () {
        $orgA = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $orgB = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $adminA = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgA->id, 'user_id' => $adminA->id, 'role' => OrganizationRole::Staff]);

        $adminB = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgB->id, 'user_id' => $adminB->id, 'role' => OrganizationRole::Owner]);

        $eventA = Event::factory()->published()->for($orgA)->create();

        // Admin A (anggota org A) boleh update
        expect($adminA->can('update', $eventA))->toBeTrue();

        // IDOR GUARD: Admin B (anggota org B) DITOLAK update event org A
        expect($adminB->can('update', $eventA))->toBeFalse();

        // Superadmin boleh
        $superadmin = User::factory()->superadmin()->create();
        expect($superadmin->can('update', $eventA))->toBeTrue();
    });

    it('locks edit and publish actions for committee when event is hidden by superadmin (BR-15)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $hiddenEvent = Event::factory()->hidden()->for($org)->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $superadmin = User::factory()->superadmin()->create();

        // Panitia DITOLAK mengubah atau publish event yang di-hide superadmin
        expect($admin->can('update', $hiddenEvent))->toBeFalse()
            ->and($admin->can('publish', $hiddenEvent))->toBeFalse();

        // Superadmin tetap boleh
        expect($superadmin->can('update', $hiddenEvent))->toBeTrue();
    });

    it('enforces BR-28: unpublish is allowed only when event has 0 active registrations', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $eventNoRegs = Event::factory()->published()->for($org)->create();
        $eventWithRegs = Event::factory()->published()->for($org)->create();

        // Tambah registrasi aktif ke $eventWithRegs
        Registration::factory()->confirmed()->for($eventWithRegs)->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        // Event tanpa pendaftaran: boleh unpublish kembali ke draft
        expect($admin->can('unpublish', $eventNoRegs))->toBeTrue();

        // Event dengan pendaftaran aktif: DITOLAK unpublish (BR-28)
        expect($admin->can('unpublish', $eventWithRegs))->toBeFalse();
    });

    it('enforces deletion rule: only draft events with 0 registrations can be deleted (FR-EVT-008, F-14)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $cleanDraft = Event::factory()->draft()->for($org)->create();
        $publishedEvent = Event::factory()->published()->for($org)->create();
        $draftWithRegs = Event::factory()->draft()->for($org)->create();

        Registration::factory()->pending()->for($draftWithRegs)->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        // Draft bersih: boleh dihapus
        expect($admin->can('delete', $cleanDraft))->toBeTrue();

        // Event published: tidak boleh dihapus (harus dibatalkan)
        expect($admin->can('delete', $publishedEvent))->toBeFalse();

        // Draft yang ada registrasi: tidak boleh dihapus
        expect($admin->can('delete', $draftWithRegs))->toBeFalse();
    });

    it('enforces IDOR protection on registrants list and export sheet (F-24)', function () {
        $orgA = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $orgB = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $adminA = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgA->id, 'user_id' => $adminA->id, 'role' => OrganizationRole::Owner]);

        $adminB = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgB->id, 'user_id' => $adminB->id, 'role' => OrganizationRole::Staff]);

        $eventA = Event::factory()->published()->for($orgA)->create();

        // Admin A boleh lihat pendaftar & ekspor sheet org A
        expect($adminA->can('viewRegistrants', $eventA))->toBeTrue()
            ->and($adminA->can('exportSheet', $eventA))->toBeTrue();

        // IDOR GUARD: Admin B DITOLAK melihat pendaftar atau ekspor sheet org A
        expect($adminB->can('viewRegistrants', $eventA))->toBeFalse()
            ->and($adminB->can('exportSheet', $eventA))->toBeFalse();
    });

    it('restricts hide and unhide actions strictly to superadmins', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $event = Event::factory()->published()->for($org)->create(['hidden_at' => null]);
        $hiddenEvent = Event::factory()->hidden()->for($org)->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $superadmin = User::factory()->superadmin()->create();

        // Panitia DITOLAK hide / unhide
        expect($admin->can('hide', $event))->toBeFalse()
            ->and($admin->can('unhide', $hiddenEvent))->toBeFalse();

        // Superadmin BISA hide / unhide
        expect($superadmin->can('hide', $event))->toBeTrue()
            ->and($superadmin->can('unhide', $hiddenEvent))->toBeTrue();
    });

    it('protects sensitive links (wa_group_link & online_url) according to BR-13', function () {
        $orgA = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $orgB = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $adminA = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgA->id, 'user_id' => $adminA->id, 'role' => OrganizationRole::Owner]);

        $adminB = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $orgB->id, 'user_id' => $adminB->id, 'role' => OrganizationRole::Owner]);

        $eventA = Event::factory()->published()->for($orgA)->create([
            'online_url' => 'https://zoom.us/j/123456789',
            'wa_group_link' => 'https://chat.whatsapp.com/sample',
        ]);

        $confirmedParticipant = User::factory()->umb()->create();
        Registration::factory()->confirmed()->for($eventA)->for($confirmedParticipant)->create();

        $pendingParticipant = User::factory()->umb()->create();
        Registration::factory()->pending()->for($eventA)->for($pendingParticipant)->create();

        $superadmin = User::factory()->superadmin()->create();

        // 1. Pemilik pendaftaran confirmed -> BISA lihat
        expect($confirmedParticipant->can('viewSensitiveDetails', $eventA))->toBeTrue();

        // 2. Peserta pending/belum verified -> DITOLAK
        expect($pendingParticipant->can('viewSensitiveDetails', $eventA))->toBeFalse();

        // 3. Panitia org pemilik acara -> BISA lihat
        expect($adminA->can('viewSensitiveDetails', $eventA))->toBeTrue();

        // 4. IDOR GUARD: Panitia org lain -> DITOLAK
        expect($adminB->can('viewSensitiveDetails', $eventA))->toBeFalse();

        // 5. Superadmin -> BISA lihat
        expect($superadmin->can('viewSensitiveDetails', $eventA))->toBeTrue();
    });

    it('validates global gates access-organizer-area and access-admin-area', function () {
        $activeOrg = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $adminWithOrg = User::factory()->umb()->admin()->create();
        OrganizationMember::create(['organization_id' => $activeOrg->id, 'user_id' => $adminWithOrg->id, 'role' => OrganizationRole::Owner]);

        $adminWithoutOrg = User::factory()->umb()->admin()->create();
        $regularUser = User::factory()->umb()->create(['role' => Role::User]);
        $superadmin = User::factory()->superadmin()->create();

        // access-organizer-area
        expect(Gate::forUser($adminWithOrg)->allows('access-organizer-area'))->toBeTrue()
            ->and(Gate::forUser($superadmin)->allows('access-organizer-area'))->toBeTrue()
            ->and(Gate::forUser($adminWithoutOrg)->allows('access-organizer-area'))->toBeFalse()
            ->and(Gate::forUser($regularUser)->allows('access-organizer-area'))->toBeFalse();

        // access-admin-area
        expect(Gate::forUser($superadmin)->allows('access-admin-area'))->toBeTrue()
            ->and(Gate::forUser($adminWithOrg)->allows('access-admin-area'))->toBeFalse()
            ->and(Gate::forUser($regularUser)->allows('access-admin-area'))->toBeFalse();
    });

});
