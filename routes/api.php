<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\RegistrationController;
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
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

    // Autentikasi
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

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
    });
});
