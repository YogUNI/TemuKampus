<?php

use App\Models\Event;
use Illuminate\Support\Facades\Route;

/*
| Halaman publik. Beranda masih memakai closure; controller khusus menyusul di
| sub-step 3.3 (route map: docs/02-ARCHITECTURE.md §10.1).
*/
Route::get('/', fn () => view('home', [
    'upcoming' => Event::query()
        ->with(['organization', 'category'])
        ->visible()
        ->upcoming()
        ->orderBy('start_at')
        ->take(3)
        ->get(),
]))->name('home');

Route::view('/acara', 'events.index')->name('events.index');

/*
| Halaman internal: hanya hidup di laptop developer (sub-step 2.8 dan 3.1).
*/
if (app()->environment('local')) {
    Route::view('/_dev/komponen', 'dev.komponen')->name('dev.komponen');
    Route::view('/_dev/layout', 'dev.layout')->name('dev.layout');
    Route::view('/_dev/layout/panel', 'dev.panel-preview')->name('dev.layout.panel');
    Route::view('/_dev/layout/auth', 'dev.auth-preview')->name('dev.layout.auth');
}
