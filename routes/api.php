<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\OrganizerApplicationController;
use App\Http\Controllers\Api\V1\PanitiaController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\ScannerController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — dipakai aplikasi mobile TemuKampus
|--------------------------------------------------------------------------
|
| Sumber data yang SAMA dengan website: model, scope, dan service Laravel
| dipakai ulang di sini, bukan query terpisah. Karena itu filter katalog,
| aturan "hanya acara terlihat", dan varian poster selalu identik dengan web.
|
| Base URL lokal: http://temukampus.test/api/v1
|
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:60,1')->group(function (): void {
    // Katalog publik (tanpa autentikasi)
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show');
    Route::get('events/{event:slug}/eligibility', [EventController::class, 'eligibility'])
        ->name('events.eligibility');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

    // Direktori organisasi kampus (padanan /organisasi di web).
    // Kalender acara (.ics) — padanan tombol "Tambah ke Kalender" di web.
    Route::get('events/{event:slug}/calendar', [EventController::class, 'calendar'])
        ->name('events.calendar');

    Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('organizations/{organization:slug}', [OrganizationController::class, 'show'])
        ->name('organizations.show');

    // Autentikasi
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:api-register')
        ->name('auth.register');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:api-forgot-password')
        ->name('auth.forgot-password');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:api-reset-password')
        ->name('auth.reset-password');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/verify-email-code', [AuthController::class, 'verifyEmailCode'])
            ->middleware('throttle:api-verify-code')
            ->name('auth.verify-email-code');
        Route::post('auth/resend-email-code', [AuthController::class, 'resendEmailCode'])
            ->middleware('throttle:api-resend-code')
            ->name('auth.resend-email-code');

        // Token perangkat untuk push notification (FCM)
        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::delete('devices', [DeviceController::class, 'destroy'])->name('devices.destroy');

        // Notifikasi in-app (tabel `notifications` yang sama dengan email/web)
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])
            ->name('notifications.unread-count');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])
            ->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead'])
            ->name('notifications.read');
        Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])
            ->name('notifications.destroy');

        // Profil pengguna (komponen & aturan sama dengan halaman /profil web)
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])
            ->middleware('throttle:api-profile-password')
            ->name('profile.password');
        Route::post('profile/avatar', [ProfileController::class, 'updateAvatar'])
            ->name('profile.avatar');
        Route::delete('profile/avatar', [ProfileController::class, 'removeAvatar'])
            ->name('profile.avatar.remove');

        // Pendaftaran acara & pembayaran manual
        Route::get('events/{event:slug}/payment-preview', [RegistrationController::class, 'paymentPreview'])
            ->name('events.payment-preview');
        Route::post('events/{event:slug}/register', [RegistrationController::class, 'store'])
            ->name('events.register');

        // Bukti transfer & pembatalan tiket
        Route::post('tickets/{code}/resubmit-proof', [RegistrationController::class, 'resubmitProof'])
            ->name('tickets.resubmit-proof');
        Route::delete('tickets/{code}', [RegistrationController::class, 'cancel'])
            ->name('tickets.cancel');

        // Tiket peserta
        Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{code}/proof', [TicketController::class, 'proof'])->name('tickets.proof');
        Route::get('tickets/{code}', [TicketController::class, 'show'])->name('tickets.show');

        // Scanner & presensi panitia (aplikasi memanggil jalur /panitia/*)
        Route::get('panitia/events', [ScannerController::class, 'managedEvents'])->name('panitia.events');
        Route::post('panitia/check-in/scan', [ScannerController::class, 'scan'])->name('panitia.check-in.scan');
        Route::post('panitia/check-in/manual', [ScannerController::class, 'manual'])->name('panitia.check-in.manual');

        // Pengajuan menjadi penyelenggara acara (F-07).
        Route::get('organizer-applications', [OrganizerApplicationController::class, 'show'])
            ->name('organizer-applications.show');
        Route::post('organizer-applications', [OrganizerApplicationController::class, 'store'])
            ->name('organizer-applications.store');

        // Panel panitia: ringkasan, verifikasi pembayaran, peserta, publikasi.
        Route::get('panitia/dashboard', [PanitiaController::class, 'dashboard'])
            ->name('panitia.dashboard');
        Route::get('panitia/events/{event}/registrations', [PanitiaController::class, 'registrations'])
            ->name('panitia.registrations');
        Route::get('panitia/registrations/{registration}/proof', [PanitiaController::class, 'proof'])
            ->name('panitia.registrations.proof');
        Route::post('panitia/registrations/{registration}/approve', [PanitiaController::class, 'approve'])
            ->name('panitia.registrations.approve');
        Route::post('panitia/registrations/{registration}/revise', [PanitiaController::class, 'revise'])
            ->name('panitia.registrations.revise');
        Route::post('panitia/registrations/{registration}/reject', [PanitiaController::class, 'reject'])
            ->name('panitia.registrations.reject');
        Route::post('panitia/registrations/{registration}/check-in', [PanitiaController::class, 'checkIn'])
            ->name('panitia.registrations.check-in');
        Route::delete('panitia/registrations/{registration}/check-in', [PanitiaController::class, 'checkOut'])
            ->name('panitia.registrations.check-out');
        Route::post('panitia/events/{event}/registrations/bulk-approve', [PanitiaController::class, 'bulkApprove'])
            ->name('panitia.registrations.bulk-approve');
        Route::post('panitia/events/{event}/publish', [PanitiaController::class, 'publish'])
            ->name('panitia.events.publish');
        Route::post('panitia/events/{event}/unpublish', [PanitiaController::class, 'unpublish'])
            ->name('panitia.events.unpublish');
        Route::post('panitia/events/{event}/cancel', [PanitiaController::class, 'cancel'])
            ->name('panitia.events.cancel');

        // Ekspor data peserta (CSV) & lembar presensi cetak A4 format PDF
        Route::get('panitia/events/{event}/export-csv', [PanitiaController::class, 'exportCsv'])
            ->name('panitia.events.export-csv');
        Route::get('panitia/events/{event}/attendance-sheet', [PanitiaController::class, 'attendanceSheet'])
            ->name('panitia.events.attendance-sheet');

        // Pembuatan & perubahan acara panitia (Form Wizard)
        Route::get('panitia/events/meta', [PanitiaController::class, 'meta'])
            ->name('panitia.events.meta');
        Route::get('panitia/events/{event}', [PanitiaController::class, 'showEvent'])
            ->name('panitia.events.show');
        Route::post('panitia/events', [PanitiaController::class, 'storeEvent'])
            ->name('panitia.events.store');
        Route::match(['post', 'put'], 'panitia/events/{event}', [PanitiaController::class, 'updateEvent'])
            ->name('panitia.events.update');

        // Profil organisasi & anggota panitia
        Route::get('panitia/organization', [PanitiaController::class, 'organization'])
            ->name('panitia.organization.show');
        Route::match(['post', 'put'], 'panitia/organization', [PanitiaController::class, 'updateOrganization'])
            ->name('panitia.organization.update');
        Route::get('panitia/organization/members', [PanitiaController::class, 'members'])
            ->name('panitia.organization.members.index');
        Route::post('panitia/organization/members', [PanitiaController::class, 'inviteMember'])
            ->name('panitia.organization.members.store');
        Route::delete('panitia/organization/members/{user}', [PanitiaController::class, 'removeMember'])
            ->name('panitia.organization.members.destroy');

        // Alias kontrak `/organizer/*` (docs/03-API-CONTRACT.md)
        Route::get('organizer/events', [ScannerController::class, 'managedEvents'])->name('organizer.events');
        Route::post('organizer/events/{event}/scan', [ScannerController::class, 'scan'])->name('organizer.scan');
        Route::post('organizer/events/{event}/manual-checkin', [ScannerController::class, 'manual'])
            ->name('organizer.manual-checkin');
        Route::get('organizer/events/{event}/attendance', [ScannerController::class, 'attendance'])
            ->name('organizer.attendance');
    });
});
