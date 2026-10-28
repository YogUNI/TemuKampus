## Sub-step
<!-- contoh: 8.2c — Kuota di RegisterToEvent (lihat docs/08-PROGRESS-TRACKER.md) -->

## Apa yang berubah
-

## Aturan bisnis / fitur terkait
<!-- BR-xx, FR-xx, F-xx, E-xx -->

## Cara verifikasi manual
1. Buka ...
2. Lakukan ...
3. Harusnya ...

## Checklist
- [ ] `vendor\bin\pint --test` hijau
- [ ] `vendor\bin\phpstan analyse` hijau
- [ ] `php artisan test` hijau (test baru untuk setiap aturan bisnis yang disentuh)
- [ ] `npm run build` hijau
- [ ] Tidak ada N+1 pada halaman yang disentuh
- [ ] Policy/otorisasi dicek (tidak hanya menyembunyikan tombol)
- [ ] Migration baru (bukan edit migration lama) bila skema berubah
- [ ] UI dicek di 360 px dan 1440 px; state loading/kosong/galat ada
- [ ] Teks baru masuk `docs/07-MESSAGES-AND-EMAILS.md` dan `lang/id`
- [ ] Dokumen (`docs/`) diperbarui bila perilaku berubah
- [ ] `docs/08-PROGRESS-TRACKER.md` diperbarui

## Screenshot (mobile + desktop)

## Risiko / hal yang ragu
