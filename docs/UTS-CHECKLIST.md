# TemuKampus — Checklist Pengumpulan & Kesiapan UTS (Sub-step 3.5)

| Metadata Pengumpulan | Keterangan |
|---|---|
| **Mata Kuliah** | Pemrograman Web Enterprise (Praktikum Laravel 13) |
| **Institusi** | Program Studi Teknik Informatika & Sistem Informasi, Universitas Mercu Buana |
| **Nama Proyek** | **TemuKampus** (Platform Event & Pendaftaran Kampus UMB) |
| **Repositori GitHub** | [https://github.com/YogUNI/TemuKampus](https://github.com/YogUNI/TemuKampus) |
| **Tag Rilis UTS** | **`v0.1-uts`** (Branch `main`) |
| **Anggota Kelompok** | 1. **Yoga** (415... - Lead Backend, Data, & Architecture)<br>2. **Haikal** (415... - Frontend, UX, & Blade)<br>3. **Lukman** (418... - QA, Analysis, & Documentation) |
| **Tanggal Pembekuan** | 29 Oktober 2026 |

---

## 1. Pemenuhan Target Dokumen & Tugas UTS (P1 s.d. P5)

| Komponen Evaluasi | Bukti Dokumen / Kode | Deskripsi & Verifikasi | Status |
|---|---|---|:---:|
| **P1: Tema, Tujuan, & Fungsi Utama** | `docs/01-PRD.md`<br>`docs/00-KONSEP-LENGKAP.md` | Latar belakang masalah broadcast WhatsApp & form pendaftaran terpisah, 7 tujuan produk (G1–G7), batasan MVP, dan persona pengguna kampus. | **[x] LENGKAP** |
| **P2: Diagram Use Case** | `docs/diagrams/use-case.png`<br>`docs/02-ARCHITECTURE.md` §9 | 22 use case terdefinisi mencakup 4 aktor (Guest, Mahasiswa UMB, Panitia Ormawa, Superadmin) dengan relasi `include` dan `extend` yang tepat. | **[x] LENGKAP** |
| **P3: ERD Database Final & Sign-off** | `docs/diagrams/erd.dbml`<br>`docs/ERD-SIGNOFF.md`<br>Tag Git `erd-v1` | Skema database relasional 22 tabel, 26 foreign key eksplisit, indeks performa, soft deletes pada events, log audit append-only, dan tanda tangan bertiga. | **[x] LENGKAP** |
| **P4: Enam Halaman Blade Konsisten** | `resources/views/`<br>`routes/web.php` | 6 halaman inti UTS mengadopsi 3 master layout terpadu (`layouts/app`, `layouts/auth`, `layouts/panel`) dan 13 komponen berdesain tiket khas. | **[x] LENGKAP** |
| **P5: Fondasi Data & Seeder** | `database/migrations/`<br>`database/seeders/`<br>`app/Models/`<br>`app/Enums/` | 12 PHP backed enum dengan label Indonesia, 17 berkas migrasi, seeder CSV data referensi (6 fakultas, 17 prodi, 47 organisasi, 9 kategori), factory trait `withProtected`, model casts & scopes. | **[x] LENGKAP** |

---

## 2. Verifikasi 6 Halaman Wajib UTS

Semua halaman dapat diakses langsung pada server Laragon (`http://temukampus.test`):

```
+---+----------------------------+-----------------------+------------------------+------------------------------------------+
| # | Nama Halaman               | Rute URL              | Layout Induk           | Fitur Kunci yang Teruji                  |
+---+----------------------------+-----------------------+------------------------+------------------------------------------+
| 1 | Beranda Publik             | /                     | layouts/app            | Hero poster tumpuk, filter chip, scopes  |
| 2 | Detail Acara               | /e/{slug}             | layouts/app            | Poster 4:5, kuota, syarat, panel CTA     |
| 3 | Masuk & Daftar             | /login & /register    | layouts/auth           | Switch akun, pratinjau prodi NIM live    |
| 4 | Tiket Saya                 | /tiket & /tiket/{code}| layouts/app            | 4 tab tiket, stempel status, cat. revisi |
| 5 | Wizard Acara Panitia       | /panitia/acara/buat   | layouts/panel          | Form 4 langkah Alpine, live preview card |
| 6 | Dashboard Superadmin       | /admin                | layouts/panel          | 4 stat cards, grafik 30 hari, moderasi   |
+---+----------------------------+-----------------------+------------------------+------------------------------------------+
```

---

## 3. Checklist Kesiapan Teknis & Lingkungan Demo

- [x] **Reproducibility di Laptop Lain**: Skrip `scripts/fresh.ps1` dan `php artisan migrate:fresh --seed` berjalan 100% deterministik dan bebas error di seluruh laptop Windows 11 + Laragon.
- [x] **Instruksi Penggunaan**: Berkas `README.md` telah diperbarui dengan panduan lengkap clone, konfigurasi `.env`, migrasi, build aset, hingga akun demo instan.
- [x] **Jalan Pintas Demo Dosen**: Tersedia rute pintas `/_dev/masuk/{user_id}` (hanya aktif pada `APP_ENV=local`) untuk mendemonstrasikan akun Superadmin (ID: 1), Panitia BEM (ID: 2), dan Peserta Mahasiswa UMB (ID: 10) secara instan tanpa hambatan form login.
- [x] **Aksesibilitas & Tampilan Responsif (WCAG 2.2 AA)**: Telah diaudit pada 360px, 768px, 1440px, dan zoom 200% (bebas horizontal scroll, target sentuh ≥ 44 px di mobile, kontras teks aman, prefers-reduced-motion aktif). Bukti terdokumentasi di `docs/QA-3.4-AUDIT.md` dan 33 screenshot di `docs/screenshots/`.
- [x] **Anti-Slop Compliance**: Bebas kode warna hex hardcoded di view Blade, bebas titik-tengah `·`, tanpa gradien ungu generik, dan satu set ikon Lucide konsisten.
- [x] **Suite Pengujian Otomatis**: Seluruh **415 tes Pest (1686 assertions)** hijau dengan 0 kegagalan dan 0 tes berisiko.
- [x] **Standar Gaya Kode**: Laravel Pint (preset `laravel`) lulus 100%.
- [x] **Analisis Statis**: Larastan (Level 6) lulus dengan 0 kesalahan tipe.

---

## 4. Penandaan Rilis Git

Baseline UTS dikunci secara permanen dengan tag Git beranotasi:
- **Nama Tag:** `v0.1-uts`
- **Target Commit:** Commit penutupan Fase 3 pada branch `main`
- **Perintah Verifikasi:** `git describe --tags` (menampilkan `v0.1-uts`)

*Fase 0 hingga Fase 3 resmi ditutup dengan sempurna. Pengembangan selanjutnya (Fase 4: Integrasi Fortify, Parsing NIM lanjutan, & Verifikasi Email) akan dimulai pasca-evaluasi UTS.*

