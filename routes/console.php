<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tugas terjadwal (docs/02-ARCHITECTURE.md §16.3, docs/05-FEATURE-SPECS-B.md F-35).
| - proofs:purge: Harian 02:00, hapus berkas bukti bayar acara yang berakhir
|   melewati masa retensi (BR-27). Baris pendaftaran tetap disimpan.
| - users:prune-unverified: Harian 02:30, bersihkan akun belum verifikasi > 7 hari (BR-29).
*/
Schedule::command('proofs:purge')->dailyAt('02:00');
Schedule::command('users:prune-unverified')->dailyAt('02:30');
