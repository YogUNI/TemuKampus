<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EventController;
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

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Katalog publik (tanpa autentikasi)
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
});
