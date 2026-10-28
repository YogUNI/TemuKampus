<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
| Katalog komponen internal: hanya hidup di laptop developer (docs/03-IMPLEMENTATION-PLAN.md 2.8).
*/
if (app()->environment('local')) {
    Route::view('/_dev/komponen', 'dev.komponen')->name('dev.komponen');
}
