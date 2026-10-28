# TemuKampus — Implementation Plan

Rencana eksekusi bertahap untuk tim 3 orang yang membangun di **Laragon (Windows)** dengan **Antigravity** (vibe coding). Setiap fase punya: tujuan, sub-step bernomor, hasil (deliverable), kriteria selesai, dan prompt siap pakai untuk agent.

> Nomor sub-step (mis. **8.3**) dipakai di `AGENTS.md`, PR, dan commit. Kerjakan **satu sub-step per sesi agent**.

---

## 0. Cara kerja tim

### 0.1 Prinsip
1. **Spesifikasi dulu, kode kemudian.** PRD + ARCHITECTURE adalah kontrak. Mau mengubah aturan? Ubah dokumennya dulu (PR `docs:`), baru kodenya.
2. **Satu sub-step = satu branch = satu PR kecil** (≤ ~400 baris diff bila bisa).
3. **Agent bekerja, manusia me-review.** Baca diff, jalankan fitur di browser, jalankan test. Jangan merge yang tidak dipahami.
4. **Bagian kritis ditulis dengan perhatian ekstra**: kuota/transaksi (8.2), otorisasi (policy), upload bukti (8.1 ProofStorage), verifikasi (9.x). Minta agent menjelaskan lalu review baris per baris.
5. **Migration hanya satu pemilik pada satu waktu** (hindari timestamp bentrok dan skema bercabang).

### 0.2 Pembagian peran (sesuaikan nama; rekomendasi dari brief Haikal)
| Peran | Fokus | Memimpin fase |
|---|---|---|
| **A — Backend & Data** | DB, model, Action, Policy, test aturan bisnis | 2, 4, 5, 8, 9 |
| **B — Frontend & UX** | Design token, layout, komponen Blade, halaman, aksesibilitas | 2.8, 3, 6 (UI), 7 |
| **C — Analisis, QA & Superadmin** | Dokumen UTS, test, panel Superadmin, notifikasi, hardening, deploy | 1, 10, 11, 12, 13 |

Setelah UTS, putar peran agar semua paham alur inti.

### 0.3 Git workflow
> **Aturan lengkap ada di `CONTRIBUTING.md`.** Ringkas: **Yoga** (maintainer) boleh push langsung ke `main`; **Haikal & Lukman** membuat **branch baru per bagian jobdesk** (`feat/<nama>/<sub-step>-<slug>`) lalu membuka PR. Progres dicatat di `docs/08-PROGRESS-TRACKER.md`; detail setiap fitur ada di `docs/05-FEATURE-SPECS-*.md`.

(Ringkasan lama di bawah tetap berlaku; bila ada beda, `CONTRIBUTING.md` yang menang.)

- `main` terlindungi (PR wajib, 1 reviewer, CI hijau). Cabang pendek: `feat/8-2-register-to-event`, `fix/...`, `docs/...`.
- Commit konvensional: `feat(registration): lock event row when registering`.
- PR template: *Sub-step*, *Apa yang berubah*, *Cara verifikasi manual (URL + langkah)*, *Test*, *Screenshot (mobile+desktop)*, *Risiko*.
- Merge dengan **squash**. Hapus cabang setelah merge.
- Jangan commit `.env`, `vendor/`, `node_modules/`, `storage/*` (kecuali `.gitkeep`). **Jangan** menaruh `.agents/` di `.gitignore` bila ingin Antigravity mengindeks rules/skills/workflows.

### 0.4 Menjalankan banyak agent paralel
Gunakan cabang terpisah per agent/orang; pastikan file yang disentuh tidak tumpang tindih (UI vs backend). Jika versi Antigravity kalian punya tampilan Manager untuk agent paralel, tetap satu agent = satu sub-step = satu cabang. Tarik `main` terbaru sebelum mulai.

### 0.5 Definisi selesai (DoD) tiap sub-step
Fitur jalan di mobile (≥ 360 px) dan desktop · policy + validasi + test ada · `pint`, `phpstan`, `php artisan test` hijau · tidak ada N+1 pada halaman yang disentuh · dokumen diperbarui bila perilaku berubah · langkah verifikasi manual ditulis di PR.

### 0.6 Ringkasan fase & perkiraan kasar
> Perkiraan kasar hari kerja untuk 3 orang dibantu AI; ubah sesuai kenyataan dan jadwal kuliah.

| Fase | Judul | Keluaran utama | Kira-kira |
|---|---|---|---|
| 0 | Setup environment & repo | Proyek Laravel 13 jalan di Laragon, gerbang kualitas, konteks agent | 1 |
| 1 | Dokumen UTS (P1–P3) | Tema, use case, ERD final disepakati | 1–2 |
| 2 | Fondasi data & UI (P5 + token) | Migration, model, seeder, design token | 2–3 |
| 3 | Enam halaman UTS (P4) | Layout utama + 6 halaman Blade | 2–3 |
| 4 | Auth & profil NIM | Registrasi/login/verifikasi, profil | 2 |
| 5 | Alur penyelenggara | Pengajuan, persetujuan, organisasi | 1–2 |
| 6 | Manajemen event | Wizard, poster, eligibility, pembayaran, publish | 3 |
| 7 | Katalog & detail | Filter, kartu, CTA, OG, ICS | 2 |
| 8 | Pendaftaran inti | RegisterToEvent, tiket, riwayat, batal | 3 |
| 9 | Verifikasi & daftar hadir | Antrean, aksi, CSV, PDF | 2–3 |
| 10 | Superadmin & moderasi | Dashboard, hide/suspend, master data, log | 2 |
| 11 | Notifikasi & email | Template email, queue, kegagalan | 1 |
| 12 | Hardening & kualitas | Keamanan, a11y, performa, demo data | 2 |
| 13 | Deploy & pilot | Production + pilot organisasi | 1–2 |

**Titik UTS:** fase 0–3 (P1–P5). Fase 4–11 = target UAS (sesuaikan setelah instruksi dosen).

---

## Fase 0 — Setup environment & repo

**Tujuan:** semua laptop punya lingkungan identik dan kerangka proyek siap dipakai agent.

### 0.1 Siapkan Laragon dan runtime
1. Instal/perbarui **Laragon Full 8** (contoh yang dipakai tim: Laragon 2026 v8.6.1, MySQL 8.4, Apache 2.4, Mailpit 1.22 bawaan). Mode **tanpa lisensi** boleh dipakai untuk keperluan non-komersial/belajar; popup "License Key" cukup ditutup (**Close**). Jangan membiarkan Laragon dalam keadaan di-minimize terus-menerus tanpa dipakai (kebijakan penggunaan gratis Laragon). Bila proyek kelak dikomersialkan, perlu lisensi komersial. Jalankan **Start All** (Apache/Nginx + MySQL + Mailpit).
2. Pastikan **PHP 8.5.12 atau lebih baru** (patch celah kritis 21 Okt 2026; di bawah itu rentan): **Menu → PHP → Version**. Bila 8.5.12+ belum ada, tambahkan build Windows x64 ke `C:\laragon\bin\php\`. Pilih build sesuai web server Laragon: **Thread Safe (TS)** bila memakai **Apache** (default; terlihat sebagai `[TS]` di judul jendela Laragon, mis. `php-8.5.12-Win32-vs17-x64`), **Non-Thread Safe (NTS)** bila memakai **Nginx** (mis. `php-8.5.12-nts-Win32-vs17-x64`). Unduh zip x64 dari windows.php.net/download lalu ekstrak ke `C:\laragon\bin\php\` dengan nama folder seperti contoh. Setelah dipilih, tutup-buka ulang Laragon atau **Reload** Apache; bila Apache gagal start dengan PHP baru, cek log Apache dan sementara kembali ke PHP sebelumnya (atau pindah ke Nginx + build NTS). Pastikan `php.ini` terbentuk di folder PHP baru (salin dari `php.ini-development` bila belum ada).
3. **Menu → PHP → Extensions**: aktifkan `mbstring, openssl, pdo_mysql, fileinfo, curl, zip, intl, gd, exif, sodium`. Di `php.ini` (**Menu → PHP → php.ini**) atur: `date.timezone = Asia/Jakarta`, `memory_limit = 512M`, `upload_max_filesize = 5M`, `post_max_size = 8M`, `session.upload_progress.enabled = 0`, `expose_php = Off`.
4. **Menu → Tools → Path → Add Laragon to Path**, lalu buka terminal baru.
5. **Menu → Preferences → General**: pastikan *Auto virtual hosts* aktif dengan format `{name}.test` (proyek `temukampus` → `http://temukampus.test`). Jalankan Laragon sebagai **Administrator** pertama kali (mengubah file hosts).
   - Database: tombol **Database** (HeidiSQL) → buat `temukampus` dan `temukampus_test` (collation `utf8mb4_unicode_ci`); MySQL default: user `root`, password kosong.
   - Email dev: **Mailpit** bawaan Laragon menerima SMTP di `127.0.0.1:1025`; kotak masuk di `http://localhost:8025` (`MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`).
   - Pakai tombol **Terminal** Laragon agar PATH (php, composer, node) benar.
6. Verifikasi: `php -v` (harus **8.5.12+**), `composer -V`, `node -v` (LTS 22+), `git --version`, `mysql --version`.
7. **Seluruh anggota** menyamakan versi **PHP 8.5.x (≥ 8.5.12)** dan Node major. Salin folder `scripts/` ke repo dan jalankan `scripts\sync.ps1` (mengecek versi PHP otomatis).

**Opsional (dengan agent):** `scripts\install-php-laragon.ps1 -Version 8.5.12 -Build TS` (jalankan `-DryRun` dulu) mengunduh PHP resmi, memverifikasi SHA256, mengekstrak ke `C:\laragon\bin\php\`, dan menyiapkan `php.ini`. Skrip **tidak** mengganti versi aktif; itu dilakukan manual di menu Laragon. Prompt siap pakai untuk Antigravity/Hermes: `docs/11-PROMPT-KICKOFF.md`.

**Selesai bila:** keempat perintah menampilkan versi yang benar di setiap laptop.

### 0.2 Buat proyek Laravel 13
```powershell
cd C:\laragon\www
composer create-project laravel/laravel temukampus
cd temukampus
php artisan about        # pastikan "Laravel Version: 13.x" dan PHP 8.5.12+
```
- Alternatif: `laravel new temukampus` (bila Laravel installer terpasang global) → pilih **tanpa starter kit**, testing **Pest**, database **MySQL**, jalankan `npm install`.
- Buka `http://temukampus.test` → halaman welcome tampil.

**Selesai bila:** halaman welcome tampil dan `php artisan about` menunjukkan Laravel 13.x.

### 0.3 Konfigurasi `.env` dan database
1. Di HeidiSQL/terminal buat database `temukampus` (collation `utf8mb4_unicode_ci`).
2. Isi `.env` sesuai **ARCHITECTURE §16.1** (locale `id`, MySQL Laragon, queue database, mail log).
3. Set zona waktu `Asia/Jakarta` dan locale di `config/app.php` (jika `APP_TIMEZONE` didukung skeleton, pakai itu).
4. `php artisan migrate` → tabel bawaan terbentuk. Salin `.env` ke `.env.example` (kosongkan rahasia).

### 0.4 Inisialisasi Git
```powershell
git init ; git add . ; git commit -m "chore: initial laravel 13 skeleton"
git branch -M main ; git remote add origin <url-repo> ; git push -u origin main
```
Aktifkan proteksi `main` di GitHub; undang dua anggota lain.

### 0.5 Pasang paket
```powershell
# dev tools
composer require --dev laravel/boost larastan/larastan barryvdh/laravel-debugbar
# runtime (dipasang di fase terkait, bukan sekarang): laravel/fortify (fase 4), barryvdh/laravel-dompdf (fase 9)
```
Pint dan Pail biasanya sudah ada di skeleton; cek `composer.json`. **Pest belum ada di skeleton Laravel 13.** Ikuti dokumentasi resmi (per 28 Okt 2026 = Pest 5.3.4, butuh PHP 8.4+): `composer remove phpunit/phpunit --dev` → `composer require pestphp/pest --dev --with-all-dependencies` → `vendor/bin/pest --init` (jalankan dengan `CI=1` agar tidak menggantung di prompt "starring it on GitHub?"). Perintah lama `php artisan pest:install` **sudah tidak ada** di Pest 4/5; `pest-plugin-laravel` tidak lagi wajib.
**Aturan:** tidak menambah paket di luar daftar ini tanpa diskusi (lihat AGENTS.md).

### 0.6 Laravel Boost dan konteks agent
1. `php artisan boost:install` — pilih agent/IDE yang ditawarkan. Jika **Antigravity** tidak muncul sebagai pilihan, pilih opsi yang menghasilkan `AGENTS.md` (Antigravity membaca `AGENTS.md`).
2. (Opsional, bila ingin tool Boost di agent) Antigravity: panel Agent → ⋯ → **MCP Servers → Manage MCP Servers → View raw config**, tambahkan:
```json
{
  "mcpServers": {
    "laravel-boost": {
      "command": "C:\\laragon\\bin\\php\\php-8.5.x-Win32-vs17-x64\\php.exe",   // nama folder mengikuti build yang dipakai (TS tanpa "nts")
      "args": ["C:\\laragon\\www\\temukampus\\artisan", "boost:mcp"]
    }
  }
}
```
Sesuaikan path PHP. Hindari **spasi** pada path proyek. Pernah ada laporan galat `initialize: EOF` pada integrasi Boost–Antigravity versi awal; bila terjadi, lewati MCP dan andalkan `AGENTS.md` + dokumen `docs/`.

### 0.7 Pasang paket dokumen ke repo
1. Salin `AGENTS.md` ke **root** repo (gabungkan isinya bila Boost sudah membuat `AGENTS.md`; hasil gabungan harus **< 12.000 karakter** karena batas per file di Antigravity; cek `(Get-Content AGENTS.md -Raw).Length`).
2. Salin folder `docs/` ke root repo.
3. Commit: `docs: add PRD, architecture, plan, design, AGENTS`.
4. Buka folder proyek sebagai workspace di Antigravity dan minta agent merangkum `AGENTS.md` untuk memastikan terbaca.

### 0.8 Baseline frontend
```powershell
npm install
npm install alpinejs @fontsource-variable/bricolage-grotesque @fontsource-variable/plus-jakarta-sans
npm run build ; npm run dev
```
- Cek nama paket font di npm bila instalasi gagal (nama bisa berbeda); pilih padanan dari `04-DESIGN.md §3`.
- Di `resources/js/app.js`: impor Alpine, `window.Alpine = Alpine; Alpine.start()`.
- Di `resources/css/app.css`: `@import "tailwindcss";` + impor font + blok `@theme` (diisi di 2.8).
- Bila HMR tidak tersambung pada domain `.test`, atur `server.host`/`hmr.host` di `vite.config.js` mengikuti dokumentasi Laravel Vite.

### 0.9 Gerbang kualitas
- `pint.json` dengan preset `laravel`.
- `phpstan.neon`: `includes: vendor/larastan/larastan/extension.neon`, `paths: [app]`, `level: 6`.
- Satu feature test contoh (`/` → 200) agar `php artisan test` hijau.
- (Opsional) GitHub Actions: setup PHP 8.5, `composer audit`, `npm audit`, `composer install`, `pint --test`, `phpstan`, `php artisan test`, `npm ci && npm run build`.

**Kriteria selesai fase 0:** `migrate` sukses, `npm run build` sukses, `pint`/`phpstan`/`test` hijau, `AGENTS.md` + `docs/` ter-commit, semua anggota bisa `git pull` dan menjalankan proyek.

**Prompt Antigravity (verifikasi setup):**
> Baca `AGENTS.md` dan `docs/02-ARCHITECTURE.md` bagian 1–4. Jalankan `php artisan about`, `vendor\bin\pint --test`, `vendor\bin\phpstan analyse`, `php artisan test`, `npm run build`. Laporkan versi PHP/Laravel dan semua masalah. Jangan mengubah file apa pun.

---

## Fase 1 — Dokumen UTS (P1–P3)

**Pemimpin:** C. **Tujuan:** menyelesaikan tugas P1–P3 dan **membekukan ERD**.

- **1.1 P1 — Tema, tujuan, fungsi utama.** Tulis dari PRD §1, §4, §7 (satu halaman ringkas). Sertakan masalah nyata (Google Form + WhatsApp), solusi, tiga role, fitur utama.
- **1.2 P2 — Diagram use case.** Gambar di draw.io/StarUML dari **ARCHITECTURE §9** (22 use case, 4 aktor termasuk Guest). Gunakan relasi `include`/`extend` seperti tabel. Ekspor PNG + simpan sumbernya di `docs/diagrams/`.
- **1.3 P3 — Diagram database (ERD) & sign-off.**
  1. Gambar ERD lengkap (tabel, atribut, tipe data, PK/FK/UK, relasi) dari **ARCHITECTURE §5** memakai dbdiagram.io/draw.io (Mermaid di dokumen bisa dipakai sebagai draf).
  2. Rapat 30 menit: Yoga, Haikal, Lukman membaca ERD; tiap orang menandai kolom yang tidak jelas.
  3. Perbarui dokumen → tag git `erd-v1`. **Setelah ini migration yang sudah di-merge tidak boleh diedit** (aturan di AGENTS.md).
- **1.4 Kerangka laporan.** Judul, latar belakang, tujuan, ruang lingkup, use case, ERD, rancangan halaman (screenshot Fase 3), teknologi.

**Selesai bila:** P1–P3 siap dikumpulkan; ERD ditandatangani bertiga.

**Prompt (opsional, untuk bantu menggambar):**
> Dari `docs/02-ARCHITECTURE.md` §5.2, hasilkan skrip DBML (dbdiagram.io) yang memuat semua tabel, tipe data, PK/FK/unique, dan relasi. Tulis ke `docs/diagrams/erd.dbml`. Jangan mengubah dokumen lain.

---

## Fase 2 — Fondasi data & UI (P5 + design token)

**Pemimpin:** A (data), B (token/komponen). Dapat dikerjakan paralel (cabang berbeda, file berbeda).

### Jalur A — Data (P5)
- **2.1 Enum.** Buat semua enum di `app/Enums` (ARCHITECTURE §3) dengan `label()` Indonesia; `RegistrationStatus` punya `isActive()`, `canTransitionTo()`.
- **2.2 Migration** (satu orang, urutan ini):
  `faculties` → `study_programs` → ubah `users` bawaan (kolom §5.2) → `organizations` → `organization_members` → `organizer_applications` → `categories` → `events` → `event_faculties` → `event_study_programs` → `event_form_fields` → `registrations` → `registration_status_logs` → `moderation_logs`.
  - Sub-step: **2.2a** referensi (faculties, study_programs, categories); **2.2b** users + organisasi; **2.2c** events + pivot; **2.2d** registrations + log.
  - Pastikan FK `restrict/cascade/null` sesuai kamus data, indeks, dan `unique(event_id, user_id)`.
- **2.3 Model.** Relasi, `$fillable` eksplisit (tanpa role/status/nim), casts (enum, `encrypted` untuk `wa_group_link` & `online_url`, `datetime`), `SoftDeletes` pada `Event`, scope (`published`, `visible`, `upcoming`, `ongoing`, `search`, `Registration::active`), accessor `Event::isRegistrable(now)`, `Event::registrationsCount`.
- **2.4 Factory.** Semua model; state penting: `Event::paid()`, `free()`, `restrictedTo(...)`, `full()`, `ended()`, `hidden()`; `Registration::pending()`, `confirmed()`; `User::umb()` menghasilkan NIM valid (kode prodi nyata + angkatan).
- **2.5 Seeder** (ARCHITECTURE §5.3): Faculty, StudyProgram (minimal 415 & 418; tim melengkapi), **Organization (daftar resmi, tanpa anggota)**, Category, Superadmin (dari `.env`), Demo (hanya `local`). Referensi **dibaca dari CSV** di `database/seeders/data/` (template: `docs/data-templates/`; panduan pengumpulan: `docs/10-KESIAPAN-PRODUKSI-DAN-DATA.md` §1).
- **2.6 Konfigurasi aplikasi.** `AppServiceProvider::boot`: `Model::preventLazyLoading(! app()->isProduction())`, `Model::shouldBeStrict()` di non-production, `Date::use(CarbonImmutable::class)`; disk `proofs` di `config/filesystems.php`; `config/temukampus.php`.
- **2.7 Bahasa.** `php artisan lang:publish`; buat `lang/id/` (validation, auth, passwords, pagination) dan `lang/id/registration.php`. Bila ada paket terjemahan Laravel yang kompatibel dengan Laravel 13, boleh dipakai; jika tidak, tulis manual.
- **2.9 Verifikasi.** `php artisan migrate:fresh --seed` sukses; tinker: `Event::factory()->paid()->has(Registration::factory()->count(3))->create()`; test relasi dasar.

### Jalur B — Design token & komponen dasar
- **2.8 Token & komponen.** Ikuti `04-DESIGN.md`: isi `@theme` di `app.css` (warna, font, radius, bayangan, ukuran), buat komponen dasar `x-button`, `x-input`, `x-label`, `x-select`, `x-badge`, `x-status-pill`, `x-card`, `x-modal` (Alpine), `x-toast`, `x-empty-state`, halaman internal `/_dev/komponen` (hanya local) sebagai katalog visual.

**Selesai bila:** `migrate:fresh --seed` hijau, test model hijau, katalog komponen tampil benar di mobile/desktop (Jalur B).

**Prompt A (2.2c):**
> Kerjakan sub-step 2.2c. Buat migration `events`, `event_faculties`, `event_study_programs` persis sesuai `docs/02-ARCHITECTURE.md` §5.2 (nama kolom, tipe, nullability, FK, indeks, soft delete). Jangan membuat model dulu. Setelah itu jalankan `php artisan migrate:fresh` dan tampilkan `SHOW CREATE TABLE events`. Laporkan bila ada ketidaksesuaian dengan dokumen.

**Prompt B (2.8):**
> Kerjakan 2.8. Baca `docs/04-DESIGN.md` seluruhnya. Terapkan token di `resources/css/app.css` memakai `@theme`, pasang font via fontsource, dan buat komponen Blade dasar yang tercantum. Buat halaman `/_dev/komponen` (hanya environment local) yang menampilkan semua varian dan state (default, hover, focus, disabled, error). Dilarang memakai hex langsung di view.

---

## Fase 3 — Enam halaman UTS (P4)

**Pemimpin:** B. **Tujuan:** layout utama + enam halaman Blade konsisten, memakai data seeder (bukan dummy statis bila bisa).

- **3.1 Layout.** `layouts/app` (header: logo, pencarian, navigasi, menu akun; footer; slot `@yield/@stack`), `layouts/panel` (sidebar untuk panitia & superadmin), `layouts/auth` (split card). Tangani navigasi aktif, menu mobile (Alpine), dan flash message → toast.
- **3.2 Komponen halaman.** `x-event-card` (poster 4:5, badge, sisa kuota), `x-ticket` (tiket perforasi), `x-stepper`, `x-stat`, `x-table` responsif (menjadi kartu di mobile), `x-tabs`, `x-pagination`.
- **3.3 Halaman (satu PR per halaman):**
  1. **Beranda `/`** — hero dengan pencarian, chip filter, "Segera berlangsung", "Ber-SKP", daftar terbaru (query nyata dengan scope `visible()->upcoming()`).
  2. **Detail event `/e/{slug}`** — poster, info, syarat peserta, panel CTA (boleh statis dulu: logika CTA penuh di 7.5).
  3. **Login & Registrasi** — form Blade (belum terhubung Fortify; hubungkan di fase 4). Registrasi dengan pilihan jenis akun dan NIM.
  4. **Tiket Saya `/tiket`** — tab + daftar tiket (data seeder).
  5. **Form event panitia** (wizard 4 langkah) **atau** daftar event panitia (pilih satu; wizard lebih berkesan).
  6. **Dashboard Superadmin `/admin`** — kartu statistik + daftar pengajuan terbaru.
- **3.4 QA responsif & aksesibilitas.** 360 / 768 / 1024 / 1440 px; fokus keyboard; kontras; screenshot untuk laporan.
- **3.5 Checklist pengumpulan UTS.** Enam halaman memakai satu layout; navigasi konsisten; `php artisan migrate:fresh --seed` berjalan di laptop mana pun; README berisi cara menjalankan di Laragon; konfirmasi pilihan enam halaman dengan dosen.

**Selesai bila:** enam halaman tampil konsisten, data berasal dari database seeder, layout utama dipakai bersama.

**Prompt (contoh 3.3 #1):**
> Kerjakan 3.3 halaman Beranda. Baca `docs/04-DESIGN.md` §6.1 (wireframe beranda). Buat `HomeController`, view `pages/public/home.blade.php` memakai `layouts/app` dan komponen `x-event-card`. Data: 3 section dari `Event::visible()->...` dengan eager loading (organization, category) dan `withCount` registrasi aktif, tanpa N+1. Sertakan empty state. Tambahkan feature test bahwa event hidden/draft tidak muncul.

---

## Fase 4 — Autentikasi & profil NIM

**Pemimpin:** A (logika), B (view).

- **4.1 Pasang Fortify.** `composer require laravel/fortify`, `php artisan fortify:install`; hapus migration 2FA; nonaktifkan fitur 2FA; aktifkan registration, resetPasswords, emailVerification, updatePasswords. `User implements MustVerifyEmail`.
- **4.2 Hubungkan view.** `Fortify::loginView/registerView/requestPasswordResetLinkView/resetPasswordView/verifyEmailView` → Blade dari 3.3. Pesan error Indonesia.
- **4.3 Registrasi + NIM** (krusial → sub-step):
  - **4.3a** `App\Support\Nim` + unit test (ARCHITECTURE §7.1).
  - **4.3b** `CreateNewUser`: validasi kondisional (UMB wajib NIM unik 11 digit; eksternal wajib institusi), lookup prodi, isi `cohort_year`, `account_type`, `role=user`.
  - **4.3c** UI: toggle jenis akun (Alpine), pratinjau langsung "Prodi: Teknik Informatika · Angkatan 2024" saat NIM diketik (endpoint kecil atau JS murni dari data prodi yang di-embed).
  - **4.3d** Test: contoh `41524010001`, NIM tidak valid, prefiks tak dikenal, NIM duplikat, eksternal tanpa NIM.
- **4.4 Verifikasi email.** Halaman pemberitahuan, kirim ulang (throttle), middleware `verified` pada rute daftar & ajukan penyelenggara.
- **4.5 Akun suspended.** `Fortify::authenticateUsing` menolak; middleware `active` menendang sesi aktif; test.
- **4.6 Profil.** `/profil`: ubah nama, WA (normalisasi `08..`/`+62..`), password; NIM read-only dengan keterangan; indikator "Profil lengkap".
- **4.7 Middleware.** `EnsureRole`, `EnsureActive`, `EnsureProfileComplete`, alias di `bootstrap/app.php`.
- **4.8 Rate limit.** `RateLimiter::for('login'|'register'|'upload')` di `AppServiceProvider`.
- **4.9 `intended`.** Setelah login/registrasi kembali ke halaman event sebelumnya.

**Selesai bila:** registrasi UMB/eksternal, login, verifikasi email, reset password, profil, suspend berfungsi dan teruji.

**Prompt (4.3b):**
> Kerjakan 4.3b. Implementasikan `App\Actions\Fortify\CreateNewUser` sesuai PRD FR-AUTH-001/002 dan BR-01..03 serta `docs/02-ARCHITECTURE.md` §7.1. Gunakan `App\Support\Nim` yang sudah ada. Validasi kondisional berdasarkan `account_type`. Prodi tak dikenal → `study_program_id = null` (jangan gagal). `role` selalu `user`. Tulis Pest feature test untuk lima kasus di PRD acceptance FR-AUTH-001/002.

---

## Fase 5 — Alur penyelenggara

**Pemimpin:** A + C.

- **5.1 Form pengajuan** `/ajukan-penyelenggara`: pilih organisasi yang ada **atau** usul organisasi baru (nama, tipe, fakultas/prodi bila relevan) + alasan; tampilkan status pengajuan terakhir.
- **5.2 `SubmitOrganizerApplication`** (BR: satu pending): transaksi dengan `lockForUpdate` pada user; notifikasi ke Superadmin (badge angka).
- **5.3 Tinjau pengajuan** `/admin/pengajuan`: tabel + detail; `ApproveOrganizerApplication` (ARCHITECTURE §7.6) dan `RejectOrganizerApplication` (catatan wajib); email ke pengaju.
- **5.4 Organisasi.** Halaman publik `/o/{slug}`; form ubah profil (owner) + upload logo (diproses ke WebP).
- **5.5 Org switcher** untuk admin multi-organisasi (simpan org aktif di session; validasi keanggotaan di server).
- **5.6 Test.** Satu pending, approve membuat org+member+role, reject butuh catatan, user non-superadmin 403, re-apply setelah ditolak.

**Selesai bila:** user biasa dapat menjadi admin lewat persetujuan dan masuk `/panitia`.

---

## Fase 6 — Manajemen event

**Pemimpin:** B (UI wizard) + A (Action).

- **6.1 `EventPolicy`** + test akses lintas organisasi (IDOR).
- **6.2 Wizard 4 langkah** (Alpine, satu form/satu request di akhir atau per langkah draft-simpan):
  1. **Info** (judul, ringkasan, deskripsi Markdown dengan pratinjau, kategori, poster)
  2. **Waktu & tempat** (format, lokasi/URL online, mulai/selesai, jendela pendaftaran)
  3. **Peserta & kuota** (audience, fakultas/prodi multi-pilih, angkatan min/max, kuota, SKP, sertifikat, link WA)
  4. **Pembayaran** (gratis/berbayar, harga, rekening, QRIS, kode unik, instruksi)
- **6.3 Action & FormRequest.** `CreateEvent`, `UpdateEvent` (BR-14, BR-19..21), slug unik (BR-25), sanitasi Markdown (BR-26).
- **6.4 Poster.** Upload → validasi → resize varian 800/1200 WebP → simpan di disk `public` (lihat ARCHITECTURE §12). Verifikasi API pemrosesan gambar di dokumentasi Laravel 13; cadangan `intervention/image` setelah persetujuan tim.
- **6.5 Eligibility builder UI.** Pilih audience; bila `restricted` tampil multi-select fakultas & prodi (dikelompokkan per fakultas) + angkatan; ringkasan kalimat otomatis ("Khusus: Teknik Informatika, angkatan 2023–2024").
- **6.6 Pengaturan pembayaran.** Validasi kondisional; unggah QRIS; pratinjau "Peserta akan melihat: Rp 25.137 (dengan kode unik)".
- **6.7 Publikasi.** Validasi kelengkapan (BR-19, BR-21); halaman **pratinjau** sebelum publish; `PublishEvent` mengisi `published_at`; `CancelEvent` + email ke peserta aktif; batal-publikasi hanya bila 0 pendaftaran (BR-28).
- **6.8 Daftar & dashboard panitia.** `/panitia/acara` (tabel dengan status, pendaftar, menunggu verifikasi, kuota) dan `/panitia` (ringkasan).
- **6.9 Test.** Policy, edit-lock BR-14, validasi publish, slug unik, event gratis membersihkan field pembayaran.

**Selesai bila:** panitia dapat membuat, pratinjau, publish, mengubah, dan membatalkan event dengan semua pengaturan.

**Prompt (6.3):**
> Kerjakan 6.3. Buat `CreateEvent` dan `UpdateEvent` di `app/Actions/Events` plus `StoreEventRequest`/`UpdateEventRequest`. Terapkan BR-14, BR-19, BR-20, BR-21, BR-25, BR-26 dari `docs/01-PRD.md`. Event selalu dimiliki organisasi aktif milik user (validasi keanggotaan di server). Jangan percaya `price`/`status`/`organization_id` dari input tanpa validasi. Tambahkan Pest test untuk setiap aturan.

---

## Fase 7 — Katalog & detail event

**Pemimpin:** B + A.

- **7.1 Scope & query.** `visible()`, `upcoming()`, `search()`, filter scope (`freeOnly`, `withSkp`, `inCategory`, `format`, `ofOrganization`), `eligibleFor(User)` (setara EligibilityChecker; test data-driven yang sama).
- **7.2 Beranda.** Tiga sorotan + "Cocok untuk kamu" bila login (cache 60 dtk untuk bagian publik).
- **7.3 `/acara`.** Form filter GET (chip & select), parameter di URL, pagination 12, empty state yang membantu ("Tidak ada event yang cocok. Coba hapus filter X").
- **7.4 `x-event-card`.** Badge harga/SKP/syarat, sisa kuota dari `withCount`, status pendaftaran.
- **7.5 Detail + CTA** (krusial → sub-step): **7.5a** `RegistrationGate` service (menghasilkan state + pesan sesuai PRD 7.4.1); **7.5b** view panel CTA; **7.5c** test setiap cabang (11 state).
- **7.6 Berbagi.** Tombol salin & WhatsApp, meta OG/Twitter (`og:title/description/image` dari poster varian 1200), `.ics` (`IcsBuilder` + unit test).
- **7.7 Halaman organisasi** (event mendatang & arsip).
- **7.8 (setelah UTS & restu dosen) Livewire `CatalogFilters`** — filter reaktif; fallback tanpa JS tetap bekerja.
- **7.9 Performa.** Debugbar: jumlah query halaman `/` & `/acara` ≤ 8 dan konstan terhadap jumlah event.

**Selesai bila:** katalog cepat, filter akurat, CTA benar di 11 kondisi, pratinjau link WhatsApp tampil dengan poster.

---

## Fase 8 — Pendaftaran inti (paling kritis)

**Pemimpin:** A (dengan review dua anggota lain).

- **8.1 Service** (masing-masing dengan unit test):
  - **8.1a** `EligibilityChecker` (ARCHITECTURE §7.2)
  - **8.1b** `UniqueCodeGenerator` (§7.3)
  - **8.1c** `ProofStorage` (validasi mime asli, nama acak, SHA-256, hapus) + `TicketCode::generate()`
- **8.2 `RegisterToEvent`** (§7.4) — kerjakan berurutan:
  - **8.2a** kerangka transaksi + lock + guard jendela/status event
  - **8.2b** eligibility + duplikat/daftar ulang (BR-07, BR-11)
  - **8.2c** kuota (BR-06) setelah lock
  - **8.2d** cabang berbayar/gratis, kode unik, simpan registrasi + log transisi
  - **8.2e** pembersihan file bila gagal; notifikasi setelah commit
  - **8.2f** test konkurensi (dua proses, kuota 1 sisa 1 → tepat satu sukses)
- **8.3 Halaman pendaftaran** `/e/{slug}/daftar`: ringkasan event, data profil read-only, nominal, rekening/QRIS dengan tombol salin, dropzone bukti (pratinjau, validasi sisi klien yang hanya kemudahan), persetujuan data. State loading saat submit; cegah klik ganda.
- **8.4 Halaman tiket** `/tiket/{kode}`: `x-ticket`, stepper, stempel status, link WA (hanya confirmed, BR-13), tombol batalkan & unggah ulang.
- **8.5 Tiket Saya** (data nyata): tab, urutan, empty state.
- **8.6 `CancelRegistration`** (BR-12) + konfirmasi modal + test (kuota & kode unik dilepas).
- **8.7 `ResubmitProof`** untuk `needs_revision`.
- **8.8 Notifikasi** `RegistrationSubmitted`, `RegistrationConfirmed` (queued, afterCommit).
- **8.9 Test lengkap** sesuai ARCHITECTURE §14 (area Pendaftaran, Kode unik, Transisi, Daftar ulang, Privasi).

**Selesai bila:** seluruh test BR-04..BR-13 hijau; uji manual dari dua browser pada kuota terakhir.

**Prompt (8.2c):**
> Kerjakan 8.2c saja. Di `RegisterToEvent`, setelah event terkunci dan eligibility/duplikat lolos, hitung pendaftaran aktif dengan `Registration::active()` dan tolak dengan `RegistrationException::full()` bila `quota` tidak null dan jumlah ≥ quota (BR-06). Jangan mengubah bagian lain. Tambahkan Pest test: kuota 2 dengan 2 aktif → ditolak; kuota 2 dengan 1 pending + 1 cancelled → diterima; kuota null → diterima. Jelaskan mengapa penghitungan harus setelah `lockForUpdate`.

---

## Fase 9 — Verifikasi pembayaran & daftar hadir

**Pemimpin:** A + B.

- **9.1 Tabel peserta** `/panitia/acara/{id}/peserta`: filter status, cari nama/NIM, urut; ringkasan angka.
- **9.2 Route bukti terotorisasi** (`viewProof`): stream dari disk `proofs` dengan header aman; test pengguna lain/panitia org lain = 403/404.
- **9.3 Antrean verifikasi** (Blade dulu): dua panel (kiri daftar `pending_verification` & `needs_revision`, kanan pratinjau bukti + data + nominal seharusnya), navigasi item berikutnya setelah aksi.
- **9.4 Aksi.** `ApproveRegistration`, `RequestRevision`, `RejectRegistration`: policy `verify`, validasi transisi §6.1, alasan wajib untuk revisi/tolak (dengan template alasan cepat), log, notifikasi.
- **9.5 Petunjuk anti-penipuan.** Tampilkan peringatan hash duplikat (BR-22) dan pencocokan nominal (`amount_due`) agar mudah dicocokkan dengan mutasi.
- **9.6 Ekspor CSV** peserta confirmed (`streamDownload`, tanpa memuat semua ke memori).
- **9.7 Daftar hadir PDF** (`composer require barryvdh/laravel-dompdf`, cek kompatibilitas): `AttendanceSheet` (ARCHITECTURE §7.8), tata letak A4, ikon/teks jelas untuk dicetak hitam-putih.
- **9.8 (v1.5)** Pintasan keyboard, bulk approve, Livewire `VerificationQueue`, check-in digital `CheckInList`.
- **9.9 Test.** Semua transisi, otorisasi lintas organisasi, CSV hanya confirmed, PDF terbentuk (status 200 + `application/pdf`).

**Selesai bila:** panitia menyelesaikan siklus verifikasi dari daftar sampai daftar hadir cetak tanpa menyentuh database manual.

---

## Fase 10 — Superadmin & moderasi

**Pemimpin:** C.

- **10.1 Dashboard** (statistik dengan query efisien + cache singkat).
- **10.2 Event.** Daftar + filter; `HideEvent`/`UnhideEvent` (alasan wajib, log, email ke owner); banner di sisi panitia.
- **10.3 Pengguna.** Cari NIM/email/nama; `SuspendUser`/`UnsuspendUser`; daftar "prodi tak dikenal"; `CorrectNim` (alasan wajib, log, validasi ulang NIM).
- **10.4 Organisasi.** Suspend/aktifkan.
- **10.5 Master data.** CRUD fakultas, prodi (kode 3 digit unik), kategori; hapus ditolak bila masih dipakai.
- **10.6 Log moderasi** (filter aksi/aktor/tanggal).
- **10.7 Test.** Akses hanya superadmin; efek hide (BR-15) dan suspend (BR-16).

---

## Fase 11 — Notifikasi & email

- **11.1 Tema email.** Publikasikan tema Markdown mail Laravel, atur warna/logo sesuai DESIGN §9, bahasa Indonesia.
- **11.2 Daftar notifikasi** sesuai PRD 7.8; semua `ShouldQueue` + `afterCommit`.
- **11.3 Ketahanan.** `tries`, `backoff`, penanganan `failed_jobs`, halaman status tiket sebagai sumber kebenaran (jangan bergantung pada email).
- **11.4 Uji kirim nyata** ke SMTP staging (mis. Mailpit di dev; layanan SMTP di staging).
- **11.5 (v1.5)** Notifikasi in-app (`notifications` table) + pengumuman massal.

---

## Fase 12 — Hardening & kualitas

- **12.1 Audit keamanan** memakai checklist ARCHITECTURE §13; coba serangan IDOR manual pada setiap route `{registration}`/`{event}`.
- **12.2 Aksesibilitas.** Navigasi keyboard penuh, label form, kontras, `alt`, `prefers-reduced-motion`; uji dengan Lighthouse + pembaca layar singkat.
- **12.3 Performa.** Lighthouse mobile ≥ 90 pada `/` dan `/e/{slug}`; kompresi gambar; `php artisan optimize`.
- **12.4 Halaman statis & error.** 403/404/419/500 bertema, kebijakan privasi, syarat penggunaan, bantuan singkat.
- **12.5 Data demo.** Perkaya `DemoSeeder` agar demo ke dosen/pilot memukau dan realistis.
- **12.6 Command retensi** (`proofs:purge`) + jadwal; test.
- **12.7 Pengujian beban sederhana** pada pendaftaran (script paralel) untuk memastikan tidak ada pendaftaran melebihi kuota.
- **12.8 Dokumentasi.** README (cara menjalankan di Laragon), panduan panitia (PDF satu halaman), panduan Superadmin.

---

## Fase 13 — Deploy & pilot

- **13.1 Pilih hosting** (ARCHITECTURE §17); siapkan domain & HTTPS.
- **13.2 Environment production.** `.env` aman, `APP_DEBUG=false`, SMTP nyata, backup DB harian (+ salinan `storage/app/private`).
- **13.3 Proses latar.** Queue worker (Supervisor/systemd), cron scheduler.
- **13.4 Rilis.** `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan optimize`, `storage:link`, seed master data + superadmin.
- **13.5 Uji asap (smoke).** Jalankan J1–J5 dari PRD di production.
- **13.6 Pilot.** Satu event nyata (mis. OASE) dengan Google Form sebagai cadangan; kumpulkan waktu verifikasi, kendala, saran.
- **13.7 Izin & komunikasi.** Konsultasi kemahasiswaan; sebarkan panduan ke ormawa.

---

## Backlog setelah MVP

| Item | Versi |
|---|---|
| Form builder kustom + jawaban di tabel peserta | v1.5 |
| Check-in digital, bulk approve, pintasan keyboard | v1.5 |
| Pengumuman massal, notifikasi in-app | v1.5 |
| Gandakan event, owner mengundang staf | v1.5 |
| Login Google, email kampus sebagai verifikasi tambahan | v1.5 |
| QR tiket + scan check-in | v2 |
| Sertifikat otomatis dari kehadiran | v2 |
| OG image otomatis, rekomendasi event, impor mutasi rekening | v2 |

---

## Lampiran A — Prompt pembuka sesi Antigravity (salin-tempel)
> Kamu adalah engineer Laravel senior di proyek TemuKampus. Baca `AGENTS.md`, lalu bagian yang relevan dari `docs/01-PRD.md`, `docs/02-ARCHITECTURE.md`, `docs/04-DESIGN.md`. Hari ini kita mengerjakan **sub-step <NOMOR>** dari `docs/03-IMPLEMENTATION-PLAN.md`. Mulai dengan rencana singkat (file yang akan dibuat/diubah, aturan bisnis yang tersentuh, risiko). Tunggu persetujuanku sebelum menulis kode bila rencana menyentuh skema, otorisasi, atau pembayaran. Setelah selesai: jalankan pint, phpstan, test; laporkan hasil dan langkah verifikasi manual.

## Lampiran B — Prompt peninjauan kode (untuk agent kedua)
> Review diff cabang ini terhadap `docs/01-PRD.md` (BR-xx yang relevan) dan `docs/02-ARCHITECTURE.md`. Cari: pelanggaran aturan bisnis, celah otorisasi/IDOR, race condition, N+1, kebocoran data pribadi (NIM, WA, bukti bayar, link grup), input yang dipercaya tanpa validasi, test yang kurang. Urutkan temuan berdasarkan tingkat keparahan dan sertakan baris kode serta perbaikan yang disarankan. Jangan mengubah kode.

## Lampiran C — Pemecahan masalah Laragon
| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `temukampus.test` tidak terbuka | Auto virtual host mati / hosts belum diperbarui | Menu Laragon → Apache/Nginx → **Reload**; jalankan Laragon sebagai Administrator |
| `php -v` versi lama | PATH menunjuk PHP lain | Menu → Tools → Path → Add Laragon to Path; tutup & buka terminal |
| `composer` error "extension missing" | Ekstensi belum aktif | Menu → PHP → Extensions → centang, reload |
| `storage:link` gagal | Windows butuh hak symlink | Jalankan terminal sebagai Administrator |
| Gambar poster 404 | `storage:link` belum dibuat | Jalankan sekali; cek `public/storage` |
| Port 3306 bentrok | MySQL lain berjalan (XAMPP) | Hentikan XAMPP atau ubah port MySQL di Laragon |
| `npm run dev` tidak memuat CSS | Vite HMR host salah | Atur `server`/`hmr` di `vite.config.js` atau pakai `npm run build` |
| Upload > 2 MB gagal | `upload_max_filesize` kecil | Naikkan di `php.ini` (≥ 8M) dan `post_max_size`; reload |
| Email tidak keluar | `MAIL_MAILER=log` | Lihat `storage/logs/laravel.log` atau pasang Mailpit dan ubah `.env` |
| Antrean tidak jalan | Worker tidak aktif | Jalankan `php artisan queue:listen --tries=1` |
