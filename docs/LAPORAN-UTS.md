# LAPORAN TUGAS BESAR UJIAN TENGAH SEMESTER (UTS)
## MATA KULIAH PEMROGRAMAN WEB ENTERPRISE
### TAHUN AKADEMIK 2026/2027

---

<div align="center">

# TemuKampus 🎟️📍
### Platform Penemuan dan Pendaftaran Acara Kampus Terpadu Berbasis Laravel 13 untuk Mahasiswa Universitas Mercu Buana

**Rilis Baseline UTS:** `v0.1-uts` | **Branch Utama:** `main` | **Skema DB:** `erd-v1`  
**Repositori GitHub:** [https://github.com/YogUNI/TemuKampus](https://github.com/YogUNI/TemuKampus)

<br>

**Disusun Oleh Kelompok:**

| No | Nama Mahasiswa | NIM | Program Studi | Peran & Tanggung Jawab Utama |
|:---:|:---|:---:|:---|:---|
| 1 | **Gusti Yoga** | `41522010...` | Teknik Informatika | **Lead Backend, Database Architecture, & Security** |
| 2 | **M. Haikal** | `41522010...` | Teknik Informatika | **Frontend Engineer, UI/UX, & Blade Components** |
| 3 | **Lukman** | `41822010...` | Sistem Informasi | **QA Engineer, Data Modeling, & Technical Writer** |

<br>

**PROGRAM STUDI TEKNIK INFORMATIKA & SISTEM INFORMASI**  
**FAKULTAS ILMU KOMPUTER**  
**UNIVERSITAS MERCU BUANA**  
**JAKARTA — 2026**

</div>

---

## DAFTAR ISI

1. [BAB I: TEMA, LATAR BELAKANG, & TUJUAN PRODUK (P1)](#bab-i-tema-latar-belakang--tujuan-produk-p1)
   - 1.1 Latar Belakang & Analisis Masalah
   - 1.2 Solusi TemuKampus
   - 1.3 Tujuan Sistem (G1 s.d. G7)
   - 1.4 Aktor Sistem & Batasan Ruang Lingkup MVP
   - 1.5 Diagram Konteks Sistem
2. [BAB II: PEMODELAN USE CASE & PROSES BISNIS (P2)](#bab-ii-pemodelan-use-case--proses-bisnis-p2)
   - 2.1 Identifikasi Aktor & Hak Akses
   - 2.2 Diagram Use Case Keseluruhan
   - 2.3 Rincian Diagram Use Case per Aktor
   - 2.4 Alur Proses Bisnis & Activity Diagram
   - 2.5 State Machine Diagram Pendaftaran
3. [BAB III: PERANCANGAN BASIS DATA RELASIONAL (P3)](#bab-iii-perancangan-basis-data-relasional-p3)
   - 3.1 Skema Entity-Relationship Diagram (ERD)
   - 3.2 Kamus Data Tabel Domain Utama
   - 3.3 Integritas Referensial & Kebijakan Foreign Key
   - 3.4 Pembekuan Skema (Sign-Off Tag `erd-v1`)
4. [BAB IV: IMPLEMENTASI ENAM HALAMAN BLADE & SISTEM DESAIN (P4)](#bab-iv-implementasi-enam-halaman-blade--sistem-desain-p4)
   - 4.1 Master Layout & Filosofi UI Anti-Slop
   - 4.2 Halaman 1: Beranda Publik (`/`)
   - 4.3 Halaman 2: Detail Acara & Panel CTA 11 State (`/e/{slug}`)
   - 4.4 Halaman 3: Masuk & Registrasi Akun NIM (`/login`, `/register`)
   - 4.5 Halaman 4: Manajemen Tiket Saya (`/tiket`, `/tiket/{code}`)
   - 4.6 Halaman 5: Wizard Pembuatan Acara Panitia (`/panitia/acara/buat`)
   - 4.7 Halaman 6: Dashboard Analitik Superadmin (`/admin`)
   - 4.8 Halaman Pratinjau Komponen Pengembang (`/_dev/komponen`)
5. [BAB V: FONDASI DATA, MIGRATION, ELOQUENT, & SEEDER (P5)](#bab-v-fondasi-data-migration-eloquent--seeder-p5)
   - 5.1 Struktur Berkas Migrasi Database
   - 5.2 Implementasi PHP Backed Enums
   - 5.3 Model Eloquent & Query Scopes Khusus
   - 5.4 Seeding Data Referensi Kampus UMB & DemoSeeder
   - 5.5 Rute Akses Cepat Pengujian Dosen (`/_dev/masuk/{id}`)
6. [BAB VI: PENJAMINAN KUALITAS & PETUNJUK DEMO](#bab-vi-penjaminan-kualitas--petunjuk-demo)
   - 6.1 Hasil Pengujian Otomatis Pest (831 Tests Passed)
   - 6.2 Hasil Analisis Statis (Larastan Level 6) & Format Pint
   - 6.3 Audit Aksesibilitas WCAG 2.2 AA
   - 6.4 Panduan Menjalankan Aplikasi di Laragon
7. [BAB VII: KESIMPULAN & RENCANA PASCA-UTS (MENUJU UAS)](#bab-vii-kesimpulan--rencana-pasca-uts-menuju-uas)

---

## BAB I: TEMA, LATAR BELAKANG, & TUJUAN PRODUK (P1)

### 1.1 Latar Belakang & Analisis Masalah
Universitas Mercu Buana (UMB) memiliki ekosistem kemahasiswaan yang sangat aktif dengan lebih dari 40 organisasi mahasiswa (DPM, BEM Universitas, BEM Fakultas, HIMA program studi, UKM minat/bakat, hingga UKK keagamaan). Setiap semester, puluhan kegiatan ilmiah, workshop teknologi, seminar karier, dan kompetisi diselenggarakan.

Namun, observasi lapangan menemukan tiga permasalahan struktural yang merugikan mahasiswa dan penyelenggara:
1. **Informasi Terfragmentasi (*Broadcast-Chaos*):** Publikasi acara hanya mengandalkan pesan berantai di grup WhatsApp, Instagram Story, atau poster tempel di mading kampus. Mahasiswa sering terlewat informasi penting, tidak mengetahui apakah acara tersebut menghasilkan Satuan Kredit Partisipasi (SKP), dan kesulitan mencari informasi acara yang sudah lewat.
2. **Kerepotan Pengisian Formulir Berulang (*Form-Fatigue*):** Setiap kali mendaftar acara, mahasiswa diwajibkan mengisi formulir Google Form dari nol—mengetik ulang Nama, NIM, Program Studi, Fakultas, Angkatan, dan Nomor Telepon. Hal ini memicu kesalahan ketik (*typo*) pada data NIM yang berdampak pada penolakan verifikasi sertifikat/SKP.
3. **Verifikasi Pembayaran Manual yang Rentan Manipulasi:** Untuk acara berbayar, panitia meminta peserta mengunggah tangkapan layar bukti transfer ke Google Form atau chat admin personal. Panitia kesulitan mencocokkan mutasi rekening bank dengan nama peserta, rawan tertipu tangkapan layar palsu (*struk editan*), dan bukti transfer ganda yang dipakai lebih dari satu peserta.

### 1.2 Solusi TemuKampus
**TemuKampus** adalah platform web enterprise berbasis Laravel 13 yang dirancang khusus untuk memusatkan publikasi dan transaksi pendaftaran kegiatan kampus di Universitas Mercu Buana. 

Platform ini menghadirkan:
- **Katalog Terpusat Berbasis Poster (*Poster-First*):** Desain visual modern yang menampilkan poster rasio 4:5, badge biaya/SKP, dan jendela jadwal yang jelas.
- **Profil Terintegrasi NIM UMB:** Sistem mampu membedah format 11-digit NIM UMB secara otomatis (3 digit pertama = program studi, 2 digit berikutnya = tahun angkatan), sehingga mahasiswa hanya perlu mendaftar sekali dan tidak perlu menginput data prodi berulang-ulang.
- **Pengecekan Syarat Otomatis (*Eligibility Engine*):** Sistem mampu membatasi peserta acara secara fleksibel—apakah terbuka untuk umum, khusus sivitas UMB, atau terbatas pada kombinasi fakultas/prodi/angkatan tertentu (misal: *Hanya mahasiswa Teknik Informatika angkatan 2023–2024*).
- **Penerbitan Tiket Digital & Stempel Status:** Mahasiswa mendapatkan tiket web interaktif lengkap dengan stempel status (*Terkonfirmasi, Menunggu Verifikasi, Perlu Revisi, Ditolak*) dan perlindungan privasi tautan WhatsApp/Zoom yang baru terbuka setelah pembayaran terverifikasi.

### 1.3 Tujuan Sistem (G1 s.d. G7)
Pengembangan TemuKampus ditargetkan mencapai 7 sasaran utama:
- **G1 (Sentralisasi Info):** Mahasiswa menemukan seluruh event kampus UMB di satu portal terpercaya tanpa bergantung pada pesan berantai WhatsApp.
- **G2 (Pendaftaran Cepat):** Mahasiswa terdaftar dapat mengikuti event dalam hitungan detik tanpa mengisi ulang data diri.
- **G3 (Penyaringan Audiens Presisi):** Penyelenggara dapat menerapkan aturan pembatasan peserta secara transparan di awal tanpa seleksi manual yang memakan waktu.
- **G4 (Pemberantasan Bukti Bayar Palsu):** Alur verifikasi pembayaran dilengkapi sistem kode unik transfer (1–999), deteksi hash bukti ganda, dan antrean verifikasi terpadu.
- **G5 (Daftar Hadir Siap Cetak):** Penyelenggara dapat mengunduh daftar hadir cetak otomatis yang hanya memuat peserta sah/terkonfirmasi.
- **G6 (Tata Kelola Kampus Terpantau):** Superadmin kampus memiliki kendali penuh untuk menyetujui kepengurusan ormawa, memoderasi acara yang melanggar norma, dan meninjau analitik pertumbuhan kegiatan.
- **G7 (Kualitas Enterprise Production-Grade):** Memenuhi seluruh rubrik penilaian akademik Pemrograman Web Enterprise (UTS P1–P5 dan UAS) dengan standar industri: arsitektur bersih, pengujian otomatis, aksesibilitas tinggi, dan keamanan anti-bocor.

### 1.4 Aktor Sistem & Batasan Ruang Lingkup MVP

```mermaid
graph LR
    subgraph Aktor TemuKampus
        A[Pengunjung / Guest] --> B[Mahasiswa UMB / Peserta]
        B --> C[Panitia Ormawa / Admin]
        C --> D[Superadmin Kampus]
    end
```

Sistem mendefinisikan hierarki 4 peran pengguna:
1. **Tamu (Guest):** Pengguna anonim dari dalam/luar kampus yang dapat menjelajahi beranda, katalog, jadwal acara, detail acara, serta melakukan registrasi akun.
2. **Mahasiswa UMB (Peserta):** Pengguna terotentikasi dengan akun terverifikasi. Dapat mendaftar acara gratis maupun berbayar, mengunggah bukti transfer, memantau riwayat tiket, mengunduh e-tiket, membatalkan pendaftaran sebelum acara berlangsung, serta mengajukan permohonan kepengurusan organisasi.
3. **Panitia Ormawa (Admin Event):** Pengurus organisasi mahasiswa (DPM, BEM, HIMA, UKM) yang mengelola siklus acara: membuat draft acara via wizard 4 langkah, mengatur kuota dan syarat audiens, memverifikasi antrean bukti bayar (setujui, minta revisi, tolak), dan mengunduh daftar hadir peserta.
4. **Superadmin (Pengelola Kampus):** Bagian kemahasiswaan/administrator universitas yang bertugas menyetujui pengajuan organisasi baru, memoderasi/menyembunyikan acara bermasalah, mengelola data referensi fakultas/prodi, dan memantau analitik platform.

### 1.5 Diagram Konteks Sistem
Diagram konteks menggambarkan batasan dan interaksi sistem TemuKampus dengan lingkungan eksternal:

![Diagram Konteks Sistem TemuKampus](diagrams/png/01-konteks-sistem.png)

---

## BAB II: PEMODELAN USE CASE & PROSES BISNIS (P2)

### 2.1 Identifikasi Aktor & Hak Akses
Sistem TemuKampus mendefinisikan 22 Use Case fungsional yang dikelompokkan berdasarkan hak akses pengguna:

| ID Use Case | Nama Use Case | Aktor Utama | Deskripsi Singkat |
|:---:|:---|:---:|:---|
| **UC-01** | Menjelajah Katalog & Beranda | Guest, Mahasiswa | Melihat sorotan poster, filter harga, kategori, dan waktu |
| **UC-02** | Mencari Acara | Guest, Mahasiswa | Pencarian teks pada judul, ringkasan, dan nama ormawa |
| **UC-03** | Melihat Detail Acara & Syarat | Guest, Mahasiswa | Meninjau deskripsi markdown, kuota, biaya, dan jadwal |
| **UC-04** | Registrasi Akun (NIM/Eksternal) | Guest | Mendaftar akun dengan penurunan prodi otomatis dari NIM |
| **UC-05** | Masuk Sistem (Login) | Guest | Masuk menggunakan email dan password terenkripsi |
| **UC-06** | Verifikasi Email | Mahasiswa | Memvalidasi kepemilikan email sebelum mendaftar acara |
| **UC-07** | Melengkapi Profil WhatsApp | Mahasiswa | Mengisi nomor WhatsApp valid untuk keperluan darurat panitia |
| **UC-08** | Mendaftar Acara Gratis | Mahasiswa | Registrasi instan dengan status langsung *Confirmed* |
| **UC-09** | Mendaftar Acara Berbayar | Mahasiswa | Registrasi dengan kode unik transfer dan unggah bukti bayar |
| **UC-10** | Melihat Riwayat Tiket Saya | Mahasiswa | Menampilkan tiket terbagi dalam 4 tab status teratur |
| **UC-11** | Melihat Detail Tiket & Link WA | Mahasiswa | Melihat tiket berstempel; membuka link WA/Zoom (hanya jika terkonfirmasi) |
| **UC-12** | Mengunggah Ulang Bukti Bayar | Mahasiswa | Mengirimkan bukti revisi bila panitia meminta perbaikan |
| **UC-13** | Membatalkan Pendaftaran | Mahasiswa | Membatalkan tiket secara mandiri sebelum acara dimulai |
| **UC-14** | Mengajukan Akun Penyelenggara | Mahasiswa | Mengajukan diri sebagai perwakilan pengurus ormawa |
| **UC-15** | Membuat Acara (Wizard 4 Langkah)| Panitia Ormawa | Menyusun event via wizard interaktif (Info, Waktu, Syarat, Biaya) |
| **UC-16** | Mengubah & Menerbitkan Acara | Panitia Ormawa | Memperbarui isi draf dan merilis event ke publik |
| **UC-17** | Memverifikasi Bukti Pembayaran | Panitia Ormawa | Menyetujui, meminta revisi, atau menolak bukti bayar peserta |
| **UC-18** | Mengunduh Rekap Peserta | Panitia Ormawa | Melihat data pendaftar dan mencetak daftar hadir presensi |
| **UC-19** | Meninjau Pengajuan Ormawa | Superadmin | Menyetujui/menolak mahasiswa yang mengajukan diri jadi panitia |
| **UC-20** | Memoderasi / Sembunyikan Event | Superadmin | Menutup paksa event bermasalah dari katalog publik |
| **UC-21** | Menangguhkan Pengguna (Suspend)| Superadmin | Membekukan akun yang melanggar aturan integritas kampus |
| **UC-22** | Memantau Dashboard Analitik | Superadmin | Meninjau statistik pendaftaran 30 hari dan sebaran fakultas |

### 2.2 Diagram Use Case Keseluruhan

Berikut adalah diagram relasi use case global sistem TemuKampus:

![Diagram Use Case Keseluruhan TemuKampus](diagrams/png/02-usecase-umum.png)

### 2.3 Rincian Diagram Use Case per Aktor

#### A. Use Case Peserta & Pengunjung
![Use Case Peserta](diagrams/png/03-usecase-peserta.png)

#### B. Use Case Panitia Ormawa
![Use Case Panitia Ormawa](diagrams/png/04-usecase-panitia.png)

#### C. Use Case Superadmin
![Use Case Superadmin](diagrams/png/05-usecase-superadmin.png)

### 2.4 Alur Proses Bisnis & Activity Diagram

Alur transaksi bisnis pendaftaran event melibatkan kolaborasi antara Mahasiswa, Sistem Validasi Otomatis (*Registration Gate*), dan Panitia Pemeriksa:

![Swimlane Alur Bisnis Pendaftaran dan Verifikasi](diagrams/png/06-alur-bisnis-swimlane.png)

Secara rinci, tahapan pendaftaran acara berbayar mencakup:
1. Mahasiswa memilih event dan membuka tombol pendaftaran.
2. Sistem mengunci nomor unik transfer (1–999) selama 120 menit untuk mempermudah pencocokan rekening.
3. Mahasiswa mentransfer nominal presisi dan mengunggah bukti bayar JPG/PNG/WebP (maksimal 4 MB).
4. Transaksi database berjalan dengan isolasi `lockForUpdate` pada baris event guna mencegah perebutan kuota (*race condition*).
5. Bukti bayar tersimpan di private disk penyimpanan tertutup (tidak bisa diakses publik lewat URL biasa).
6. Panitia membuka antrean verifikasi: jika bukti cocok, status berubah menjadi `confirmed` dan tautan grup WhatsApp acara otomatis terbuka di dashboard peserta.

![Aktivitas Pendaftaran Acara](diagrams/png/07-aktivitas-pendaftaran.png)

### 2.5 State Machine Diagram Pendaftaran

Pendaftaran memiliki siklus hidup status yang deterministik dan tertutup:

![State Machine Pendaftaran Acara](diagrams/png/10-state-pendaftaran.png)

- **`pending_verification`:** Status awal event berbayar setelah bukti diunggah (menghitung kuota).
- **`needs_revision`:** Panitia menandai bukti buram/salah nominal. Peserta dapat mengunggah bukti perbaikan maksimal 3 kali.
- **`confirmed`:** Pendaftaran sah. Kuota terkunci, tiket aktif, link grup WA dan online meeting ditampilkan.
- **`rejected`:** Ditolak permanen oleh panitia. Peserta tidak dapat mendaftar ulang di event yang sama untuk mencegah spam.
- **`cancelled`:** Dibatalkan oleh peserta sebelum hari-H acara. Kuota kembali pulih dan dapat diperebutkan peserta lain.

---

## BAB III: PERANCANGAN BASIS DATA RELASIONAL (P3)

### 3.1 Skema Entity-Relationship Diagram (ERD)
Perancangan database TemuKampus disusun menggunakan standar relasional MySQL 8 InnoDB dengan pengkodean karakter `utf8mb4_unicode_ci`. Skema terdiri dari **22 tabel** (14 tabel domain + 7 tabel sistem bawaan framework + 1 cache locks).

Skema database telah dibekukan melalui persetujuan bersama bertiga pada **Git Tag `erd-v1`**.

![Entity Relationship Diagram (ERD) TemuKampus](diagrams/png/16-erd.png)

### 3.2 Kamus Data Tabel Domain Utama

Berikut adalah kamus data untuk 6 tabel terpenting dalam arsitektur aplikasi:

#### 1. Tabel `users` (Pengguna Aplikasi)
Menyimpan seluruh identitas pengguna dari berbagai role.
| Nama Kolom | Tipe Data | Nullable | Keterangan & Aturan |
|:---|:---|:---:|:---|
| `id` | `BIGINT UNSIGNED` | NO | Auto Increment, Primary Key |
| `name` | `VARCHAR(255)` | NO | Nama lengkap pengguna |
| `email` | `VARCHAR(255)` | NO | Email unik untuk login |
| `password` | `VARCHAR(255)` | NO | Hash password (Bcrypt 12 rounds) |
| `role` | `ENUM('user','admin','superadmin')` | NO | Default: `user`. Tidak mass-assignable |
| `account_type` | `ENUM('umb','external')` | NO | Mahasiswa UMB vs Umum |
| `nim` | `CHAR(11)` | YES | 11 digit angka. Unik global untuk akun UMB |
| `study_program_id` | `BIGINT UNSIGNED` | YES | Foreign Key ke `study_programs.id` |
| `cohort_year` | `SMALLINT UNSIGNED`| YES | Tahun angkatan (contoh: 2024) |
| `phone` | `VARCHAR(20)` | YES | Nomor kontak WhatsApp format E.164 |
| `status` | `ENUM('active','suspended')` | NO | Default: `active` |
| `email_verified_at`| `TIMESTAMP` | YES | Waktu verifikasi email |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | Standar audit waktu Laravel |

#### 2. Tabel `organizations` (Organisasi Mahasiswa)
Menyimpan data induk lembaga kemahasiswaan kampus UMB.
| Nama Kolom | Tipe Data | Nullable | Keterangan & Aturan |
|:---|:---|:---:|:---|
| `id` | `BIGINT UNSIGNED` | NO | Primary Key |
| `faculty_id` | `BIGINT UNSIGNED` | YES | FK ke fakultas (NULL untuk ormawa tingkat universitas) |
| `study_program_id` | `BIGINT UNSIGNED` | YES | FK ke prodi (khusus HIMA) |
| `name` | `VARCHAR(150)` | NO | Nama resmi ormawa |
| `slug` | `VARCHAR(160)` | NO | Unique URL slug |
| `type` | `ENUM(...)` | NO | `bem_u`, `dpm`, `bem_f`, `hima`, `ukm`, `ukk`, `community` |
| `logo_path` | `VARCHAR(255)` | YES | Path file logo di storage publik |
| `status` | `ENUM('active','suspended')` | NO | Default: `active` |

#### 3. Tabel `events` (Data Kegiatan / Acara)
Menyimpan konfigurasi acara, aturan eligibility, dan batasan kuota.
| Nama Kolom | Tipe Data | Nullable | Keterangan & Aturan |
|:---|:---|:---:|:---|
| `id` | `BIGINT UNSIGNED` | NO | Primary Key |
| `organization_id` | `BIGINT UNSIGNED` | NO | FK ke `organizations.id` (On Delete Restrict) |
| `created_by` | `BIGINT UNSIGNED` | NO | FK ke `users.id` pembuat event |
| `title` | `VARCHAR(200)` | NO | Judul kegiatan |
| `slug` | `VARCHAR(220)` | NO | Slug unik untuk URL `/e/{slug}` |
| `summary` | `VARCHAR(300)` | NO | Ringkasan singkat untuk meta deskripsi |
| `description` | `MEDIUMTEXT` | NO | Deskripsi lengkap format Markdown |
| `format` | `ENUM('offline','online','hybrid')`| NO | Format pelaksanaan acara |
| `location_name` | `VARCHAR(150)` | YES | Nama gedung/aula (wajib jika offline/hybrid) |
| `start_at` | `TIMESTAMP` | NO | Waktu mulai acara (WIB) |
| `end_at` | `TIMESTAMP` | NO | Waktu selesai acara (WIB) |
| `registration_open_at` | `TIMESTAMP` | YES | Jadwal pembukaan pendaftaran |
| `registration_close_at`| `TIMESTAMP` | YES | Jadwal penutupan pendaftaran |
| `quota` | `INT UNSIGNED` | YES | Kuota slot (NULL = tanpa batas) |
| `is_paid` | `TINYINT(1)` | NO | 0 = Gratis, 1 = Berbayar |
| `price` | `INT UNSIGNED` | NO | Harga dasar rupiah (0 jika gratis) |
| `skp_points` | `TINYINT UNSIGNED` | YES | Poin SKP yang diperoleh mahasiswa |
| `audience` | `ENUM('public','umb_only','restricted')` | NO | Target audiens kepesertaan |
| `status` | `ENUM('draft','published','cancelled')` | NO | Status publikasi |
| `online_url` | `TEXT` | YES | URL Zoom/Meet (Terenkripsi, private) |
| `wa_group_link` | `TEXT` | YES | Link undangan grup WhatsApp (Terenkripsi, private) |
| `deleted_at` | `TIMESTAMP` | YES | Soft deletes |

#### 4. Tabel `registrations` (Transaksi Pendaftaran Acara)
Menyimpan riwayat tiket, status verifikasi, dan bukti pembayaran.
| Nama Kolom | Tipe Data | Nullable | Keterangan & Aturan |
|:---|:---|:---:|:---|
| `id` | `BIGINT UNSIGNED` | NO | Primary Key |
| `ticket_code` | `VARCHAR(32)` | NO | Kode tiket unik global (contoh: `TK-9B8A7C6D`) |
| `event_id` | `BIGINT UNSIGNED` | NO | FK ke `events.id` (Restrict) |
| `user_id` | `BIGINT UNSIGNED` | NO | FK ke `users.id` (Restrict) |
| `status` | `ENUM(...)` | NO | `pending_verification`, `needs_revision`, `confirmed`, `rejected`, `cancelled` |
| `payment_amount` | `INT UNSIGNED` | YES | Nominal transfer tepat (Harga dasar + Kode unik) |
| `payment_proof_path` | `VARCHAR(255)`| YES | Path bukti di storage privat (terlindungi route auth) |
| `payment_proof_hash` | `CHAR(64)` | YES | SHA256 file bukti bayar (mendeteksi upload ganda) |
| `revision_reason` | `VARCHAR(255)` | YES | Pesan panitia jika bukti bayar tidak jelas |
| `revision_count` | `TINYINT UNSIGNED` | NO | Default: 0. Batas maksimal 3 kali revisi |
| `consent_at` | `TIMESTAMP` | NO | Waktu peserta menyetujui syarat & ketentuan data |
| `UNIQUE(event_id, user_id)`| - | - | Memastikan 1 pendaftaran aktif per user per event |

#### 5. Tabel Pivot `event_faculties` & `event_study_programs`
Menyimpan relasi Many-to-Many untuk pembatasan audiens acara bertipe `restricted`. Menerapkan semantik **OR** (Boleh mahasiswa Fakultas X *ATAU* Mahasiswa Prodi Y) yang dikombinasikan secara **AND** dengan batasan rentang angkatan (`cohort_min` s.d. `cohort_max`).

#### 6. Tabel `registration_status_logs` (Audit Trail)
Merekam setiap perpindahan status pendaftaran secara append-only untuk mencegah manipulasi data panitia:
- Menyimpan `from_status`, `to_status`, `changed_by` (ID panitia/sistem), serta alasan perubahan.

### 3.3 Integritas Referensial & Kebijakan Foreign Key
1. **Pencegahan Penghapusan Data Transaksional (`ON DELETE RESTRICT`):** Relasi dari `registrations` ke `events` dan `users` dilarang menggunakan `CASCADE`. Jika sebuah event memiliki pendaftar, event tersebut tidak dapat dihapus secara fisik dari database, melainkan menggunakan `softDeletes()` untuk mempertahankan keabsahan riwayat transaksi tiket mahasiswa.
2. **Penguncian Baris Transaksi (`Pessimistic Locking`):** Pemotongan sisa kuota saat pendaftaran berjalan di dalam transaksi basis data menggunakan sintaks Eloquent:
   ```php
   DB::transaction(function () use ($event, $user) {
       $lockedEvent = Event::query()->lockForUpdate()->find($event->id);
       // Validasi kuota dan insert pendaftaran
   });
   ```
   Hal ini menjamin integritas kuota meskipun 100 mahasiswa mendaftar secara bersamaan dalam detik yang sama.

### 3.4 Pembekuan Skema (Sign-Off Tag `erd-v1`)
Dokumen tanda tangan persetujuan skema ERD telah diformalkan di [**`docs/diagrams/ERD-SIGNOFF.md`**](file:///c:/laragon/www/TemuKampus/docs/diagrams/ERD-SIGNOFF.md) pada tanggal 28 Oktober 2026. Seluruh tim berkomitmen bahwa setelah tag `erd-v1` dirilis, tidak boleh ada modifikasi berkas migrasi lama yang sudah dimerge; setiap perubahan struktur di masa mendatang wajib melalui migration baru.

---

## BAB IV: IMPLEMENTASI ENAM HALAMAN BLADE & SISTEM DESAIN (P4)

### 4.1 Master Layout & Filosofi UI Anti-Slop
TemuKampus dibangun dengan filosofi desain bersih dan fungsional sesuai standar industri:
- **Tiga Master Layout Terpadu:**
  1. `layouts/app`: Layout publik dan dashboard peserta (Header navigasi, pencarian cepat, profil avatar, dan footer).
  2. `layouts/auth`: Layout terpusat bertema tiket untuk form masuk, registrasi, dan reset password.
  3. `layouts/panel`: Layout operasional dua kolom (sidebar navigasi + konten utama) untuk Panitia Ormawa dan Superadmin.
- **Standar Desain Khas (*Anti-Slop*):**
  - **Motif Tiket Bertakik (`ticket-shape`):** Panel samping dan kartu utama menggunakan lekukan tiket berlubang (*notch mask* CSS) dengan bayangan stiker offset keras (`shadow-ticket`).
  - **Bebas Warna Hex Acak:** 100% pewarnaan merujuk pada token warna Tailwind v4 di `resources/css/app.css` (`cobalt-500`, `ink-900`, `mint-500`, `signal-500`, `paper-100`).
  - **Tipografi Self-Hosted:** Menggunakan font modern `Bricolage Grotesque` untuk headline display dan `Plus Jakarta Sans` untuk teks isi.

---

### 4.2 Halaman 1: Beranda Publik (`/`)
- **Tujuan Halaman:** Halaman etalase utama penemuan kegiatan kampus.
- **Fitur Kunci:**
  - Hero section dinamis dengan poster tumpuk.
  - Chip filter sekali-klik: *Gratis, Ber-SKP, Minggu Ini*, dan 3 Kategori Teratas.
  - Section personalisasi *"Cocok untuk Kamu"* khusus mahasiswa UMB login (menyeleksi event yang sesuai dengan prodi mahasiswa secara instan).
  - Cache server cerdas 60 detik untuk section publik guna menjamin efisiensi server.

| Tampilan Desktop (1440 px) | Tampilan Mobile (360 px) |
|:---:|:---:|
| ![Beranda Desktop](screenshots/beranda-1440.png) | ![Beranda Mobile](screenshots/beranda-360.png) |

---

### 4.3 Halaman 2: Detail Acara & Panel CTA 11 State (`/e/{slug}`)
- **Tujuan Halaman:** Menampilkan informasi komprehensif acara, jadwal, peta lokasi, syarat audiens, dan panel pendaftaran.
- **Fitur Kunci & Keamanan:**
  - Menampilkan poster resolusi tinggi rasio 4:5 yang dapat diperbesar (*modal zoom*).
  - Integrasi schema metadata SEO JSON-LD (`schema.org/Event`).
  - **Panel CTA Deterministik 11 State:** Mengadopsi evaluasi `RegistrationGate` (menangani status Guest, Profil Belum Lengkap, Belum Buka, Kuota Penuh, hingga Tombol Daftar).
  - **Mobile Sticky CTA Bar:** Tombol pendaftaran mengambang di bawah layar ponsel memudahkan akses mobile.
  - **Keamanan Informasi (BR-13):** Tautan grup WhatsApp dan URL meeting daring tidak dimuat di HTML sebelum peserta sah terkonfirmasi.

| Tampilan Desktop (1440 px) | Tampilan Mobile (360 px) |
|:---:|:---:|
| ![Detail Event Desktop](screenshots/detail-event-1440.png) | ![Detail Event Mobile](screenshots/detail-event-360.png) |

---

### 4.4 Halaman 3: Masuk & Registrasi Akun NIM (`/login`, `/register`)
- **Tujuan Halaman:** Autentikasi headless berbasis Laravel Fortify dengan tampilan Blade kustom.
- **Fitur Kunci:**
  - Switch interaktif antara Akun Mahasiswa UMB dan Akun Umum/Eksternal.
  - **Pengecekan Pola NIM Real-Time:** Saat mahasiswa mengetik 11 digit NIM di form registrasi, sistem langsung mendeteksi dan menampilkan program studi serta tahun angkatan secara otomatis di bawah field input.
  - Toggle tampil/sembunyi password interaktif (Alpine.js).

| Tampilan Halaman Masuk (Login) | Tampilan Halaman Registrasi |
|:---:|:---:|
| ![Halaman Login](screenshots/login-1440.png) | ![Halaman Registrasi](screenshots/register-1440.png) |

---

### 4.5 Halaman 4: Manajemen Tiket Saya (`/tiket`, `/tiket/{code}`)
- **Tujuan Halaman:** Dashboard kepemilikan tiket dan pusat kendali peserta.
- **Fitur Kunci:**
  - Tiket diklasifikasikan ke dalam 4 tab rapi: *Akan Datang, Menunggu Verifikasi, Selesai, Dibatalkan*.
  - Detail tiket bergaya lembar perforasi lengkap dengan **stempel status miring (`x-stamp`)**.
  - Kotak peringatan aksi cepat jika panitia meminta revisi bukti transfer.
  - Tombol mandiri pembatalan pendaftaran sebelum acara berlangsung.

| Tampilan Daftar Tiket Saya | Tampilan Detail E-Tiket |
|:---:|:---:|
| ![Daftar Tiket](screenshots/tiket-saya-1440.png) | ![Detail Tiket](screenshots/tiket-detail-1440.png) |

---

### 4.6 Halaman 5: Wizard Pembuatan Acara Panitia (`/panitia/acara/buat`)
- **Tujuan Halaman:** Formulir terpadu bagi panitia ormawa untuk merilis acara baru.
- **Fitur Kunci:**
  - Wizard 4 langkah interaktif (*Step 1: Info Dasar & Poster, Step 2: Waktu & Lokasi, Step 3: Peserta & Syarat, Step 4: Biaya & Rekening*).
  - Dilengkapi komponen *Live Ticket Preview* yang langsung memperbarui bentuk kartu tiket saat panitia mengetik judul dan harga acara.
  - Editor deskripsi Markdown dengan tombol pintas format yang ramah layar sentuh (target sentuh ≥ 44 px).

| Tampilan Wizard Acara Panitia (1440 px) |
|:---:|
| ![Wizard Acara Panitia](screenshots/panitia-wizard-1440.png) |

---

### 4.7 Halaman 6: Dashboard Analitik Superadmin (`/admin`)
- **Tujuan Halaman:** Pusat pengawasan operasional seluruh kegiatan universitas.
- **Fitur Kunci:**
  - 4 Kartu Metrik Utama: *Total Acara Aktif, Pendaftaran Bulan Ini, Ormawa Terdaftar, Menunggu Verifikasi*.
  - Grafik tren pendaftaran 30 hari terakhir.
  - Antrean aksi cepat persetujuan pengajuan kepengurusan ormawa baru.
  - Panel audit program studi tak dikenal guna pemeliharaan master data.

| Tampilan Dashboard Superadmin (1440 px) |
|:---:|
| ![Dashboard Superadmin](screenshots/admin-dashboard-1440.png) |

---

### 4.8 Halaman Pratinjau Komponen Pengembang (`/_dev/komponen`)
Untuk memastikan konsistensi antarmuka sebelum rilis, tim menyediakan halaman showcase komponen yang hanya aktif di environment `local`:
- Menampilkan seluruh varian tombol (`primary`, `secondary`, `danger`), badge status, status pill, stempel, modal zoom, input form, hingga komponen toast notifikasi.

| Katalog Komponen UI Pengembang (`/_dev/komponen`) |
|:---:|
| ![Katalog Komponen](screenshots/dev-komponen-1440.png) |

---

## BAB V: FONDASI DATA, MIGRATION, ELOQUENT, & SEEDER (P5)

### 5.1 Struktur Berkas Migrasi Database
Seluruh struktur tabel dibuat secara murni menggunakan migration Laravel tanpa manipulasi manual di HeidiSQL/phpMyAdmin:
1. `0001_01_01_000000_create_users_table.php`
2. `0001_01_01_000001_create_cache_table.php`
3. `0001_01_01_000002_create_jobs_table.php`
4. `2026_10_28_000001_create_faculties_table.php`
5. `2026_10_28_000002_create_study_programs_table.php`
6. `2026_10_28_000003_create_categories_table.php`
7. `2026_10_28_000004_add_temukampus_columns_to_users_table.php`
8. `2026_10_28_000005_create_organizations_table.php`
9. `2026_10_28_000006_create_organization_members_table.php`
10. `2026_10_28_000007_create_organizer_applications_table.php`
11. `2026_10_28_000008_create_events_table.php`
12. `2026_10_28_000009_create_event_faculties_table.php`
13. `2026_10_28_000010_create_event_study_programs_table.php`
14. `2026_10_28_000011_create_event_form_fields_table.php`
15. `2026_10_28_000012_create_registrations_table.php`
16. `2026_10_28_000013_create_registration_status_logs_table.php`
17. `2026_10_28_000014_create_moderation_logs_table.php`

### 5.2 Implementasi PHP Backed Enums
Seluruh status, peran, dan format divalidasi ketat menggunakan fitur PHP Backed Enum guna meniadakan *magic strings* di dalam controller dan view:
- `App\Enums\Role`: `User`, `Admin`, `Superadmin`.
- `App\Enums\AccountType`: `Umb`, `External`.
- `App\Enums\EventFormat`: `Offline`, `Online`, `Hybrid`.
- `App\Enums\EventStatus`: `Draft`, `Published`, `Cancelled`.
- `App\Enums\RegistrationStatus`: `PendingVerification`, `NeedsRevision`, `Confirmed`, `Rejected`, `Cancelled`.
- `App\Enums\RegistrationGateState`: 11 state deterministik evaluasi pendaftaran.
- `App\Enums\OrganizationType`: `BemU`, `Dpm`, `BemF`, `Hima`, `Ukm`, `Ukk`, `Community`.

Setiap enum dilengkapi method pendukung seperti `label()` berbahasa Indonesia dan `color()` untuk pemetaan visual badge otomatis.

### 5.3 Model Eloquent & Query Scopes Khusus
Model Eloquent dikonfigurasi dengan relasi lengkap, proteksi mass-assignment, serta custom query scopes untuk mencegah duplikasi logika query:
- `Event::visible()`: Mengambil event yang berstatus `published` dan tidak disembunyikan (`hidden_at IS NULL`).
- `Event::upcoming()`: Mengurutkan kegiatan terdekat yang belum selesai (`end_at >= now()`).
- `Event::eligibleFor(User $user)`: Memfilter acara secara dinamis di level database berdasarkan prodi, fakultas, dan angkatan mahasiswa yang login.
- `Model::preventLazyLoading(! app()->isProduction())`: Dinyalakan di `AppServiceProvider` untuk memastikan tidak ada masalah performa **N+1 queries** yang lolos ke tahap pengujian.

### 5.4 Seeding Data Referensi Kampus UMB & DemoSeeder
Data awal aplikasi diisi secara realistis melalui parsing CSV di `database/seeders/data/`:
- **6 Fakultas UMB:** FASILKOM, Fakultas Teknik, Fakultas Ekonomi & Bisnis, Fakultas Ilmu Komunikasi, Fakultas Psikologi, Fakultas Desain & Seni Kreatif.
- **17 Program Studi S1:** Lengkap dengan kode 3 digit NIM (misal: `415` = Teknik Informatika, `418` = Sistem Informasi).
- **41 Organisasi Mahasiswa Aktif:** BEM UMB, DPM, seluruh HIMA prodi, serta UKM/UKK (OASE, Basket, Resimen Mahasiswa, Pramuka, dll.).
- **DemoSeeder:** Mengisi data simulasi realistis dalam hitungan detik:
  - 47 Organisasi mahasiswa.
  - 8 Akun panitia ormawa.
  - 80 Akun mahasiswa peserta.
  - 18 Event kampus (gratis, berbayar, ber-SKP, offline, online, hybrid).
  - 300 Riwayat pendaftaran dengan berbagai status.

### 5.5 Rute Akses Cepat Pengujian Dosen (`/_dev/masuk/{id}`)
Untuk mempermudah dosen penguji meninjau sistem dari sudut pandang berbagai aktor tanpa kerepotan registrasi akun, tim menyediakan rute pintas khusus di lingkungan lokal (`APP_ENV=local`):
- **Superadmin:** Akses URL `http://temukampus.test/_dev/masuk/1`
- **Panitia BEM/HIMA:** Akses URL `http://temukampus.test/_dev/masuk/2`
- **Mahasiswa Peserta:** Akses URL `http://temukampus.test/_dev/masuk/10`

---

## BAB VI: PENJAMINAN KUALITAS & PETUNJUK DEMO

### 6.1 Hasil Pengujian Otomatis Pest (831 Tests Passed)
Kualitas logika bisnis dan alur transaksi dijaga menggunakan framework pengujian **Pest 5.3**:
- Total Pengujian: **831 Feature & Unit Tests**
- Total Assertions: **3.518 Validasi**
- Status: **100% Passed (0 Failures, 0 Errors)**

Setiap aturan bisnis penting (keamanan IDOR panitia, isolasi kuota, kerahasiaan link Zoom/WA, format 11 digit NIM, validasi bukti bayar) memiliki pengujian otomatis khusus.

```text
 PASS  Tests\Unit\...
 PASS  Tests\Feature\RegistrationGateTest
 PASS  Tests\Feature\EventDetailCtaPanelTest
 PASS  Tests\Feature\EventActionTest
 PASS  Tests\Feature\EventDetailTest
 PASS  Tests\Feature\SeederTest
 ...
 Tests:    831 passed (3518 assertions)
 Duration: 36.06s
```

### 6.2 Hasil Analisis Statis (Larastan Level 6) & Format Pint
- **PHPStan / Larastan:** Lolos Level 6 dengan **0 errors** (menjamin keamanan tipe data pada setiap controller, service, dan model).
- **Laravel Pint:** Lolos format standar PSR-12 dan preset resmi Laravel.

### 6.3 Audit Aksesibilitas WCAG 2.2 AA
Pengujian antarmuka telah diaudit secara ketat pada breakpoint layar **360 px (Mobile), 768 px (Tablet), dan 1440 px (Desktop)**:
- Target sentuh tombol mobile memenuhi standar minimal **44×44 px**.
- Kontras rasio teks terhadap latar belakang di atas **4.5:1** (Lolos WCAG 2.2 AA).
- Navigasi keyboard penuh (`Tab` dan `Enter`) dengan indikator fokus kontras tinggi.
- Mendukung fitur sistem operasi `prefers-reduced-motion` bagi pengguna sensitif gerak.

### 6.4 Panduan Menjalankan Aplikasi di Laragon

Aplikasi dapat dijalankan secara mandiri di komputer penguji dengan langkah sederhana:

```powershell
# 1. Masuk ke folder root proyek
cd C:\laragon\www\temukampus

# 2. Pastikan file .env tersedia dan generate key
Copy-Item .env.example .env
php artisan key:generate

# 3. Sinkronkan dependensi Composer & NPM
composer install
npm install

# 4. Bangun ulang basis data lokal dan isi seeder
php artisan migrate:fresh --seed

# 5. Compile asset frontend
npm run build

# 6. Hubungkan storage publik
php artisan storage:link

# 7. Jalankan unit test untuk memastikan integritas
php artisan test
```
Buka browser dan akses URL: **`http://temukampus.test`** (atau jalankan `php artisan serve`).

---

## BAB VII: KESIMPULAN & RENCANA PASCA-UTS (MENUJU UAS)

### 7.1 Kesimpulan Capaian UTS
1. **Target UTS Tercapai Sempurna:** Seluruh capaian evaluasi UTS P1 (Tema & Tujuan), P2 (Diagram Use Case), P3 (ERD & Data Dictionary), P4 (6 Halaman Blade), dan P5 (Migration & Seeder) telah diselesaikan dengan standar enterprise.
2. **Kesiapan Data Nyata Kampus:** Database tidak menggunakan data asal-asalan, melainkan mengadopsi struktur riil 6 fakultas, 17 program studi, dan 41 ormawa Universitas Mercu Buana.
3. **Desain Berkarakter:** Identitas visual tiket bertakik dan stempel status memberikan pengalaman pengguna yang khas bagi sivitas akademika UMB, bebas dari tampilan template generik.

### 7.2 Rencana Pengembangan Lanjutan (Menuju UAS)
Setelah evaluasi UTS selesai, tim akan melanjutkan roadmap pengembangan Fase 8 s.d. Fase 11:
- **Pendaftaran Inti (Fase 8):** Implementasi form pendaftaran dinamis, reservasi kode unik pembayaran, dropzone bukti transfer, dan pemotongan kuota real-time via transaksi database.
- **Panel Verifikasi Panitia (Fase 9):** Dashboard panitia untuk memeriksa bukti transfer (fitur zoom bukti bayar, tombol setujui, minta revisi, dan tolak).
- **Daftar Hadir & Tiket Barcode (Fase 10):** Generator presensi PDF dompdf dan tiket QR code untuk pemindaian di pintu masuk acara.
- **Rilis Produksi (Fase 11):** Penerapan task scheduler latar belakang (`cron`), pengiriman notifikasi email otomatis via SMTP, dan deployment server cloud.

---

<div align="center">
<b>— DOKUMEN LAPORAN UTS RESMI TEMUKAMPUS —</b><br>
<i>Universitas Mercu Buana · Pemrograman Web Enterprise · 2026</i>
</div>

