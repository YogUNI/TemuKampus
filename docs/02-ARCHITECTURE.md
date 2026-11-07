# TemuKampus — Architecture & Technical Specification

Dokumen ini adalah **sumber kebenaran teknis**: stack, struktur kode, ERD, state machine, algoritma, route, dan otorisasi. Aturan bisnis ada di `01-PRD.md` (ID `BR-xx`). Jika ada konflik, hentikan pekerjaan dan putuskan bersama; jangan diam-diam mengubah salah satunya.

Daftar isi: 1 Stack · 2 Environment Laragon · 3 Struktur proyek · 4 Konvensi kode · 5 Database (ERD) · 6 State machine · 7 Algoritma inti · 8 Sequence & flow · 9 Use case · 10 Route · 11 Otorisasi · 12 Penyimpanan file · 13 Keamanan · 14 Testing · 15 Performa · 16 Konfigurasi & operasional · 17 Deployment

---

## 1. Stack teknologi

> **Keamanan PHP:** pada 21 Oktober 2026 PHP menambal dua celah kritis (CVE-2026-109618 dan CVE-2026-109619, eksekusi kode jarak jauh tanpa login). Tim memakai **PHP 8.5.12 atau lebih baru**; jangan memakai versi lebih lama. Lihat `09-DEV-WORKFLOW-DATABASE.md` §9.
>
> Status versi dicek pada **25 Oktober 2026**. Laravel 13 dirilis 17 Maret 2026, membutuhkan PHP 8.3–8.5, dan menerima perbaikan bug sampai Q3 2027 serta patch keamanan sampai Maret 2028. Seri rilis saat dokumen ini ditulis: 13.3x. Pasang versi stabil terbaru lewat Composer (`^13.0`) dan **kunci** dengan `composer.lock` yang di-commit supaya semua laptop sama. Laravel 12 hanya menerima patch keamanan, jadi **jangan** dipakai untuk proyek baru.

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Bahasa | **PHP 8.5** (wajib ≥ 8.5.12) | Didukung Laravel 13; seri terbaru dengan umur dukungan terpanjang; patch keamanan Okt 2026 |
| Framework | **Laravel 13.x** | Wajib dari dosen; versi mayor terbaru |
| Auth | **Laravel Fortify** (headless) + view Blade buatan sendiri | Starter kit resmi Laravel 12+ memakai Fortify; Breeze/Jetstream tidak diperbarui lagi. Dengan Fortify tampilan 100% milik kita (sesuai syarat "halaman Blade") dan logika auth (registrasi, reset password, verifikasi email, rate limit) tetap teruji |
| Database | **MySQL 8** (Laragon) | Relasional, sesuai kebutuhan transaksi + `lockForUpdate` |
| Frontend build | **Vite** (bawaan skeleton) + **Tailwind CSS v4** | Skeleton Laravel terbaru sudah memakai Tailwind v4 lewat plugin Vite; konfigurasi token lewat CSS `@theme` |
| Interaktivitas ringan | **Alpine.js** | Modal, dropdown, wizard, preview upload tanpa framework berat |
| Interaktivitas lanjutan | **Livewire 4** — hanya komponen di §4.5, setelah UTS | Filter reaktif & antrean verifikasi lebih enak; konfirmasi dosen dulu |
| Font | `@fontsource-variable/*` (self-host lewat npm) | Tanpa CDN: cepat, privat, jalan offline |
| Testing | **Pest 5** (butuh PHP 8.4+; PHPUnit 13 sebagai basis) | Sintaks ringkas, cocok untuk feature test aturan bisnis |
| Kualitas | **Laravel Pint** (gaya), **Larastan** (analisis statis, level ≥ 6) | Konsistensi tim + tangkap bug lebih awal |
| Dev tooling | **Laravel Pail** (tail log), **Laravel Boost** (MCP + dokumentasi untuk agent), Debugbar (dev saja) | Boost membantu agent memakai API Laravel 13 yang benar |
| Gambar | Fitur Image bawaan Laravel (sejak 13.20) untuk resize/convert; cadangan: `intervention/image` | Satu dependensi lebih sedikit; **verifikasi API di dokumentasi sebelum dipakai** |
| PDF | `barryvdh/laravel-dompdf` (daftar hadir) | Tanpa Chromium; cukup untuk tabel sederhana. Cek kompatibilitas Laravel 13 saat `composer require` |
| Ekspor | CSV streaming bawaan (`response()->streamDownload`) | MVP cukup CSV; XLSX opsional v1.5 |
| Queue | `database` driver | Tanpa Redis; cukup untuk skala awal |
| Mail (dev) | Mailpit/log driver | Lihat §2 |

**Tidak dipakai (disengaja):** Filament (tampilan seragam, bukan Blade buatan sendiri), Inertia/React/Vue (di luar syarat dosen), Flux UI (tampilan generik), Spatie Permission (3 role sederhana cukup enum + policy), Breeze/Jetstream (deprecated).

---

## 2. Environment lokal (Laragon, Windows)

### 2.1 Prasyarat
| Alat | Versi | Cek |
|---|---|---|
| Laragon Full (v8) | terbaru | Menu Laragon terbuka |
| PHP | **8.5.12+** | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | LTS terbaru (22+) | `node -v` |
| MySQL | 8.x (bawaan Laragon) | HeidiSQL/`mysql -V` |
| Git | terbaru | `git --version` |

Jika PHP bawaan Laragon masih 8.2 atau lebih lama, tambahkan PHP 8.5.12+ (Pilih build sesuai web server Laragon: **Thread Safe (TS)** bila memakai **Apache** (default; terlihat sebagai `[TS]` di judul jendela Laragon, mis. `php-8.5.12-Win32-vs17-x64`), **Non-Thread Safe (NTS)** bila memakai **Nginx** (mis. `php-8.5.12-nts-Win32-vs17-x64`). Unduh zip x64 dari windows.php.net/download lalu ekstrak ke `C:\laragon\bin\php\` dengan nama folder seperti contoh), kemudian pilih lewat **Menu Laragon → PHP → Version**. Laragon me-reload Apache/Nginx otomatis.

### 2.2 Ekstensi PHP yang dibutuhkan
`mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `curl`, `zip`, `intl`, `gd` (resize gambar + dompdf), `exif` (opsional), `sodium`. Aktifkan lewat **Menu → PHP → Extensions**.

### 2.3 Virtual host otomatis
Taruh proyek di `C:\laragon\www\temukampus` → Laragon membuat `http://temukampus.test` (Auto Virtual Hosts aktif). Jalankan terminal **Laragon Terminal** atau PowerShell yang PATH-nya sudah mengandung Laragon.

### 2.4 Perintah harian
```powershell
npm run dev                          # Vite
php artisan queue:listen --tries=1   # worker email/job
php artisan pail                     # tail log
php artisan schedule:work            # scheduler (dev)
php artisan storage:link             # sekali; buka terminal sebagai Administrator bila gagal
vendor\bin\pint ; vendor\bin\phpstan analyse ; php artisan test
```
`composer run dev` (bila tersedia di skeleton) menjalankan beberapa proses sekaligus, tetapi di Laragon web server sudah ada sehingga **tidak perlu** `php artisan serve`.

---

## 3. Struktur proyek

```
temukampus/
├─ AGENTS.md                      # aturan untuk agent (≤ 12.000 karakter)
├─ docs/                          # 01-PRD, 02-ARCHITECTURE, 03-PLAN, 04-DESIGN
├─ app/
│  ├─ Actions/
│  │  ├─ Fortify/                 # CreateNewUser, ResetUserPassword (NIM logic)
│  │  ├─ Organizer/               # SubmitOrganizerApplication, ApproveOrganizerApplication, RejectOrganizerApplication
│  │  ├─ Events/                  # CreateEvent, UpdateEvent, PublishEvent, CancelEvent, DuplicateEvent
│  │  ├─ Registrations/           # RegisterToEvent, CancelRegistration, ResubmitProof, ApproveRegistration, RequestRevision, RejectRegistration, CheckInRegistration
│  │  └─ Moderation/              # HideEvent, UnhideEvent, SuspendUser, UnsuspendUser, CorrectNim
│  ├─ Console/Commands/           # PurgeExpiredProofs, PruneUnverifiedUsers
│  ├─ Enums/                      # Role, AccountType, UserStatus, OrganizationType, OrganizationStatus, OrganizationRole,
│  │                              # ApplicationStatus, EventStatus, EventFormat, Audience, RegistrationStatus, FormFieldType
│  ├─ Exceptions/                 # RegistrationException (kode + pesan Indonesia)
│  ├─ Http/
│  │  ├─ Controllers/{Public,Participant,Organizer,Admin}/
│  │  ├─ Middleware/              # EnsureRole, EnsureActive, EnsureProfileComplete
│  │  └─ Requests/                # FormRequest per aksi
│  ├─ Livewire/                   # (post-UTS) CatalogFilters, VerificationQueue, CheckInList
│  ├─ Models/                     # User, Faculty, StudyProgram, Organization, OrganizationMember, OrganizerApplication,
│  │                              # Category, Event, EventFormField, Registration, RegistrationStatusLog, ModerationLog
│  ├─ Notifications/              # RegistrationConfirmed, RevisionRequested, RegistrationRejected, ApplicationReviewed, EventCancelled, ...
│  ├─ Policies/                   # EventPolicy, RegistrationPolicy, OrganizationPolicy, OrganizerApplicationPolicy, UserPolicy
│  ├─ Services/                   # EligibilityChecker, UniqueCodeGenerator, ProofStorage, IcsBuilder, AttendanceSheet
│  └─ Support/                    # Nim (parser), Rupiah (formatter), Markdown (safe renderer)
├─ config/                        # filesystems.php (disk "proofs"), temukampus.php (retensi, batas upload)
├─ database/{migrations,factories,seeders}/
├─ lang/id/                       # validation, auth, passwords, pesan domain
├─ resources/
│  ├─ css/app.css                 # @import "tailwindcss"; @theme { token desain }
│  ├─ js/app.js                   # Alpine + util kecil
│  └─ views/
│     ├─ layouts/{app,panel,auth}.blade.php
│     ├─ components/              # x-event-card, x-badge, x-status-pill, x-ticket, x-button, x-input, x-dropzone, ...
│     ├─ pages/{public,participant,organizer,admin}/
│     ├─ auth/ emails/ errors/
├─ routes/web.php                 # dikelompokkan: publik, auth, panitia, admin
├─ tests/{Feature,Unit}/
├─ storage/app/private/proofs/    # bukti bayar (TIDAK publik)
└─ phpstan.neon, pint.json, .env.example
```

---

## 4. Konvensi kode

### 4.1 Layer
```mermaid
flowchart LR
    R[Route] --> M[Middleware<br/>auth, verified, active, role]
    M --> C[Controller<br/>tipis]
    C --> FR[FormRequest<br/>validasi + authorize]
    C --> P[Policy<br/>authorize]
    C --> A[Action<br/>logika bisnis + transaksi]
    A --> S[Service<br/>Eligibility, UniqueCode, ProofStorage]
    A --> MD[(Eloquent Models<br/>scopes, casts, enums)]
    A --> N[Notification<br/>queued]
    C --> V[Blade View<br/>components]
```

### 4.2 Aturan
1. **Controller** hanya: terima request tervalidasi → panggil Action → return view/redirect.
2. **Action**: satu kelas satu tujuan, metode `handle()`; transaksi di sini; melempar exception domain.
3. **Enum bertipe** untuk semua status/role/tipe; dicasting di model. Enum menyediakan `label()` (Indonesia) dan, bila relevan, `color()` untuk komponen badge.
4. **Scope Eloquent**: `Event::published()`, `upcoming()`, `ongoing()`, `visible()` (published & `hidden_at` null), `eligibleFor(User)`, `search(string)`; `Registration::active()` (3 status penghitung kuota).
5. **Tanpa magic string**: nama route, status, disk diakses lewat konstanta/enum/`config()`.
6. **N+1**: `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider`; eager load eksplisit.
7. **Uang**: integer rupiah; helper `Rupiah::format(25137)` → `Rp 25.137`.
8. **Waktu**: kolom datetime, cast `datetime`; tampilkan dengan Carbon locale `id` zona `Asia/Jakarta`.
9. **Pesan error domain** dalam Bahasa Indonesia lewat `lang/id/registration.php`.
10. **Mass assignment**: `$fillable` eksplisit; `role`, `status`, `nim`, `suspended_*` **tidak** fillable.
11. **Konfigurasi model = atribut PHP Laravel 13**: `#[Fillable]`, `#[Hidden]`, `#[Scope]` (metode scope tanpa prefix `scope`), `#[WithoutTimestamps]`; bukan properti `$fillable`/`$hidden`.
12. **Factory & data uji**: kolom yang sengaja tidak fillable diisi lewat `withProtected()` (trait `Database\Factories\Concerns\FillsProtectedColumns` → `forceFill`) **hanya di factory**; proteksi mass assignment di kode aplikasi tidak pernah dilonggarkan (`Model::unguarded` dilarang).

### 4.3 Middleware (alias di `bootstrap/app.php`)
| Alias | Fungsi |
|---|---|
| `active` | Tolak akun `suspended` (logout + pesan) |
| `role:admin,superadmin` | Cek role (enum) |
| `profile.complete` | Pastikan profil lengkap (FR-AUTH-008) sebelum daftar event |
| `verified` | Bawaan Laravel (email terverifikasi) |
| `throttle:*` | Rate limit bernama: `login`, `register`, `upload` |

### 4.4 Fortify
- `config/fortify.php`: aktifkan `registration`, `resetPasswords`, `emailVerification`, `updatePasswords`. **Nonaktifkan 2FA**, hapus migration 2FA yang di-publish (kolom 2FA tidak ada di ERD).
- `FortifyServiceProvider`: daftarkan `loginView`, `registerView`, `requestPasswordResetLinkView`, `resetPasswordView`, `verifyEmailView` ke Blade kita.
- `Fortify::authenticateUsing()` menolak akun `suspended` dengan pesan dari `suspended_reason`.
- `CreateNewUser` memanggil `Nim::tryParse`, mencari `StudyProgram` by kode, mengisi `cohort_year`, `faculty` diturunkan dari prodi.
- `User implements MustVerifyEmail`.

### 4.5 Livewire (setelah UTS, hanya ini)
`CatalogFilters` (filter + hasil reaktif, sinkron ke query string), `VerificationQueue` (antrean dua panel + pintasan), `CheckInList` (cari & tap hadir). Halaman lain tetap Blade murni. Komponen Livewire **dibenamkan** ke halaman Blade (`<livewire:... />`), bukan mengganti layout.

---

## 5. Database

### 5.1 ERD
```mermaid
erDiagram
    FACULTIES ||--o{ STUDY_PROGRAMS : has
    FACULTIES ||--o{ ORGANIZATIONS : "scope (opsional)"
    STUDY_PROGRAMS ||--o{ USERS : "program studi"
    STUDY_PROGRAMS ||--o{ ORGANIZATIONS : "scope (opsional)"
    USERS ||--o{ ORGANIZATION_MEMBERS : "anggota"
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : has
    USERS ||--o{ ORGANIZER_APPLICATIONS : submits
    ORGANIZATIONS ||--o{ ORGANIZER_APPLICATIONS : "target (opsional)"
    ORGANIZATIONS ||--o{ EVENTS : owns
    USERS ||--o{ EVENTS : "dibuat oleh"
    CATEGORIES ||--o{ EVENTS : classifies
    EVENTS ||--o{ EVENT_FACULTIES : restricts
    FACULTIES ||--o{ EVENT_FACULTIES : allowed
    EVENTS ||--o{ EVENT_STUDY_PROGRAMS : restricts
    STUDY_PROGRAMS ||--o{ EVENT_STUDY_PROGRAMS : allowed
    EVENTS ||--o{ EVENT_FORM_FIELDS : defines
    EVENTS ||--o{ REGISTRATIONS : receives
    USERS ||--o{ REGISTRATIONS : makes
    REGISTRATIONS ||--o{ REGISTRATION_STATUS_LOGS : logs
    USERS ||--o{ MODERATION_LOGS : performs

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        string account_type
        char nim UK
        bigint study_program_id FK
        smallint cohort_year
        string phone
        string institution_name
        string status
    }
    FACULTIES {
        bigint id PK
        string code UK
        string name
    }
    STUDY_PROGRAMS {
        bigint id PK
        bigint faculty_id FK
        char code UK
        string name
        string degree_level
        bool is_active
    }
    ORGANIZATIONS {
        bigint id PK
        string name
        string slug UK
        string type
        bigint faculty_id FK
        bigint study_program_id FK
        string status
    }
    ORGANIZATION_MEMBERS {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK
        string role
    }
    ORGANIZER_APPLICATIONS {
        bigint id PK
        bigint user_id FK
        bigint organization_id FK
        string proposed_org_name
        string status
        bigint reviewed_by FK
    }
    CATEGORIES {
        bigint id PK
        string name
        string slug UK
    }
    EVENTS {
        bigint id PK
        bigint organization_id FK
        bigint created_by FK
        bigint category_id FK
        string slug UK
        string title
        datetime start_at
        datetime end_at
        int quota
        bool is_paid
        int price
        string audience
        smallint skp_points
        string status
        datetime hidden_at
    }
    EVENT_FORM_FIELDS {
        bigint id PK
        bigint event_id FK
        string key
        string type
        bool is_required
    }
    REGISTRATIONS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        string ticket_code UK
        string status
        int amount_due
        smallint unique_code
        string payment_proof_path
        char payment_proof_hash
        datetime checked_in_at
    }
    REGISTRATION_STATUS_LOGS {
        bigint id PK
        bigint registration_id FK
        string from_status
        string to_status
        bigint actor_id FK
    }
    MODERATION_LOGS {
        bigint id PK
        bigint actor_id FK
        string action
        string target_type
        bigint target_id
    }
```
Tabel pivot `event_faculties(event_id, faculty_id)` dan `event_study_programs(event_id, study_program_id)` memakai primary key komposit. Tabel bawaan Laravel yang tetap dipakai: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`; `notifications` ditambahkan di v1.5.

### 5.2 Kamus data

**Konvensi:** semua tabel punya `id` (bigint unsigned), `created_at`, `updated_at` kecuali dinyatakan lain. FK memakai `constrained()`; aksi hapus dicatat pada kolom Catatan (`restrict` = tolak hapus, `cascade`, `null` = set null).

#### `users`
| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| name | varchar(120) | | |
| email | varchar(191) | | unique |
| email_verified_at | timestamp | ✔ | |
| password | varchar(255) | | hash |
| role | varchar(20) | | default `user`; enum Role; index |
| account_type | varchar(20) | | default `umb`; enum AccountType |
| nim | char(11) | ✔ | unique; wajib bila `umb` (validasi) |
| study_program_id | FK | ✔ | → study_programs, null; null + `umb` = "perlu ditinjau" |
| cohort_year | smallint unsigned | ✔ | diturunkan dari NIM |
| phone | varchar(20) | ✔ | format 08xx/+62; dinormalisasi |
| avatar_path | varchar(255) | ✔ | foto profil di disk public `avatars`, nama acak; fallback inisial |
| institution_name | varchar(150) | ✔ | untuk `external` |
| terms_accepted_at | timestamp | ✔ | persetujuan Syarat & Privasi saat registrasi |
| verification_code_hash | varchar(64) | ✔ | kode verifikasi email 6 angka (hash bcrypt), sekali pakai |
| verification_code_expires_at | timestamp | ✔ | TTL 60 menit; kunci setelah 5 percobaan salah |
| verification_attempts | smallint unsigned | ✔ | default 0 |
| status | varchar(20) | | default `active`; enum UserStatus; index |
| suspended_at | timestamp | ✔ | |
| suspended_reason | text | ✔ | |
| remember_token | varchar(100) | ✔ | |

Fakultas pengguna = `studyProgram->faculty` (tidak disimpan ulang).

#### `faculties`
`code` varchar(20) unique · `name` varchar(150)

#### `study_programs`
`faculty_id` FK restrict · `code` char(3) **unique** · `name` varchar(150) · `degree_level` varchar(10) null (`S1`, `D3`, `S2`) · `is_active` bool default true

#### `organizations`
| Kolom | Tipe | Catatan |
|---|---|---|
| name | varchar(150) | |
| slug | varchar(191) | unique |
| type | varchar(30) | enum OrganizationType: `bem_universitas`, `dpm`, `bem_fakultas`, `hima`, `ukm`, `ukk`, `kampus`, `lainnya` |
| faculty_id | FK null | null |
| study_program_id | FK null | null |
| logo_path | varchar(255) null | disk public |
| description | text null | |
| instagram | varchar(60) null | |
| contact_email | varchar(150) null | |
| status | varchar(20) | enum OrganizationStatus: `active`/`suspended`; default active |

#### `organization_members`
`organization_id` FK cascade · `user_id` FK cascade · `role` varchar(20) (`owner`/`staff`) · **unique(organization_id, user_id)**

#### `organizer_applications`
| Kolom | Tipe | Catatan |
|---|---|---|
| user_id | FK cascade | |
| organization_id | FK null | diisi bila bergabung ke organisasi yang ada |
| proposed_org_name | varchar(150) null | bila organisasi baru |
| proposed_org_type | enum OrganizationType null | |
| reason | text | wajib |
| status | varchar(20) | enum ApplicationStatus: `pending`/`approved`/`rejected`; default `pending`; index (user_id,status) |
| reviewed_by | FK users null | |
| reviewed_at | timestamp null | |
| review_note | text null | wajib saat ditolak |

Constraint "satu pending per user" ditegakkan di Action dengan mengunci baris user (`lockForUpdate`) — MySQL tidak mendukung partial unique index.

#### `categories`
`name` varchar(60) · `slug` varchar(80) unique · `sort_order` smallint default 0. Seed: Seminar, Workshop, Lomba, Kepanitiaan/Rekrutmen, Pelatihan, Olahraga, Seni & Budaya, Sosial, Lainnya.

#### `events`
| Kolom | Tipe | Catatan |
|---|---|---|
| organization_id | FK restrict | pemilik |
| created_by | FK users restrict | |
| category_id | FK null → null | |
| title | varchar(160) | |
| slug | varchar(191) | unique (BR-25); dapat diubah selama draf, terkunci setelah `published_at` terisi |
| summary | varchar(280) null | untuk kartu & OG description |
| description | text null | Markdown; wajib saat publish |
| poster_path | varchar(255) null | disk public |
| format | varchar(10) | `offline`/`online`/`hybrid` |
| location_name | varchar(160) null | |
| location_address | varchar(255) null | |
| online_url | text null | **encrypted cast**; BR-13 |
| start_at / end_at | datetime null | simpan UTC; null hanya untuk draf; wajib saat publish |
| registration_open_at | datetime null | default `published_at` |
| registration_close_at | datetime null | default `start_at` |
| quota | int unsigned null | null = tanpa batas |
| is_paid | bool | default false |
| price | int unsigned | default 0 (rupiah) |
| use_unique_code | bool | default true |
| payment_bank_name / payment_account_number / payment_account_name | varchar(100) / varchar(50) / varchar(150) null | |
| payment_qris_path | varchar(255) null | disk public (QRIS memang untuk dibayar) |
| payment_instructions | text null | |
| skp_points | smallint unsigned null | null = tanpa SKP |
| certificate_provided | bool | default false |
| audience | varchar(20) | enum Audience, default `umb_only` |
| cohort_min / cohort_max | smallint unsigned null | |
| wa_group_link | text null | **encrypted cast**; BR-13 |
| status | varchar(20) | `draft`/`published`/`cancelled`; default draft |
| published_at | timestamp null | |
| hidden_at | timestamp null | moderasi |
| hidden_by | FK users null | |
| hidden_reason | text null | |
| cancellation_reason | text null | alasan pembatalan oleh panitia (F-14) |
| cancelled_at | timestamp null | |
| cancelled_by | FK users null | user panitia yang membatalkan |
| deleted_at | timestamp null | soft delete |

Index: `(status, start_at)`, `organization_id`, `category_id`, `hidden_at`, `skp_points`, `slug` (unique), fulltext opsional `(title, summary)`.

#### `event_faculties` / `event_study_programs`
PK komposit `(event_id, faculty_id)` / `(event_id, study_program_id)`; FK cascade. **Tanpa** `created_at`/`updated_at`: pivot murni penghubung, tidak ada yang membacanya.

#### `event_form_fields` (v1.5)
`event_id` FK cascade · `key` varchar(60) (unique per event) · `label` varchar(160) · `type` varchar(20) (`text`,`textarea`,`select`,`radio`,`checkbox`,`number`) · `options` json null · `is_required` bool default false · `help_text` varchar(255) null · `sort_order` smallint default 0

#### `registrations`
| Kolom | Tipe | Catatan |
|---|---|---|
| event_id | FK restrict | |
| user_id | FK restrict | |
| ticket_code | varchar(16) | unique, mis. `TK-7F3KQ9` (tanpa karakter ambigu 0/O/1/I) |
| status | varchar(30) | enum RegistrationStatus; index (event_id, status); **default di aplikasi** `pending_verification` (atribut model, bukan default kolom) |
| amount_due | int unsigned | harga + kode unik |
| unique_code | smallint unsigned null | 1–999 |
| payment_proof_path | varchar(255) null | disk `proofs` |
| payment_proof_hash | char(64) null | SHA-256; index (event_id, payment_proof_hash) |
| proof_uploaded_at | timestamp null | |
| review_note | text null | alasan revisi/tolak |
| verified_by | FK users null | |
| verified_at | timestamp null | |
| answers | json null | v1.5 |
| consent_at | timestamp | persetujuan data; wajib untuk **semua** pendaftaran, termasuk event gratis |
| checked_in_at | timestamp null | |
| checked_in_by | FK users null | |
| cancelled_at | timestamp null | |

**unique(event_id, user_id)** · index `ticket_code` (unik **global**, bukan per event — kode dipakai mencari tiket tanpa tahu event-nya) · `deleted_at` pada `events` tidak menghapus pendaftaran (FK `restrict`).

Daftar ulang setelah `cancelled` **memakai baris yang sama** (status diubah), bukan baris baru — konsekuensi `unique(event_id, user_id)`; riwayat tetap tersimpan di `registration_status_logs`.

#### `registration_status_logs`
`registration_id` FK cascade · `from_status` varchar(30) null · `to_status` varchar(30) · `actor_id` FK null · `note` text null · `created_at` saja (append-only, default `CURRENT_TIMESTAMP`). Sengaja **varchar, bukan enum**: log adalah arsip, perubahan enum di masa depan tidak boleh membuat baris lama tidak valid.

#### `moderation_logs`
`actor_id` FK · `action` varchar(50) (`event.hide`, `event.unhide`, `user.suspend`, `user.unsuspend`, `org.suspend`, `nim.correct`, `application.approve`, ...) · `target_type` varchar(50) · `target_id` bigint unsigned · `reason` text null · `meta` json null · `created_at` saja (default `CURRENT_TIMESTAMP`) · index `(target_type, target_id)`. `target_type`/`target_id` sengaja **polimorfik tanpa foreign key** (satu log menunjuk banyak tabel); validitas target dijaga di Action.

### 5.3 Data awal (seeder)
| Seeder | Isi |
|---|---|
| `FacultySeeder`, `StudyProgramSeeder`, `OrganizationSeeder`, `CategorySeeder` | **Membaca CSV** di `database/seeders/data/` (template: `docs/data-templates/`). Awalnya baru `415` Teknik Informatika dan `418` Sistem Informasi (FASILKOM); tim melengkapi sisanya. Organisasi yang di-seed **tanpa anggota** sampai pengajuan disetujui |
| `CategorySeeder` | Daftar di atas |
| `SuperadminSeeder` | 1 akun dari `.env` (`SEED_SUPERADMIN_EMAIL`, `SEED_SUPERADMIN_PASSWORD`); tidak pernah di-hard-code |
| `DemoSeeder` (hanya local/staging) | 6 organisasi (BEM FASILKOM, HIMA TI, HIMA SI, OASE, ...), 15 event berbagai kondisi (gratis/berbayar, SKP, restricted, penuh, lewat), 80 user Faker `id_ID` dengan NIM valid, pendaftaran di semua status |

---

## 6. State machine

### 6.1 Pendaftaran (`registrations.status`)
```mermaid
stateDiagram-v2
    [*] --> pending_verification: daftar event berbayar
    [*] --> confirmed: daftar event gratis
    pending_verification --> confirmed: panitia setujui
    pending_verification --> needs_revision: panitia minta revisi
    pending_verification --> rejected: panitia tolak
    pending_verification --> cancelled: peserta batalkan
    needs_revision --> pending_verification: peserta unggah ulang bukti
    needs_revision --> rejected: panitia tolak
    needs_revision --> cancelled: peserta batalkan
    confirmed --> cancelled: peserta batalkan (sebelum acara)
    cancelled --> pending_verification: daftar ulang (berbayar)
    cancelled --> confirmed: daftar ulang (gratis)
    rejected --> [*]
```
Matriks transisi yang **diizinkan** (selain itu → exception):

| Dari \ Ke | pending_verification | needs_revision | confirmed | rejected | cancelled |
|---|---|---|---|---|---|
| (baru) | ✔ berbayar | – | ✔ gratis | – | – |
| pending_verification | – | ✔ | ✔ | ✔ | ✔ |
| needs_revision | ✔ | – | – | ✔ | ✔ |
| confirmed | – | – | – | – | ✔ |
| cancelled | ✔ (berbayar) | – | ✔ (gratis) | – | – |
| rejected | – | – | – | – | – |

`Registration::active()` = {pending_verification, needs_revision, confirmed}. Setiap transisi menulis satu baris `registration_status_logs`. Daftar ulang dari `cancelled` **mengubah baris `registrations` yang sama** (bukan membuat baris baru) karena ada `unique(event_id, user_id)`.

### 6.2 Event (`events.status`) + lapisan moderasi
```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> published: publish (lolos validasi kelengkapan)
    published --> draft: batal publish (hanya bila 0 pendaftaran aktif)
    published --> cancelled: batalkan event
    draft --> [*]: hapus
    cancelled --> [*]
```
`hidden_at` adalah lapisan terpisah (moderasi Superadmin) yang bisa menumpang di status apa pun. Status turunan (tidak disimpan): `upcoming` (now < start), `ongoing` (start ≤ now < end), `ended` (now ≥ end), `registration_open` (BR-05).

### 6.3 Pengajuan penyelenggara
`pending → approved | rejected`. Final. Pengajuan baru boleh dibuat setelah yang lama selesai.

---

## 7. Algoritma inti

### 7.1 Parser NIM (`App\Support\Nim`)
```php
final class Nim
{
    private function __construct(
        public readonly string $value,
        public readonly string $programCode,   // 3 digit pertama
        public readonly int $cohortYear,        // 2000 + digit ke-4..5
    ) {}

    public static function tryParse(string $input): ?self
    {
        if (! preg_match('/^\d{11}$/', $input)) {
            return null;                                         // BR-01
        }
        $year = 2000 + (int) substr($input, 3, 2);               // BR-03
        if ($year > (int) now()->year) {
            return null;
        }
        return new self($input, substr($input, 0, 3), $year);    // BR-02
    }
}
```
Contoh: `41524010001` → kode `415`, angkatan `2024`. Lookup `StudyProgram::where('code', $nim->programCode)->first()`; bila null, `study_program_id = null`.

### 7.2 EligibilityChecker (BR-04)
```text
check(User u, Event e): Result{ok, reason}
  if e.audience == public:        return ok
  if u.account_type != umb:       return fail("Event ini khusus mahasiswa UMB")
  if e.audience == umb_only:      return ok
  # restricted
  if u.study_program_id == null:  return fail("Data program studimu belum dikenali. Hubungi admin.")
  facIds  = e.faculties.ids ; progIds = e.studyPrograms.ids
  if facIds or progIds not empty:
      if u.faculty_id not in facIds and u.study_program_id not in progIds:
          return fail("Event ini khusus <daftar fakultas/prodi>")
  if e.cohort_min and u.cohort_year < e.cohort_min: fail("Khusus angkatan <min>–<max>")
  if e.cohort_max and u.cohort_year > e.cohort_max: fail(...)
  return ok
```
Scope `Event::eligibleFor(User)` memakai logika SQL yang sama (dipakai untuk filter "Cocok untuk kamu"); **keduanya harus lolos test yang sama** (data-driven test).

### 7.3 UniqueCodeGenerator (BR-09)
```text
reserve(Event e, User u): int            # dipanggil saat GET form pendaftaran
  if !e.is_paid or !e.use_unique_code: return 0
  if cache has "paycode:user:{e}:{u}": return that code        # idempoten
  used = registrations(e).active().whereNotNull(unique_code).pluck(unique_code)
  repeat up to 30 times:
      c = random(1..999)
      if c in used: continue
      if Cache::add("paycode:{e}:{c}", u.id, ttl): 
          Cache::put("paycode:user:{e}:{u}", c, ttl); return c
  return 0                                                      # semua terpakai → tanpa kode

claim(Event e, User u): int                # dipanggil di dalam transaksi RegisterToEvent (event sudah terkunci)
  c = cache "paycode:user:{e}:{u}"
  if c exists and c not in active unique_codes of e: forget keys; return c
  else: return reserve(e, u)                # kode baru; tiket menampilkan nominal terbaru

release(Registration r)                    # saat cancelled/rejected: unique_code → null
```
TTL dari `config('temukampus.unique_code_ttl_minutes')` (default 120). Cache store `database` mendukung `Cache::add` atomik. Karena event terkunci di transaksi, tidak ada dua pendaftaran aktif dengan kode sama.

### 7.4 RegisterToEvent (inti sistem)
```php
final class RegisterToEvent
{
    public function handle(User $user, Event $event, ?UploadedFile $proof = null, array $answers = []): Registration
    {
        // 0. Simpan file DI LUAR transaksi (I/O lambat), hapus bila gagal.
        $stored = $proof ? $this->proofs->store($proof) : null;   // ['path' => ..., 'hash' => sha256]

        try {
            return DB::transaction(function () use ($user, $event, $stored, $answers) {
                // 1. Kunci baris event: serialisasi pendaftar paralel untuk event ini.
                $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

                // 2. Aturan akses & jendela waktu (BR-05)
                throw_unless($user->isActive() && $user->hasVerifiedEmail() && $user->hasCompleteProfile(), RegistrationException::profileIncomplete());
                throw_unless($event->isRegistrable(now()), RegistrationException::closed($event));

                // 3. Eligibility (BR-04)
                $result = $this->eligibility->check($user, $event);
                throw_unless($result->ok, RegistrationException::notEligible($result->reason));

                // 4. Duplikat / daftar ulang (BR-07, BR-11)
                $registration = Registration::where('event_id', $event->id)->where('user_id', $user->id)->lockForUpdate()->first();
                if ($registration) {
                    throw_if($registration->status === RegistrationStatus::Rejected, RegistrationException::rejectedFinal());
                    throw_if($registration->status->isActive(), RegistrationException::alreadyRegistered());
                    // status Cancelled → boleh, pakai baris yang sama
                }

                // 5. Kuota (BR-06) — hitung setelah lock
                $active = $event->registrations()->active()->count();
                throw_if($event->quota !== null && $active >= $event->quota, RegistrationException::full());

                // 6. Pembayaran (BR-08, BR-09)
                if ($event->is_paid) {
                    throw_unless($stored, RegistrationException::proofRequired());
                    $code = $this->codes->claim($event, $user);
                    $amount = $event->price + $code;
                    $status = RegistrationStatus::PendingVerification;
                } else {
                    $code = null; $amount = 0; $status = RegistrationStatus::Confirmed;
                }

                // 7. Simpan + log
                $registration ??= new Registration(['event_id' => $event->id, 'user_id' => $user->id, 'ticket_code' => TicketCode::generate()]);
                $registration->fill([...])->save();
                $registration->logTransition(from: $before, to: $status, actor: $user);

                return $registration;
            });
        } catch (Throwable $e) {
            if ($stored) { $this->proofs->delete($stored['path']); }
            throw $e;
        }
        // 8. Setelah commit: dispatch notifikasi (queued) — gunakan DB::afterCommit / ->afterCommit()
    }
}
```
Pengujian wajib: dua request paralel pada kuota terakhir → tepat satu berhasil.

### 7.5 Verifikasi (Approve/RequestRevision/Reject)
Semuanya: otorisasi `verify` pada registrasi → transaksi → cek transisi sah (§6.1) → update status + `verified_by/at` + `review_note` → tulis log → notifikasi queued. `RequestRevision` dan `Reject` mensyaratkan `review_note`.

### 7.6 ApproveOrganizerApplication (BR-17)
Transaksi: kunci pengajuan (`pending`) → bila organisasi baru: buat `organizations` (slug unik) → `organization_members` (`owner` untuk baru, `staff` untuk yang ada) → `users.role = admin` (kecuali sudah superadmin) → status `approved` + `reviewed_*` → `moderation_logs` → notifikasi.

### 7.7 PurgeExpiredProofs (BR-27)
Command terjadwal harian: untuk registrasi dengan `event.end_at < now - PROOF_RETENTION_DAYS` dan `payment_proof_path` tidak null → hapus file di disk `proofs`, set path null (chunked, queued).

### 7.8 Daftar hadir (FR-VER-007)
`AttendanceSheet::forEvent($event)`: ambil `confirmed`, eager load user+prodi, urut `users.name`; render Blade → dompdf A4; kolom: No · Nama · NIM · Prodi · Tanda tangan. Footer: "Dicetak <waktu> — <jumlah> peserta".

### 7.9 ICS (FR-CAT-007)
`IcsBuilder` menghasilkan `text/calendar` sederhana (`VEVENT` dengan `DTSTART/DTEND` UTC, `SUMMARY`, `LOCATION`, `URL`). Tanpa dependensi.

---

## 8. Sequence & flow

### 8.1 Pendaftaran event berbayar
```mermaid
sequenceDiagram
    autonumber
    actor U as Peserta
    participant W as Web (Controller)
    participant A as Action RegisterToEvent
    participant ST as Storage (proofs)
    participant DB as MySQL
    participant Q as Queue/Mail
    U->>W: POST /e/{slug}/daftar (bukti bayar)
    W->>W: auth + verified + profile.complete + FormRequest
    W->>A: handle(user, event, proof)
    A->>ST: simpan file + SHA-256
    A->>DB: BEGIN; SELECT event FOR UPDATE
    A->>DB: cek jendela, eligibility, duplikat, kuota
    A->>DB: INSERT/UPDATE registration (pending_verification) + log
    A->>DB: COMMIT
    A->>Q: kirim email "pendaftaran diterima" (afterCommit)
    A-->>W: Registration
    W-->>U: redirect /tiket/{kode} (status: Menunggu verifikasi)
```

### 8.2 Verifikasi oleh panitia
```mermaid
sequenceDiagram
    autonumber
    actor P as Panitia
    participant W as Web
    participant PO as RegistrationPolicy
    participant A as ApproveRegistration
    participant DB as MySQL
    participant Q as Queue/Mail
    P->>W: GET antrean verifikasi
    W->>PO: authorize(viewAny peserta event ini)
    W-->>P: daftar + pratinjau bukti (route terotorisasi)
    P->>W: POST /panitia/pendaftaran/{id}/setujui
    W->>PO: authorize(verify)
    W->>A: handle(registration, actor)
    A->>DB: transaksi: validasi transisi → confirmed, verified_by/at, log
    A->>Q: email "Terkonfirmasi" + info grup WA
    W-->>P: toast "Disetujui" + item berikutnya
```

### 8.3 Onboarding penyelenggara
```mermaid
flowchart TD
    A[User login & email terverifikasi] --> B[Buka Ajukan penyelenggara]
    B --> C{Organisasi sudah ada?}
    C -- ya --> D[Pilih organisasi + isi alasan]
    C -- tidak --> E[Isi nama + tipe organisasi baru + alasan]
    D --> F[Pengajuan pending]
    E --> F
    F --> G{Superadmin meninjau}
    G -- tolak + catatan --> H[Email penolakan, boleh ajukan ulang]
    G -- setujui --> I[Transaksi: buat org bila baru, tambah anggota, role = admin]
    I --> J[Email persetujuan, akses /panitia]
```

### 8.4 Keputusan pada tombol daftar (CTA)
```mermaid
flowchart TD
    S[Buka detail event] --> C1{Dibatalkan?}
    C1 -- ya --> X1[Banner dibatalkan]
    C1 -- tidak --> C2{Sudah berakhir?}
    C2 -- ya --> X2[Pendaftaran ditutup]
    C2 -- tidak --> C3{Login?}
    C3 -- tidak --> X3[Masuk untuk daftar]
    C3 -- ya --> C4{Email & profil lengkap?}
    C4 -- tidak --> X4[Lengkapi dulu]
    C4 -- ya --> C5{Sudah punya tiket aktif?}
    C5 -- ya --> X5[Lihat tiket]
    C5 -- tidak --> C6{Eligible?}
    C6 -- tidak --> X6[Tampilkan alasan]
    C6 -- ya --> C7{Jendela pendaftaran buka?}
    C7 -- tidak --> X7[Dibuka pada / Ditutup]
    C7 -- ya --> C8{Kuota tersisa?}
    C8 -- tidak --> X8[Kuota penuh]
    C8 -- ya --> OK[Tombol Daftar]
```

### 8.5 Arsitektur komponen
```mermaid
flowchart LR
    subgraph Client
      B[Browser<br/>Blade + Alpine<br/>Livewire 4 terbatas]
    end
    subgraph App[Laravel 13]
      MW[Middleware & Policies]
      CT[Controllers]
      AC[Actions & Services]
      NF[Notifications]
    end
    subgraph Data
      DB[(MySQL 8)]
      PUB[(Disk public<br/>poster, logo)]
      PRV[(Disk proofs<br/>bukti bayar)]
      QU[(jobs table)]
    end
    B <--> MW --> CT --> AC
    AC --> DB
    AC --> PUB
    AC --> PRV
    AC --> NF --> QU
    QU --> MAIL[SMTP / Mailpit]
```

---

## 9. Use case (bahan P2)

Gambar di draw.io/StarUML dengan tiga aktor. Daftar use case:

| ID | Use case | Aktor | Include/Extend |
|---|---|---|---|
| UC-01 | Registrasi akun (NIM) | Guest | include: Validasi NIM |
| UC-02 | Login / Logout | Guest, User | |
| UC-03 | Verifikasi email & reset password | Guest, User | |
| UC-04 | Lihat katalog & cari/filter event | Guest, User | |
| UC-05 | Lihat detail event, bagikan, tambah ke kalender | Guest, User | |
| UC-06 | Lihat profil organisasi | Guest, User | |
| UC-07 | Kelola profil sendiri | User | |
| UC-08 | Daftar event | User | include: Cek eligibility, Cek kuota, Cek duplikat; extend: Unggah bukti bayar (event berbayar) |
| UC-09 | Lihat tiket & riwayat | User | |
| UC-10 | Batalkan pendaftaran | User | |
| UC-11 | Unggah ulang bukti bayar | User | extend dari UC-09 |
| UC-12 | Ajukan jadi penyelenggara | User | |
| UC-13 | Kelola event organisasi (buat/ubah/publish/batalkan) | Admin | include: Atur eligibility, Atur pembayaran |
| UC-14 | Lihat daftar peserta | Admin | |
| UC-15 | Verifikasi pembayaran (setujui/revisi/tolak) | Admin | include: Lihat bukti |
| UC-16 | Cetak daftar hadir / ekspor CSV | Admin | |
| UC-17 | Check-in digital (v1.5) | Admin | |
| UC-18 | Tinjau pengajuan penyelenggara | Superadmin | |
| UC-19 | Sembunyikan/tampilkan event | Superadmin | |
| UC-20 | Suspend/aktifkan akun & organisasi | Superadmin | |
| UC-21 | Kelola master data | Superadmin | |
| UC-22 | Lihat log moderasi & dashboard | Superadmin | |

Pewarisan aktor: Admin dan Superadmin juga dapat melakukan use case User (kecuali UC-12).

---

## 10. Peta route

Prefix, nama route (`->name()`), dan middleware. Nama route dalam bahasa Inggris dengan titik; URL berbahasa Indonesia.

### 10.1 Publik
| Method | URL | Nama | Catatan |
|---|---|---|---|
| GET | `/` | `home` | |
| GET | `/acara` | `events.index` | query: `q, kategori, waktu, harga, skp, format, org, cocok` |
| GET | `/e/{event:slug}` | `events.show` | 404 bila tidak `visible()` (kecuali pemilik/superadmin) |
| GET | `/e/{event:slug}/kalender.ics` | `events.ics` | |
| GET | `/o/{organization:slug}` | `organizations.show` | |
| GET | `/privasi`, `/syarat` | `legal.*` | |

### 10.2 Auth (Fortify)
`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/email/verify`, `/email/verify/{id}/{hash}`, `POST /logout`.

### 10.3 Peserta (`auth`, `active`)
| Method | URL | Nama | Middleware tambahan |
|---|---|---|---|
| GET | `/e/{event:slug}/daftar` | `registrations.create` | `verified`, `profile.complete` |
| POST | `/e/{event:slug}/daftar` | `registrations.store` | `verified`, `profile.complete`, `throttle:upload` |
| GET | `/tiket` | `tickets.index` | |
| GET | `/tiket/{registration:ticket_code}` | `tickets.show` | policy `view` |
| POST | `/tiket/{registration:ticket_code}/batal` | `tickets.cancel` | policy `cancel` |
| POST | `/tiket/{registration:ticket_code}/bukti` | `tickets.proof.update` | policy `resubmit`, `throttle:upload` |
| GET | `/tiket/{registration:ticket_code}/bukti` | `tickets.proof.show` | policy `viewProof` (stream) |
| GET/PUT | `/profil` | `profile.*` | |
| GET/POST | `/ajukan-penyelenggara` | `applications.*` | `verified` |

### 10.4 Panitia (`auth`, `active`, `role:admin,superadmin`; prefix `/panitia`)
| Method | URL | Nama |
|---|---|---|
| GET | `/panitia` | `organizer.dashboard` |
| POST | `/panitia/organisasi-aktif` | `organizer.switch` |
| GET | `/panitia/acara` | `organizer.events.index` |
| GET/POST | `/panitia/acara/buat` | `organizer.events.create/store` |
| GET/PUT | `/panitia/acara/{event}/ubah` | `organizer.events.edit/update` |
| POST | `/panitia/acara/{event}/publikasi` | `organizer.events.publish` |
| POST | `/panitia/acara/{event}/batal-publikasi` | `organizer.events.unpublish` |
| POST | `/panitia/acara/{event}/batalkan` | `organizer.events.cancel` |
| POST | `/panitia/acara/{event}/gandakan` | `organizer.events.duplicate` (v1.5) |
| GET | `/panitia/acara/{event}/peserta` | `organizer.registrations.index` |
| GET | `/panitia/acara/{event}/peserta.csv` | `organizer.registrations.csv` |
| GET | `/panitia/acara/{event}/daftar-hadir.pdf` | `organizer.registrations.sheet` |
| GET | `/panitia/acara/{event}/verifikasi` | `organizer.verification.index` |
| POST | `/panitia/pendaftaran/{registration}/setujui` | `organizer.registrations.approve` |
| POST | `/panitia/pendaftaran/{registration}/revisi` | `organizer.registrations.revise` |
| POST | `/panitia/pendaftaran/{registration}/tolak` | `organizer.registrations.reject` |
| GET | `/panitia/pendaftaran/{registration}/bukti` | `organizer.registrations.proof` |
| POST | `/panitia/pendaftaran/{registration}/hadir` | `organizer.registrations.checkin` (v1.5) |
| GET/PUT | `/panitia/organisasi/{organization}/ubah` | `organizer.organization.edit/update` |

### 10.5 Superadmin (`auth`, `active`, `role:superadmin`; prefix `/admin`)
`/admin` (dashboard) · `/admin/pengajuan` (+ `POST .../{application}/setujui|tolak`) · `/admin/acara` (+ `POST .../{event}/sembunyikan|tampilkan`) · `/admin/pengguna` (+ `POST .../{user}/suspend|aktifkan`, `PUT .../{user}/nim`) · `/admin/organisasi` (+ suspend/aktifkan) · `/admin/master/fakultas|prodi|kategori` (resource) · `/admin/log`.

---

## 11. Otorisasi

| Policy | Method | Aturan |
|---|---|---|
| `EventPolicy` | `view` | `visible()` untuk semua; pemilik (anggota org) & superadmin boleh lihat apa pun |
| | `create` | role admin dan anggota organisasi aktif (tidak suspended) |
| | `update`, `publish`, `cancel`, `duplicate` | anggota org pemilik event, event tidak hidden (kecuali superadmin) |
| | `viewRegistrants`, `exportSheet` | anggota org pemilik, superadmin |
| | `hide`, `unhide` | superadmin |
| `RegistrationPolicy` | `view`, `cancel`, `resubmit` | pemilik registrasi |
| | `viewProof` | pemilik, anggota org pemilik event, superadmin |
| | `verify`, `checkIn` | anggota org pemilik event, superadmin |
| `OrganizationPolicy` | `update` | `owner` org atau superadmin |
| | `suspend` | superadmin |
| `OrganizerApplicationPolicy` | `create` | role `user` atau `admin`, email terverifikasi, tanpa pengajuan pending |
| | `review` | superadmin |
| `UserPolicy` | `suspend`, `correctNim` | superadmin, bukan diri sendiri |

Gate tambahan: `access-organizer-area` (admin/superadmin), `access-admin-area` (superadmin). **Semua** route `/panitia` & `/admin` tetap memanggil policy per resource (jangan hanya mengandalkan prefix).

---

## 12. Penyimpanan file

| Jenis | Disk | Path | Akses |
|---|---|---|---|
| Poster event | `public` | `posters/{yyyy}/{random}.webp` + varian `_240`, `_600`, `_800`, `_1200` (rasio master 4:5, tanpa crop per varian) | Publik via `storage:link` |
| Logo organisasi | `public` | `logos/{random}.webp` | Publik |
| QRIS event | `public` | `qris/{random}.webp` | Publik (memang untuk dibayar) |
| **Bukti bayar** | `proofs` (root `storage/app/private/proofs`) | `{event_id}/{random}.{ext}` | **Hanya** lewat controller + Policy; `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`, `Cache-Control: private` |

Aturan upload: validasi `mimetypes` (jpeg/png/webp), `max` (bukti 4096 KB, poster 3072 KB, logo 1024 KB), nama file acak, hapus metadata EXIF bila diproses ulang, tolak SVG.

---

## 13. Checklist keamanan

- [ ] CSRF pada semua form POST/PUT; `@csrf` ada.
- [ ] Policy di setiap controller action sensitif + test akses terlarang (403/404).
- [ ] Route model binding dibatasi (`scopeBindings` / cek kepemilikan event ↔ org) agar `/panitia/pendaftaran/{id}` tidak bisa dipakai lintas organisasi (IDOR).
- [ ] `role`, `status`, `nim`, `price`, `status registrasi` tidak pernah dari input mentah.
- [ ] Rate limit: `login` (5/menit), `register` (5/jam/IP), `upload` (10/menit), reset password bawaan.
- [ ] Enkripsi at-rest untuk `wa_group_link` dan `online_url` (cast `encrypted`).
- [ ] Output Markdown aman (HTML dibuang); tidak ada `{!! !!}` pada input pengguna.
- [ ] `.env` tidak di-commit; `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true` di production.
- [ ] Header keamanan: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`; CSP bertahap (hati-hati dengan Alpine/Vite).
- [ ] Log tidak memuat password/token/NIM penuh.
- [ ] Unggahan divalidasi mime asli (bukan hanya ekstensi).
- [ ] Anti-enumerasi: pesan login/reset tidak membocorkan keberadaan email.
- [ ] Backup DB terenkripsi, retensi bukti (BR-27) aktif.
- [ ] **PHP ≥ 8.5.12** di semua lingkungan (laptop, CI, staging, production); `session.upload_progress.enabled=0`, `expose_php=Off`, `display_errors=Off`; `composer audit` dan `npm audit` hijau di CI.
- [ ] Server lokal tidak diekspos ke internet/Wi-Fi kampus; laptop tidak pernah terhubung ke DB staging/production.

---

## 14. Strategi testing

**Feature test (Pest) wajib** — setiap `BR-xx` punya minimal satu test:

| Area | Test |
|---|---|
| NIM (BR-01..03) | valid/invalid, prefiks tak dikenal → `study_program_id` null, angkatan masa depan ditolak, unik |
| Eligibility (BR-04) | tabel data-driven: public/umb_only/restricted × fakultas/prodi/angkatan × akun umb/external; `eligibleFor` scope = checker |
| Pendaftaran | gratis → confirmed; berbayar tanpa bukti → gagal; kuota penuh; duplikat; jendela buka/tutup; hidden/cancelled; email belum verifikasi |
| Konkurensi | dua pendaftaran bersamaan pada kuota terakhir (gunakan transaksi paralel/`DB` test helper) → satu berhasil |
| Kode unik | tidak ada kode kembar pada event yang sama; dilepas saat batal |
| Transisi status | semua sel matriks §6.1 (diizinkan & ditolak) |
| Daftar ulang | cancelled → bisa; rejected → tidak |
| Otorisasi | user lain tidak bisa melihat tiket/bukti; panitia org A tidak bisa menyentuh event org B; user biasa 403 di `/panitia`; admin 403 di `/admin` |
| Privasi | `wa_group_link`/`online_url` tidak ada di HTML untuk non-confirmed |
| Organizer flow | satu pending; approve → role + member; reject butuh catatan |
| Moderasi | hide → hilang dari katalog, pendaftaran baru ditolak; suspend → tidak bisa login |
| Command | `PurgeExpiredProofs` menghapus file & null path |
| Upload | mime palsu, ukuran berlebih, file SVG ditolak |

**Unit test**: `Nim`, `Rupiah`, `UniqueCodeGenerator`, `IcsBuilder`, enum label/transition helper.
**Smoke/browser (opsional)**: Pest browser plugin atau checklist manual untuk lima perjalanan J1–J5.
**Gerbang kualitas**: `pint --test`, `phpstan analyse`, `php artisan test` harus hijau sebelum merge.

---

## 15. Performa

- Indeks sesuai §5.2; `EXPLAIN` untuk query katalog.
- Kartu event memuat: event + organisasi (select kolom seperlunya) + category; hitung terdaftar dengan `withCount` atau subquery (`active_registrations_count`), bukan query per kartu.
- Poster: simpan varian 800/1200 px WebP; `srcset` + `sizes`; `loading="lazy"`; `width/height` ditetapkan untuk mencegah layout shift.
- `php artisan optimize` (config/route/view/event cache) di production.
- Vite build produksi dengan hashing; gzip/brotli di web server.
- Cache ringan (`Cache::remember`, 60 dtk) untuk sorotan beranda dan statistik dashboard.
- Pagination `simplePaginate` pada tabel besar.

---

## 16. Konfigurasi & operasional

### 16.1 `.env` penting
```dotenv
APP_NAME=TemuKampus
APP_ENV=local
APP_URL=http://temukampus.test
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID
# Zona waktu: set 'Asia/Jakarta' di config/app.php bila APP_TIMEZONE tidak didukung skeleton

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=temukampus
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

MAIL_MAILER=log            # atau smtp ke Mailpit 127.0.0.1:1025
MAIL_FROM_ADDRESS="halo@temukampus.test"
MAIL_FROM_NAME="${APP_NAME}"

PROOF_RETENTION_DAYS=90
SEED_SUPERADMIN_EMAIL=
SEED_SUPERADMIN_PASSWORD=
```

### 16.2 `config/temukampus.php`
`proof_retention_days`, `max_proof_kb` (4096), `max_poster_kb` (3072), `must_verify_email` (true), `unique_code_max` (999), `unique_code_ttl_minutes` (120), `ticket_code_prefix` ('TK'), `unverified_prune_days` (7).

### 16.3 Scheduler & queue
- `routes/console.php`: `Schedule::command('proofs:purge')->dailyAt('02:00');` dan `Schedule::command('users:prune-unverified')->dailyAt('02:30');`
- Dev: `php artisan schedule:work`; production: cron `* * * * * php artisan schedule:run`.
- Queue worker: `queue:work --tries=3 --backoff=30` di bawah Supervisor/systemd.

### 16.4 Logging & pemantauan
Channel `daily`; level `warning` di production; `failed_jobs` dipantau; (opsional) Sentry/Flare.

---

## 17. Deployment (ringkas, detail di rencana fase 13)

| Opsi | Cocok untuk | Catatan |
|---|---|---|
| VPS Linux (Nginx + PHP-FPM 8.5.12+ + MySQL) | Kendali penuh, biaya tetap | Perlu Supervisor untuk queue, cron untuk scheduler, certbot HTTPS |
| Laravel Cloud | Paling sedikit pekerjaan ops | Cek harga/fitur terbaru di situs resmi |
| Shared hosting (cPanel) | Termurah | PHP 8.5.12+ (atau seri lain yang sudah dipatch) wajib; queue via cron `queue:work --stop-when-empty`; `storage:link` dan izin folder perlu perhatian |

Checklist rilis: `APP_ENV=production`, `APP_DEBUG=false`, `php artisan migrate --force`, `optimize`, HTTPS + HSTS, backup terjadwal, uji email nyata, uji alur J1–J5, akun superadmin dibuat via seeder dengan password kuat.
