# TemuKampus — Alur Kerja Development: Database, Environment, Sinkronisasi Tim

Menjawab pertanyaan: *"Database kan lokal di tiap laptop. Kalau Yoga mengubah database, apakah Haikal dan Lukman ikut berubah? Atau pakai database cloud?"*

**Jawaban singkat:** database **tetap lokal di tiap laptop**. Yang dibagikan lewat Git bukan *isi* database, melainkan **resep untuk membangunnya**: migration (struktur), seeder + factory (data contoh). Setelah `git pull`, tiap orang menjalankan satu skrip dan database lokalnya ikut identik strukturnya. Database cloud hanya dipakai untuk **staging** dan **production**, bukan untuk development harian.

---

## 1. Analogi: resep, bukan makanan
Bayangkan tiga koki di tiga dapur berbeda. Mereka tidak bertukar *makanan jadi* (isi database), mereka bertukar **resep** (migration + seeder) lewat buku resep bersama (Git). Kalau resepnya diperbarui, masing-masing tinggal memasak ulang di dapurnya sendiri. Hasilnya sama, dan kalau satu dapur kebakaran (database lokal rusak), dapur lain tidak ikut terbakar.

## 2. Kenapa database lokal per laptop (dan bukan satu database cloud bersama)?

| Aspek | Database lokal per laptop (disarankan) | Satu database cloud bersama untuk development |
|---|---|---|
| Isolasi | Eksperimen Haikal tidak merusak data Yoga | Satu orang `migrate:fresh` → data semua orang hilang |
| Menguji migration | Aman dicoba, bisa diulang dari nol | Migration setengah jadi membuat semua orang error |
| Cabang berbeda | Tiap branch bisa punya struktur berbeda sementara | Satu skema harus cocok dengan semua branch sekaligus: mustahil |
| Test otomatis | Cepat, DB test terpisah | Test saling menimpa data, hasil tidak stabil |
| Konkurensi | Tidak ada tabrakan | Dua orang menjalankan seeder/test bersamaan → data kacau |
| Kecepatan | Instan | Terpengaruh internet, latensi |
| Kerja offline | Bisa | Tidak bisa |
| Keamanan | Tidak ada kredensial yang dibagikan | Kredensial DB tersebar di `.env` tiga laptop (dan di prompt agent) |
| Privasi | Hanya data palsu | Rawan tercampur data asli |
| Biaya | Gratis | Perlu layanan, bisa berbayar |
| Kelemahan | Data tidak otomatis sama | Data otomatis sama |

Kelemahan database lokal ("data tidak otomatis sama") diselesaikan oleh **seeder yang deterministik** (§5). Jadi manfaat satu-satunya database bersama bisa didapat tanpa risikonya.

## 3. Apa yang dibagikan lewat Git, apa yang tidak

| Dibagikan (di Git) | Tidak dibagikan (lokal) |
|---|---|
| `database/migrations/*` (struktur) | Isi database (`mysql` data folder) |
| `database/seeders/*`, `database/factories/*` | `.env` (rahasia, kredensial) |
| `.env.example` (daftar variabel tanpa rahasia) | `storage/app/*` (poster/bukti yang diunggah saat uji coba) |
| `composer.lock`, `package-lock.json` (versi paket sama) | `vendor/`, `node_modules/`, `public/build` |
| File contoh untuk seeder (`database/seeders/files/*`, gambar sintetis) | Dump database berisi data asli |

## 4. Alur harian

### 4.1 Setelah `git pull` atau ganti branch
```powershell
scripts\sync.ps1
```
Skrip ini menjalankan: pengecekan versi PHP, `composer install`, `npm install`, `php artisan migrate`, `php artisan optimize:clear`. Aman dijalankan kapan saja, tidak menghapus data lokal.

### 4.2 Kalau database lokal berantakan atau beda dengan teman
```powershell
scripts\fresh.ps1
```
Menjalankan `migrate:fresh --seed` (**menghapus semua data lokal**, lalu mengisi ulang dari seeder). Skrip menolak berjalan jika `APP_ENV` bukan `local`.

### 4.3 Skenario: Yoga menambah kolom baru
1. Yoga membuat branch (atau langsung di `main` untuk perubahan kecil), menjalankan `php artisan make:migration add_xxx_to_events_table`, mengisi `up()` dan `down()`, menjalankan `php artisan migrate` di laptopnya, memperbarui model/factory/seeder/test, lalu **push**.
2. Perubahan masuk ke `main` (lewat PR bila dari branch).
3. Haikal dan Lukman: `git pull origin main` → `scripts\sync.ps1`. Kolom baru otomatis muncul di database lokal mereka.
4. Kalau ada branch yang sedang dikerjakan: `git fetch origin` → `git rebase origin/main` → `scripts\sync.ps1`.

### 4.4 Skenario: branch Haikal butuh migration dari Yoga yang belum di-merge
Tunggu merge ke `main`, lalu rebase (§4.3 langkah 4). **Jangan** menyalin migration orang lain ke branch sendiri (menghasilkan migration ganda). Kalau mendesak, minta Yoga merge migration-nya dulu sebagai PR kecil sendiri.

### 4.5 Skenario: dua migration bersamaan
Aturan CONTRIBUTING §11: hanya satu yang di-merge dulu; yang lain rebase dan **ganti timestamp** nama file migration-nya agar urutannya benar (hapus file, buat ulang dengan `make:migration`, salin isi). **Kabari di grup sebelum membuat migration.**

## 5. Seeder deterministik: agar data contoh di semua laptop sama
- Seeder referensi (fakultas, prodi, kategori, superadmin dari `.env`) bersifat **tetap**.
- `DemoSeeder` memakai Faker dengan **seed tetap** di awal (`fake()->seed(20261026)` atau setara; verifikasi di dokumentasi Faker/Laravel versi yang dipakai) sehingga hasil acak selalu sama: Raka di laptop Yoga = Raka di laptop Haikal.
- Gambar contoh (bukti bayar, poster) disimpan di `database/seeders/files/` (sintetis, kecil) dan disalin oleh seeder ke `storage`, jadi pendaftaran demo punya bukti yang tampil.
- **Dilarang** membagikan dump database berisi data mahasiswa asli. Butuh data khusus untuk menguji sesuatu? Tulis di seeder/factory (state baru), bukan dump.

## 6. Aturan emas database
1. **Struktur database hanya diubah lewat migration.** Jangan membuat/mengubah tabel/kolom manual lewat HeidiSQL/phpMyAdmin: perubahan itu hanya ada di laptopmu dan akan hilang saat `fresh`.
2. **Sebelum tag `erd-v1`:** migration boleh diedit saat ERD masih berubah, **dengan syarat** diumumkan di grup dan semua menjalankan `scripts\fresh.ps1`. **Setelah `erd-v1`:** tidak ada edit; selalu migration baru (dengan `down()` yang benar).
3. **Setiap perubahan skema membawa paket lengkap dalam satu PR:** migration + model (`$fillable`, cast, relasi) + factory + seeder + test + pembaruan dokumen (`02-ARCHITECTURE.md` §5, `06-DB-RULES-AND-EDGE-CASES.md`) + tracker.
4. **`.env` tidak di-commit.** Variabel baru → tambahkan ke `.env.example` di PR yang sama.
5. **Jangan pernah `migrate:fresh`, `db:wipe`, atau `migrate:rollback` di staging/production.** Terapkan pengaman di `AppServiceProvider::boot()`: `DB::prohibitDestructiveCommands($this->app->isProduction());` (verifikasi API di dokumentasi Laravel 13). Agent AI tidak boleh menjalankan perintah destruktif kecuali di lingkungan `local`.
6. **Satu database untuk development (`temukampus`) dan satu terpisah untuk test (`temukampus_test`).** Atur di `phpunit.xml`/`.env.testing`:
   ```xml
   <env name="DB_CONNECTION" value="mysql"/>
   <env name="DB_DATABASE" value="temukampus_test"/>
   ```
   Test memakai `RefreshDatabase` (menghapus isi database). Kalau test diarahkan ke database development, **data dev-mu terhapus setiap test**. Buat database `temukampus_test` sekali di HeidiSQL. Gunakan **MySQL** untuk test (bukan SQLite) karena pengujian kunci baris/konkurensi kuota membutuhkan perilaku MySQL.
7. **Database tidak dipakai bersama lewat jaringan.** Jangan mengekspos MySQL Laragon ke Wi-Fi/internet (firewall tetap aktif; lihat catatan keamanan PHP di §9).

## 7. Kesamaan lingkungan (supaya "di laptopku jalan, di laptopmu error" tidak terjadi)

| Hal | Aturan tim | Cara cek |
|---|---|---|
| PHP | **8.5, versi 8.5.12 atau lebih baru** (patch keamanan 21 Okt 2026) | `php -v` (dicek otomatis oleh `scripts\sync.ps1`) |
| MySQL | Mayor yang sama (8.x) | `mysql --version` |
| Node | LTS yang sama (22+) | `node -v` |
| Dependensi PHP | `composer.lock` di-commit; semua memakai `composer install` (bukan `update`) | `composer install` |
| Dependensi JS | `package-lock.json` di-commit; `npm ci`/`npm install` | |
| Versi di proyek | `composer.json`: `"require": {"php": "^8.5"}` (disarankan) | `composer validate` |
| Zona waktu/locale | `Asia/Jakarta` / `id` dari config, bukan dari mesin | `php artisan about` |
| Ekstensi PHP | Sama (lihat ARCHITECTURE §2.2) | `php -m` |

`composer update` hanya dijalankan **dengan sengaja** oleh satu orang (Yoga) di branch sendiri, lalu di-PR, supaya versi paket tidak bergeser diam-diam di laptop tertentu.

## 8. Kapan database cloud dipakai?

| Lingkungan | Database | Siapa yang menyentuh | Data |
|---|---|---|---|
| **Local** (tiap laptop) | MySQL Laragon | Pemilik laptop | Seeder (palsu) |
| **Staging** (opsional, mulai Fase 12–13) | MySQL di server/hosting staging | Dideploy dari `main` oleh Yoga | Seeder demo + data uji pilot terbatas |
| **Production** | MySQL terkelola atau di VPS | Hanya proses deploy; akses manusia dibatasi | Data asli |

Aturan:
- **Laptop developer tidak pernah terhubung ke database staging/production.** Kalau perlu menyelidiki masalah di production, ambil **dump yang dianonimkan** dan pulihkan di lokal.
- Staging dipakai untuk **demo ke dosen** dan **uji pilot** (supaya tidak mengganggu data asli), bukan untuk koding harian.
- Kredensial staging/production hanya ada di server dan di secret CI, tidak di `.env` laptop.
- Backup production: harian, terenkripsi, uji pemulihan tiap bulan (lihat ARCHITECTURE §16–17).

## 9. Catatan keamanan PHP (celah kritis Oktober 2026)
PHP merilis perbaikan pada 21 Oktober 2026 untuk dua celah kritis di inti PHP (CVE-2026-109618 dan CVE-2026-109619) yang dapat memicu eksekusi kode jarak jauh tanpa login; versi aman: **8.5.12**, 8.4.27, 8.3.36, 8.2.35. Tim memakai **PHP 8.5.12 atau lebih baru**.
- Cek di tiap laptop: `php -v`. Jika Laragon masih membawa PHP yang lebih lama, unduh build Windows x64 8.5.12+ dari windows.php.net. Pilih build sesuai web server Laragon: **Thread Safe (TS)** bila memakai **Apache** (default; terlihat sebagai `[TS]` di judul jendela Laragon, mis. `php-8.5.12-Win32-vs17-x64`), **Non-Thread Safe (NTS)** bila memakai **Nginx** (mis. `php-8.5.12-nts-Win32-vs17-x64`). Unduh zip x64 dari windows.php.net/download lalu ekstrak ke `C:\laragon\bin\php\` dengan nama folder seperti contoh. Lalu pilih lewat **Menu Laragon → PHP → Version**.
- **Jangan mengekspos server lokal ke internet atau Wi-Fi kampus** (ngrok, Laragon share, port forwarding) sebelum PHP dipatch.
- Di production wajib versi yang sudah dipatch, diperbarui lewat paket resmi OS; ulangi pengecekan setiap ada pengumuman keamanan PHP baru.
- Hardening tambahan (bukan pengganti patch) di `php.ini` production: `session.upload_progress.enabled = 0`, `post_max_size = 8M`, `upload_max_filesize = 5M`, `expose_php = Off`, `display_errors = Off`.
- Tambahkan `composer audit` dan `npm audit` ke CI.

## 10. Checklist PR untuk perubahan skema
- [ ] Migration baru (bukan edit lama, kecuali sebelum `erd-v1` dan sudah diumumkan) dengan `up()` dan `down()` benar
- [ ] `php artisan migrate:fresh --seed` berhasil di lokal
- [ ] Model: `$fillable`, casts, relasi, scope diperbarui
- [ ] Factory dan seeder diperbarui (data contoh tetap lolos aturan bisnis)
- [ ] Test untuk aturan yang tersentuh (database test terpisah)
- [ ] `.env.example` diperbarui bila perlu
- [ ] `02-ARCHITECTURE.md` §5 dan `06-DB-RULES-AND-EDGE-CASES.md` diperbarui; ERD diagram diperbarui bila struktur berubah
- [ ] Tracker diperbarui; tim dikabari ("pull lalu jalankan `scripts\sync.ps1`")

## 11. Gejala → penyebab → solusi

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `SQLSTATE: Column not found` setelah pull | Migration baru belum dijalankan | `scripts\sync.ps1` |
| `Table already exists` saat migrate | Tabel dibuat manual lewat HeidiSQL atau migration ganda | `scripts\fresh.ps1`; ke depan jangan ubah skema manual |
| Data demo berbeda dengan teman | Seeder tidak deterministik atau belum `fresh` | Pastikan seed Faker tetap; jalankan `scripts\fresh.ps1` |
| Test menghapus data dev | `phpunit.xml` mengarah ke DB dev | Pakai DB `temukampus_test` (§6.6) |
| Migration saya "hilang" setelah rebase | Timestamp lebih lama dari yang sudah ada dan dilewati | Buat ulang migration dengan timestamp baru |
| `Access denied for user` | Kredensial `.env` beda dengan MySQL Laragon | Samakan `DB_USERNAME`/`DB_PASSWORD` dengan Laragon (default `root`, kosong) |
| Foto poster/bukti dari seeder tidak tampil | `storage:link` belum dibuat atau file contoh tidak tersalin | `php artisan storage:link` (terminal Administrator); jalankan ulang seeder |
| "Di laptopku jalan, di laptopmu error" | Versi PHP/Node/paket berbeda | §7: samakan versi; `composer install` dari `composer.lock` |

## 12. Pertanyaan yang sering muncul

**Bagaimana kalau kami ingin satu data bersama untuk demo?** Pakai database **staging** yang dideploy dari `main`. Atau tulis data itu sebagai seeder agar semua laptop punya yang sama.

**Bagaimana kalau database cloud tetap dipilih untuk development?** Bisa, tetapi tiap orang harus punya **database sendiri** (satu database per developer di server yang sama), bukan satu database dipakai bersama. Itu memberi isolasi seperti lokal, tetapi menambah biaya, latensi, dan risiko kredensial bocor; manfaatnya kecil untuk proyek ini.

**Apakah Docker/Sail lebih baik?** Bisa menyamakan lingkungan lebih ketat, tetapi tim memilih Laragon; tidak perlu pindah. Jika masalah "beda lingkungan" sering muncul, pertimbangkan Docker kemudian.

**Bagaimana kalau migration salah dan sudah di `main`?** Buat migration baru yang memperbaikinya (jangan edit yang lama setelah `erd-v1`); dalam keadaan darurat, `git revert` PR-nya lalu semua jalankan `scripts\fresh.ps1`.
