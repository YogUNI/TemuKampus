<?php

use App\Actions\Registration\ApproveRegistration;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

/**
 * Lonceng notifikasi aplikasi.
 *
 * Sumber datanya tabel `notifications` yang juga dipakai email/web; tes ini
 * memastikan payload dari kelas notifikasi nyata terbaca aplikasi, bukan
 * notifikasi karangan.
 */
function notifHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

function notifUser(): User
{
    return User::factory()->umb()->create(['email_verified_at' => now()]);
}

describe('GET /api/v1/notifications', function () {

    it('mengirim notifikasi milik pengguna beserta jumlah belum dibaca', function () {
        $me = notifUser();
        $other = notifUser();

        $me->notify(new App\Notifications\RegistrationSubmittedNotification(
            Registration::factory()->pending()->create([
                'event_id' => Event::factory()->published()->create([
                    'organization_id' => Organization::factory()->create(['status' => OrganizationStatus::Active])->id,
                ])->id,
                'user_id' => $me->id,
            ]),
            Event::query()->first(),
        ));

        $other->notify(new App\Notifications\UserSuspendedNotification('alasan lain'));

        $response = $this->withHeaders(notifHeaders($me))
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 1);

        expect($response->json('data'))->toHaveCount(1);
        expect($response->json('data.0.category'))->toBe('registration');
        expect($response->json('data.0.title'))->toBe('Pendaftaran diterima');
        expect($response->json('data.0.is_read'))->toBeFalse();
        expect($response->json('data.0.action.route'))->toStartWith('/tickets/');
    });

    it('menyaring hanya yang belum dibaca', function () {
        $me = notifUser();
        $me->notify(new App\Notifications\UserSuspendedNotification('pertama'));
        $me->notify(new App\Notifications\UserSuspendedNotification('kedua'));

        $me->notifications()->first()->markAsRead();

        $this->withHeaders(notifHeaders($me))
            ->getJson('/api/v1/notifications?filter=unread')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('unread_count', 1);
    });

    it('menolak permintaan tanpa token', function () {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
    });
});

describe('POST /api/v1/notifications/{id}/read', function () {

    it('menandai satu notifikasi sudah dibaca', function () {
        $me = notifUser();
        $me->notify(new App\Notifications\UserSuspendedNotification('alasan'));
        $id = $me->notifications()->first()->id;

        $this->withHeaders(notifHeaders($me))
            ->postJson('/api/v1/notifications/'.$id.'/read')
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('data.unread_count', 0);

        expect($me->notifications()->first()->read_at)->not->toBeNull();
    });

    it('404 untuk notifikasi milik pengguna lain', function () {
        $me = notifUser();
        $other = notifUser();
        $other->notify(new App\Notifications\UserSuspendedNotification('rahasia'));
        $id = $other->notifications()->first()->id;

        $this->withHeaders(notifHeaders($me))
            ->postJson('/api/v1/notifications/'.$id.'/read')
            ->assertNotFound();
    });
});

describe('POST /api/v1/notifications/read-all', function () {

    it('menandai semua notifikasi sudah dibaca', function () {
        $me = notifUser();
        $me->notify(new App\Notifications\UserSuspendedNotification('satu'));
        $me->notify(new App\Notifications\UserSuspendedNotification('dua'));

        $this->withHeaders(notifHeaders($me))
            ->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        expect($me->unreadNotifications()->count())->toBe(0);
    });
});

describe('GET /api/v1/notifications/unread-count', function () {

    it('mengirim jumlah untuk badge lonceng', function () {
        $me = notifUser();
        $me->notify(new App\Notifications\UserSuspendedNotification('satu'));

        $this->withHeaders(notifHeaders($me))
            ->getJson('/api/v1/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.count', 1);
    });
});

describe('DELETE /api/v1/notifications/{id}', function () {

    it('menghapus notifikasi milik sendiri', function () {
        $me = notifUser();
        $me->notify(new App\Notifications\UserSuspendedNotification('hapus aku'));
        $id = $me->notifications()->first()->id;

        $this->withHeaders(notifHeaders($me))
            ->deleteJson('/api/v1/notifications/'.$id)
            ->assertOk();

        expect($me->notifications()->count())->toBe(0);
    });
});

describe('Notifikasi bisnis nyata', function () {

    it('persetujuan pendaftaran menulis notifikasi in-app untuk peserta', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $panitia = User::factory()->umb()->admin()->create(['email_verified_at' => now()]);
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $panitia->id,
            'role' => OrganizationRole::Owner,
        ]);

        $event = Event::factory()->published()->create([
            'organization_id' => $org->id,
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
        ]);

        $peserta = notifUser();
        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => $peserta->id,
        ]);

        app(ApproveRegistration::class)->handle($registration, $panitia);

        $notification = $peserta->notifications()->first();

        expect($notification)->not->toBeNull();
        expect($notification->data['title'])->toBe('Pendaftaran terkonfirmasi');
        expect($notification->data['category'])->toBe('registration');
        expect($notification->data['action']['route'])->toContain($registration->fresh()->ticket_code);

        // API mengembalikannya dengan bentuk yang sama.
        $this->withHeaders(notifHeaders($peserta))
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Pendaftaran terkonfirmasi')
            ->assertJsonPath('unread_count', 1);
    });
});
