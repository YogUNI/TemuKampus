# TemuKampus 🎟️📍

> **Platform Penemuan dan Pendaftaran Acara Kampus Terpadu untuk Mahasiswa Universitas Mercu Buana (UMB).**  
> Proyek Mata Kuliah *Pemrograman Web Enterprise* — Fakultas Ilmu Komputer, Universitas Mercu Buana.  
> **Rilis Baseline UTS:** `v0.1-uts` | **Branch Utama:** `main`

[![Laravel Version](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-%E2%89%A5%208.5.12-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net)
[![MySQL Version](https://img.shields.io/badge/MySQL-8.4-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Pest Tests](https://img.shields.io/badge/Pest%20Tests-415%20passed%20(1686%20assertions)-14A37F?style=flat)](https://pestphp.com)
[![Larastan Level](https://img.shields.io/badge/Larastan-Level%206-2447F5?style=flat)](https://github.com/larastan/larastan)
[![WCAG 2.2 AA](https://img.shields.io/badge/A11y-WCAG%202.2%20AA%20Compliant-0B6B54?style=flat)](https://www.w3.org/TR/WCAG22/)

---

## 1. Tentang TemuKampus

TemuKampus dirancang untuk menyelesaikan permasalahan nyata seputar kegiatan kampus di Universitas Mercu Buana:
- **Katalog Terpusat (Poster-First):** Mahasiswa tidak perlu lagi mencari info acara yang tersebar di broadcast grup WhatsApp.
- **Pendaftaran Sekali Jalan:** Profil terintegrasi dengan validasi NIM UMB (11 digit) dan penurunan program studi otomatis, meniadakan kerepotan mengisi Google Form berulang kali.
- **Motif Desain Khas & Anti-Slop:** Mengusung identitas visual **tiket bertakik (`x-ticket`)**, **bayangan stiker offset keras**, dan **stempel status miring (`x-stamp`)**, bebas dari gradien generik ungu, emoji UI, maupun titik-tengah (`·`).
- **Aksesibilitas Kelas Satu:** Lolos standar **WCAG 2.2 Level AA**, bebas horizontal scroll di layar 360 px dan zoom 200%, target sentuh mobile ≥ 44 px, serta mendukung `prefers-reduced-motion`.

---

## 2. Enam Halaman Utama Baseline UTS (P4)

Semua halaman telah selesai dibangun, terhubung dengan data seeder realistis, menggunakan sistem layout terpadu (`layouts/app`, `layouts/auth`, `layouts/panel`), dan terverifikasi di rute aplikasi:

| # | Halaman | Rute URL | Pengguna / Akses | Fitur & Karakteristik Utama |
|:---:|---|---|---|---|
| **1** | **Beranda** | `/` | Publik / Guest & Mahasiswa | Hero poster bertumpuk dinamis, filter chip cepat (Gratis, Ber-SKP, Kategori), pencarian, query section dengan scope `eligibleFor(user)`. |
| **2** | **Detail Acara** | `/e/{slug}` | Publik / Guest & Mahasiswa | Poster 4:5, informasi jadwal & lokasi, syarat peserta terstruktur, kuota dinamis, data terstruktur JSON-LD Schema, panel CTA responsif. |
| **3** | **Masuk & Daftar** | `/login`<br>`/register` | Tamu (Guest) | Pemilih jenis akun (Mahasiswa UMB vs Eksternal), input NIM 11 digit dengan pratinjau prodi/angkatan real-time, toggle tampil/sembunyi password, layout split card bertema tiket. |
| **4** | **Tiket Saya** | `/tiket`<br>`/tiket/{code}` | Mahasiswa UMB (Login) | Manajemen tiket dengan 4 tab status (*Akan Datang, Menunggu, Selesai, Dibatalkan*), badge peringatan revisi bukti bayar, kartu tiket perforasi dengan stempel status. |
| **5** | **Wizard Acara Panitia** | `/panitia/acara/buat` | Panitia Ormawa (Admin) | Wizard 4 langkah interaktif Alpine.js (*Info, Waktu & Tempat, Peserta & Syarat, Pembayaran*), live ticket preview, toolbar Markdown deskripsi dengan target sentuh ≥ 44 px. |
| **6** | **Dashboard Superadmin** | `/admin` | Pengelola Platform (Superadmin) | 4 kartu metrik utama kampus, grafik strip tren pendaftaran 30 hari, panel aksi cepat pengajuan ormawa, pemantauan prodi tak dikenal, cache terisolasi 60 detik. |

Halaman katalog pengembang internal juga tersedia di `APP_ENV=local`:
- `/_dev/komponen` — Pratinjau seluruh varian komponen dasar UI (tombol, input, badge, status pill, stamp, modal, skeleton, toast).
- `/_dev/halaman` — Katalog komponen halaman terintegrasi dengan data seeder.

---

## 3. Stack Teknologi

- **Backend:** PHP 8.5.12+ (ZTS Visual C++ 2022 x64), Laravel 13.39.0
- **Database:** MySQL 8.4 LTS (InnoDB, `utf8mb4_unicode_ci`, 22 tabel, 26 foreign key, tag `erd-v1`)
- **Frontend:** Blade Templating, Tailwind CSS v4, Alpine.js 3.17 via Vite
- **Tipografi:** Font self-hosted via npm (`@fontsource-variable/bricolage-grotesque` untuk display, `@fontsource-variable/plus-jakarta-sans` untuk body)
- **Ikonografi:** Lucide SVG terpadu melalui komponen Blade `<x-icon name="..." />`
- **Testing:** Pest 5.3 (PHPUnit 13), Laravel Pint (preset `laravel`), Larastan (Level 6)

---

## 4. Panduan Menjalankan di Laragon (Windows)

### 4.1 Prasyarat
1. **Laragon Full 8** dengan Apache/Nginx dan MySQL 8.4 aktif (**Start All**).
2. **PHP 8.5.12 atau lebih baru** terpilih di Laragon (**Menu → PHP → Version**). Pastikan ekstensi `mbstring, openssl, pdo_mysql, fileinfo, curl, zip, intl, gd, exif, sodium` telah dicentang.
3. **Node.js LTS (v22+)** dan Git aktif di terminal.
4. Fitur *Auto Virtual Hosts* Laragon aktif (`http://temukampus.test`).

### 4.2 Langkah Instalasi

1. **Clone Repositori:**
   ```powershell
   cd C:\laragon\www
   git clone https://github.com/YogUNI/TemuKampus.git temukampus
   cd temukampus
   ```

2. **Siapkan Konfigurasi Lingkungan (`.env`):**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. **Sinkronisasi Dependensi (Composer & NPM):**
   Gunakan skrip otomatis bawaan tim:
   ```powershell
   .\scripts\sync.ps1
   ```
   *Atau jalankan secara manual:*
   ```powershell
   composer install
   npm install
   ```

4. **Siapkan Database & Seeder:**
   Pastikan database `temukampus` dan `temukampus_test` telah dibuat di MySQL (user `root`, password kosong untuk dev lokal):
   ```powershell
   .\scripts\fresh.ps1
   ```
   *Atau via artisan:*
   ```powershell
   php artisan migrate:fresh --seed
   ```

5. **Hubungkan Storage Publik:**
   ```powershell
   php artisan storage:link
   ```

6. **Kompilasi Aset Frontend:**
   ```powershell
   npm run build
   ```
   *Untuk proses pengembangan dengan Hot Module Reloading (HMR):*
   ```powershell
   npm run dev
   ```

7. **Buka Aplikasi di Browser:**
   Buka URL: **`http://temukampus.test`**

---

## 5. Akun Uji Coba Demo (Khusus `APP_ENV=local`)

Aplikasi menyediakan jalan pintas login instan tanpa password (`/_dev/masuk/{user_id}`) untuk mempermudah evaluasi dan demo dosen sebelum modul Fortify penuh dipasang di Fase 4:

| Peran (Role) | Pengguna Demo | Kredensial Login | Jalan Pintas Demo Instan | Akses Khusus |
|---|---|---|:---:|---|
| **Superadmin** | Superadmin TemuKampus | `superadmin@temukampus.test`<br>Password: `password` | [`/_dev/masuk/1`](http://temukampus.test/_dev/masuk/1) | Akses penuh dashboard `/admin`, moderasi acara, persetujuan ormawa. |
| **Panitia (Admin)** | Pengurus BEM FASILKOM | `admin@example.test`<br>Password: `password` | [`/_dev/masuk/2`](http://temukampus.test/_dev/masuk/2) | Akses wizard buat acara `/panitia/acara/buat`, manajemen acara organisasi. |
| **Peserta UMB** | Raka Pratama (TI 2024) | `user.umb@example.test`<br>Password: `password` | [`/_dev/masuk/10`](http://temukampus.test/_dev/masuk/10) | Akses halaman `/tiket`, detail tiket `/tiket/TK-D9K49Q`, pendaftaran acara. |

---

## 6. Pengujian & Gerbang Kualitas (Quality Gates)

Setiap penambahan kode diwajibkan lolos 4 gerbang kualitas berikut:

```powershell
# 1. Kompilasi aset Vite & Tailwind v4
npm run build

# 2. Pengecekan standar gaya kode (Laravel Pint)
vendor\bin\pint

# 3. Analisis statis tipe dan kontrak (Larastan Level 6)
vendor\bin\phpstan analyse

# 4. Eksekusi pengujian otomatis (Pest 5)
php artisan test
```

### Audit Responsif & Aksesibilitas (Sub-step 3.4)
Pengujian otomatis tampilan pada Chromium Headless dapat dijalankan dengan perintah:
```powershell
node scripts/qa-audit.cjs
```
- Laporan audit lengkap tersedia di [`docs/QA-3.4-AUDIT.md`](docs/QA-3.4-AUDIT.md).
- Bukti 33 tangkapan layar (360px, 768px, 1440px) tersimpan di [`docs/screenshots/`](docs/screenshots/).

---

## 7. Struktur Proyek & Dokumen Rujukan

Dokumen spesifikasi arsitektur dan bisnis tersimpan di folder `docs/`:
- `docs/01-PRD.md` — Deskripsi kebutuhan produk & aturan bisnis (BR-01 s.d. BR-31).
- `docs/02-ARCHITECTURE.md` — Spesifikasi teknis, skema DBML, otorisasi, dan peta rute.
- `docs/03-IMPLEMENTATION-PLAN.md` — Panduan tahapan fase kerja (Fase 0 s.d. 13).
- `docs/04-DESIGN.md` — Design system, token warna, motif tiket, dan standar aksesibilitas.
- `docs/08-PROGRESS-TRACKER.md` — Checklist tunggal progres pengembangan proyek.
- `docs/QA-3.4-AUDIT.md` — Laporan audit responsif, aksesibilitas WCAG 2.2 AA, dan anti-slop.
- `docs/UTS-CHECKLIST.md` — Checklist pemenuhan kriteria penilaian UTS.

---

## 8. Tim Pengembang (Kelompok Pemrograman Web Enterprise)

- **Yoga** — *Project Maintainer & Lead Backend / Data Architecture*
- **Haikal** — *Frontend, UX Components, & Blade Views*
- **Lukman** — *QA, Analysis, Documentation, & Superadmin Panel*

*Universitas Mercu Buana, Jakarta — 2026.*
