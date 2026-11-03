# 12 — UI Visual Alignment Plan (TemuKampus)

Dokumen ini adalah rencana kerja granular per halaman (*1 sub-step = 1 halaman*) untuk menyelaraskan seluruh tampilan visual antarmuka TemuKampus agar **100% presisi dan identik** dengan referensi desain visual yang telah diekstrak di `scratch/visual_screens/` (37 layar dari *TemuKampus — arah visual*).

---

## 1. Prinsip Utama & Standar Eksekusi

1. **Fokus Tunggal (1 Step = 1 Halaman)**:
   Setiap kali mengeksekusi sub-step, fokus pengerjaan hanya pada 1 halaman (atau 1 pasangan terikat Desktop & Mobile) beserta komponen pendukung langsungnya. Tidak mencampur aduk halaman lain agar perubahan terkontrol dan mudah ditinjau.
2. **Kepatuhan Desain Sistem (Zero Hex Hard-Coding)**:
   Semua styling menggunakan token `@theme` di `resources/css/app.css`:
   - Primary Brand: `--color-cobalt-500: #2447f5;`
   - Dark Contrast / Accent Ink: `--color-ink-900: #12162b;`
   - Secondary Text: `--color-ink-500: #5c6482;`
   - Border: `--color-ink-200: #d5d9e6;`
   - Background: `--color-paper: #f4f6fb;`
   - Highlight Signal: `--color-signal-500: #ff7a2f;`
   - Success Mint: `--color-mint-700: #0b6b54;`
   - Display Font: `Bricolage Grotesque Variable` (`font-display`)
   - Body Font: `Plus Jakarta Sans Variable` (`font-sans`)
   - Shadow Sticker: `4px 4px 0 0 var(--color-ink-900)`
3. **Ciri Khas Visual TemuKampus**:
   - **Ticket Notch (Takik Tiket)**: Efek potongan radial di tepi tiket (`radial-gradient` dengan CSS variable `--ny` untuk posisi vertikal takik) berpadu garis putus-putus (`border-dashed`).
   - **Hard Sticker Shadow**: Tombol dan kartu sorotan menggunakan bayangan tegas *sticker shadow* tanpa blur (`box-shadow: 4px 4px 0 var(--ink)`).
   - **Badge Semantik**:
     - `.price`: Hitam pekat (`bg-ink-900 text-white`)
     - `.skp`: Biru kobalt (`bg-cobalt-500 text-white`)
     - `.free`: Putih border hijau mint (`border border-mint-700 text-mint-700 bg-white`)
     - `.left`: Oranye signal (`bg-signal-500 text-ink-900 font-bold`)
     - `.req`: Putih border hitam (`border border-ink-900 text-ink-900 bg-white`)
   - **Stamp Miring**: Stempel status diagonal (`transform: rotate(-3deg)`) untuk status tiket.
4. **Jaminan Kualitas (Definition of Done)**:
   - Tampilan presisi di Desktop (1280px+) dan Mobile (390px, WhatsApp browser friendly).
   - Pest feature test tetap 100% hijau (seluruh logika bisnis BR-xx & FR-xx terjaga utuh).
   - Kode lulus `vendor/bin/pint` dan `vendor/bin/phpstan analyse`.
   - DOM Render Test terhadap database lokal `temukampus` sukses tanpa error Blade/PHP.

---

## 2. Struktur Pembagian Batch & Sub-Step

Rencana kerja ini dibagi menjadi **7 Kelompok (Batch)** dengan total **32 Sub-Step Terfokus**:

```
docs/12-UI-VISUAL-ALIGNMENT-PLAN.md
 ├── Batch 1: Halaman Publik & Mahasiswa (Step V1.1 – V1.7)
 ├── Batch 2: Autentikasi & Akun Pengguna (Step V2.1 – V2.6)
 ├── Batch 3: Panel Panitia — Dashboard & Pembuatan Acara (Step V3.1 – V3.7)
 ├── Batch 4: Panel Panitia — Operasional & Kehadiran (Step V4.1 – V4.3)
 ├── Batch 5: Superadmin & Panel Moderasi (Step V5.1 – V5.6)
 ├── Batch 6: Halaman Informasi & Error (Step V6.1 – V6.3)
 └── Batch 7: Email Branding & Konfigurasi Pengiriman (Step V7.1)
```

---

## 3. Rincian Eksekusi Per Sub-Step

### BATCH 1: Halaman Publik & Mahasiswa (Eksplorasi & Pendaftaran)

#### [x] Step V1.1 — Beranda (Home)
- **Revisi (lanjutan V1.1)**: splash "tiket tercetak" 2,32 s dengan 8 adegan berurutan (kartu masuk, logo, wordmark, perforasi, label, kode tiket, stempel, layar terbelah) + reveal hero ditahan sampai splash selesai.
- **Revisi (lanjutan V1.1)**: navbar berubah menjadi kapsul mengambang saat digulir (radius penuh, border Ink, blur latar, bayangan stiker 4 px, wordmark menyusut) dengan garis progres gulir di bibir kapsul.
- **Revisi (lanjutan V1.1)**: kepadatan beranda ditambah empat section nyata — "Telusuri per kategori" (6 tile), "Baru ditambahkan" (3 kartu), "Daftar acara, tiga langkah", dan ajakan penyelenggara bertakik.

- **Target File**: `resources/views/home.blade.php`, `resources/views/home/sections/hero.blade.php`, `resources/views/home/sections/upcoming.blade.php`, `resources/views/home/sections/skp.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Beranda desktop.html` & `Beranda.html`
- **Penyelarasan Visual**:
  - Hero headline besar yang tegas (`font: 800 68px/.98 var(--font-display)` pada desktop, `36px` pada mobile).
  - Search bar tiket bertakik (`ticket-shape` dengan `--ny: 50%`) terintegrasi tombol aksi cari.
  - Chip filter pills melengkung penuh (`rounded-full`) dengan border hitam tegas 1.5px.
  - Komposisi 3 kartu kipas (*fan cards*) dengan rotasi `-6deg`, `0deg`, `6deg` berbayang `6px 6px 0 var(--ink)` pada desktop.
  - Grid "Segera Berlangsung" 4 kolom desktop / 2 kolom mobile dengan badge harga, SKP, sisa kuota, dan penyelenggara.
  - Mobile bottom navigation bar 4 tab (*Beranda, Cari, Tiket, Akun*).
- **Verifikasi**: Uji render responsif 1280px & 390px, pastikan cache 60s tetap bekerja normal.

#### [x] Step V1.2 — Katalog Acara (Event Catalog)
- **Target File**: `resources/views/events/index.blade.php`, `resources/views/components/event-card.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Katalog.html` & `Katalog mobile.html`
- **Penyelarasan Visual**:
  - Search box tiket di bagian atas katalog.
  - Sidebar filter rapi (kategori, format, waktu, status biaya, SKP) pada desktop; filter bottom drawer pada mobile.
  - Grid kartu acara dengan rasio poster 4:5 yang proporsional, tipografi judul tebal, pill badges yang konsisten.
  - Navigasi pagination kustom dengan border dan shadow sticker.
- **Verifikasi**: Filter interaktif URL query params tetap berfungsi mulus.

#### [x] Step V1.3 — Detail Acara (Event Detail)
- **Target File**: `resources/views/events/show.blade.php`, `resources/views/events/partials/cta-panel.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Detail desktop.html` & `Detail event.html`
- **Penyelarasan Visual**:
  - Layout 3 kolom desktop: Poster vertikal kiri (radius 20px, border 1.5px), Kolom tengah detail (badge stack, judul 46px, avatar organisasi, kotak waktu & lokasi, siapa yang boleh ikut, markdown deskripsi), Kolom kanan kotak tiket sticky bertakik.
  - Kotak tiket sticky: Nominal harga besar `42px`, progress bar sisa kuota, batas pendaftaran, tombol CTA "Daftar & bayar", tombol "Tambah ke kalender", dan tombol WhatsApp share.
  - Mobile layout: Poster atas, ringkasan jelas, floating CTA bar di bawah layar dengan harga dan tombol aksi.
- **Verifikasi**: 11 state CTA panel (termasuk status kuota habis, eligibility, dll) tampil sesuai skenario.

#### [x] Step V1.4 — Formulir Pendaftaran Acara (Registration Form)
- **Target File**: `resources/views/events/register.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Form pendaftaran.html` & `Registrasi mobile.html`
- **Penyelarasan Visual**:
  - Header ringkasan acara yang didaftar.
  - Rincian transfer pembayaran: Nominal total tebal dengan kode unik 3 digit, instruksi nomor rekening / QRIS ormawa yang mudah disalin.
  - Dropzone upload bukti bayar berpola garis miring halus (*repeating diagonal pattern*), border dashed, dan preview interaktif setelah file dipilih.
  - Checkbox persetujuan syarat & ketentuan.
  - Tombol submit berbayang sticker shadow `4px 4px 0 var(--ink)`.
- **Verifikasi**: Validasi upload bukti maksimal 4MB (JPG/PNG/PDF), pencegahan dobel submit.

#### [x] Step V1.5 — Tiket Saya (My Tickets Listing)
- **Target File**: `resources/views/tickets/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Tiket.html` & `Tiket saya mobile.html`
- **Penyelarasan Visual**:
  - Tab navigasi: Tiket Aktif vs Riwayat Selesai/Batal.
  - Kartu tiket berbentuk tiket fisik dengan takik radial di kedua sisi (`--ny`), garis putus-putus vertikal/horizontal pemisah kode tiket.
  - Stempel status jelas: Menunggu Verifikasi (oranye), Terkonfirmasi (hijau), Perlu Revisi (amber), Batal/Ditolak (merah).
  - Ringkasan tanggal acara, jam, lokasi, dan tombol cepat "Buka Tiket".
- **Verifikasi**: Data tiket terisolasi per pengguna login.

#### [x] Step V1.6 — Detail Tiket Peserta (Ticket Show)
- **Target File**: `resources/views/tickets/show.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Detail tiket.html`
- **Penyelarasan Visual**:
  - Tiket perforated lebar dengan takik radial, mini poster acara di dalam tiket, dan stempel diagonal "Terkonfirmasi".
  - Kode tiket besar tebal (`TK-XXXXXX`) dengan petunjuk meja registrasi.
  - Horizontal progress stepper: *Terkirim -> Diverifikasi -> Terkonfirmasi -> Hadir*.
  - Panel tombol aksi: Tombol "Gabung grup WhatsApp" (hanya muncul saat confirmed), tombol "Tambah ke Kalender", preview bukti bayar yang diupload, serta tautan pembatalan.
- **Verifikasi**: Akses link WA group & URL online terlindungi hanya untuk pendaftar terkonfirmasi.

#### [x] Step V1.7 — Halaman Profil Organisasi Publik
- **Target File**: `resources/views/organizations/show.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Organisasi saya.html`
- **Penyelarasan Visual**:
  - Banner header organisasi dengan avatar logo bulat ber-border.
  - Badge jenis organisasi (BEM, HIMA, UKM, UKK) dan centang verifikasi UMB.
  - Deskripsi tentang organisasi dan kontak narahubung resmi.
  - Tab daftar acara: "Acara Mendatang" dan "Arsip Acara Lalu".
- **Verifikasi**: Event yang tampil hanya event yang berstatus `published`.

---

### BATCH 2: Autentikasi & Akun Pengguna

#### [x] Step V2.1 — Halaman Masuk (Login)
- **Target File**: `resources/views/auth/login.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Login.html`
- **Penyelarasan Visual**:
  - Layout split screen: Kolom kiri ilustrasi grafis geometris brand TemuKampus dengan kutipan inspiratif; Kolom kanan kartu formulir login yang bersih.
  - Input email/NIM dan password dengan toggle lihat password.
  - Tombol submit "Masuk ke Akun" dengan sticker shadow.
  - Tautan "Lupa password?" dan "Belum punya akun? Daftar".
- **Verifikasi**: Rate limiter login, flash error alert saat kredensial salah, redirect `intended`.

#### [x] Step V2.2 — Halaman Pendaftaran (Register)
- **Target File**: `resources/views/auth/register.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Registrasi.html`
- **Penyelarasan Visual**:
  - Toggle tab jenis akun: "Mahasiswa UMB" (memerlukan NIM 11 digit) vs "Umum / Luar Kampus".
  - Kotak pratinjau otomatis prodi & angkatan saat mahasiswa mengetikkan 11 digit NIM (misal `41524...` -> *Teknik Informatika, Angkatan 2024*).
  - Format nomor WhatsApp berawalan +62 / 08 yang rapi dengan hint petunjuk.
  - Card checklist persyaratan password.
- **Verifikasi**: Soft-verifikasi parser NIM bekerja tanpa reload halaman, akun baru tersimpan dengan benar.

#### [x] Step V2.3 — Lupa Password & Reset Password
- **Target File**: `resources/views/auth/forgot-password.blade.php` & `resources/views/auth/reset-password.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Lupa password.html`
- **Penyelarasan Visual**:
  - Formulir permintaan tautan pemulihan kata sandi yang terpusat dan elegan.
  - Alert banner sukses saat tautan berhasil dikirim ke email mahasiswa.
  - Halaman input kata sandi baru dengan konfirmasi dan visual tombol simpan.
- **Verifikasi**: Token reset password berfungsi dengan validasi masa kedaluwarsa.

#### [x] Step V2.4 — Verifikasi Email & Konfirmasi Sukses
- **Target File**: `resources/views/auth/verify-email.blade.php`, `resources/views/auth/email-verified.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Verifikasi email.html` & `Email terkonfirmasi.html`
- **Penyelarasan Visual**:
  - Ilustrasi amplop / tiket verifikasi di tengah layar.
  - Pesan ramah yang menyebutkan alamat email tujuan verifikasi.
  - Tombol "Kirim Ulang Email Verifikasi" dengan state countdown throttling.
  - Halaman konfirmasi sukses dengan badge centang hijau mint dan tombol "Lanjut ke Beranda".
- **Verifikasi**: Middleware `verified` meredirect dengan tepat.
- **Catatan implementasi (V2.4)**: alih-alih tautan murni, verifikasi memakai **kode 6 angka**
  (hash bcrypt di `users.verification_code_*`, berlaku 60 menit, terkunci setelah 5 percobaan
  salah, throttle 10/menit periksa & 6/menit kirim ulang). Email registrasi kini benar-benar
  terkirim (sebelumnya tidak) dan memuat kode **dan** tautan cadangan. Sukses meredirect ke
  `/?verified=1` (banner mint di `layouts/app`). Halaman `email-verified.blade.php` terpisah
  tidak dibuat — banner sukses di beranda menggantikannya.

#### [x] Step V2.5 — Profil Saya & Pengaturan Akun
- **Target File**: `resources/views/profile/edit.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Profil saya.html`
- **Penyelarasan Visual**:
  - Header profil dengan inisial avatar melingkar.
  - Badge identitas akademik yang *read-only* (NIM, Fakultas, Program Studi, Angkatan).
  - Formulir pembaruan data yang dapat diedit: Nama Lengkap dan Nomor WhatsApp.
  - Bagian ganti kata sandi terpisah dengan konfirmasi.
  - Bagian status keanggotaan organisasi yang diikuti.
- **Verifikasi**: Proteksi NIM tidak dapat diubah sembarangan oleh user biasa (koreksi NIM hanya hak Superadmin).

#### [x] Step V2.6 — Pintu Masuk Penyelenggara & Landing Sesuai Peran
- **Target File**: `resources/views/auth/register.blade.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Http/Responses/LoginResponse.php`
- **Keputusan alur**: satu akun per orang (bukan akun organisasi). Pintu "Perwakilan ormawa" mengisi identitas organisasi + kredensial; satu submit membuat akun **dan** `organizer_applications` berstatus `pending` dalam transaksi yang sama. Persetujuan Superadmin tetap (BR-17) sebagai gerbang anti-penyamaran organisasi.
- **Penyelarasan Visual**:
  - Pemilih peran berupa dua kartu (Peserta / Perwakilan ormawa) dengan ikon dan deskripsi singkat.
  - Jalur penyelenggara: kartu catatan (ditinjau 1–2 hari) + blok "Data organisasi" (nama, jenis, fakultas kondisional untuk Himpunan/BEM Fakultas).
  - NIM & WhatsApp **opsional** di jalur penyelenggara; NIM kosong → `account_type = organisasi`.
  - Tombol submit berubah menjadi "Daftarkan organisasi" saat jalur penyelenggara aktif.
- **Landing setelah login**: `intended` diutamakan; lalu `superadmin → /admin`, `admin → /panitia`, peserta dengan pengajuan pending → `/ajukan-penyelenggara`, selain itu beranda. Halaman publik tetap terbuka untuk semua peran.
- **Verifikasi**: setelah kode email diverifikasi, pemohon dengan pengajuan pending langsung diarahkan ke halaman status pengajuan.

---

### BATCH 3: Panel Panitia — Dashboard & Pembuatan Acara

#### [ ] Step V3.1 — Dashboard Penyelenggara (Organizer Dashboard)
- **Target File**: `resources/views/organizer/dashboard.blade.php`, `resources/views/layouts/panel.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Dashboard panitia.html`
- **Penyelarasan Visual**:
  - Sidebar gelap (`bg-ink-900 text-white`) dengan switcher organisasi aktif, navigasi menu (Dashboard, Acara Saya, Antrean Verifikasi, Check-in, Pengaturan Organisasi).
  - Baris kartu metrik ringkasan (Total Acara, Total Pendaftar, Menunggu Verifikasi dengan badge oranye menyala).
  - Grafik tren pendaftaran mingguan (batang biru kobalt bulat di atas).
  - Daftar acara aktif terdekat dengan aksi cepat kelola.
- **Verifikasi**: Data hanya menampilkan statistik milik organisasi yang sedang aktif dipilih.

#### [ ] Step V3.2 — Manajemen Acara Saya (Organizer Events Index)
- **Target File**: `resources/views/organizer/events/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Acara saya.html`
- **Penyelarasan Visual**:
  - Baris filter tab status: *Semua, Tayang, Draf, Selesai*.
  - Tombol utama "+ Buat Acara Baru" dengan bayangan sticker shadow.
  - Tabel kartu acara dengan thumbnail poster, tanggal, ringkasan kuota terisi, status badge, dan dropdown aksi (Edit, Pratinjau, Verifikasi, Check-in, Batalkan).
  - Tampilan *empty state* saat belum ada acara.
- **Verifikasi**: Otorisasi `EventPolicy` memastikan panitia hanya bisa melihat/mengedit acaranya sendiri.

#### [ ] Step V3.3 — Wizard Buat Acara: Langkah 1 (Info Dasar & Poster)
- **Target File**: `resources/views/organizer/events/create.blade.php` (Langkah 1)
- **Referensi Visual**: `scratch/visual_screens/Wizard event.html` & `Wizard langkah 1.html`
- **Penyelarasan Visual**:
  - Header progress stepper 4 tahap (*1. Informasi -> 2. Jadwal & Lokasi -> 3. Biaya & Kuota -> 4. Target Audiens*).
  - Area unggah poster rasio 4:5 dengan preview gambar langsung di browser.
  - Kolom input Nama Acara, pilihan Kategori Acara, dan textarea deskripsi acara.
  - Tombol navigasi "Simpan Draf" dan "Lanjut ke Langkah 2".
- **Verifikasi**: Validasi dimensi dan tipe file poster (maksimal 3MB).

#### [ ] Step V3.4 — Wizard Buat Acara: Langkah 2 (Jadwal & Lokasi)
- **Target File**: `resources/views/organizer/events/create.blade.php` (Langkah 2)
- **Referensi Visual**: `scratch/visual_screens/Wizard langkah 2.html`
- **Penyelarasan Visual**:
  - Selector format pelaksanaan: *Tatap Muka, Online (Daring), Hybrid*.
  - Input tanggal & waktu mulai serta selesai acara.
  - Input nama gedung & ruangan (untuk tatap muka) atau URL platform webinar/Zoom (untuk daring, dengan keterangan bahwa link baru tampil untuk peserta terkonfirmasi).
  - Input batas akhir waktu pendaftaran.
- **Verifikasi**: Validasi jadwal mulai harus di masa depan, selesai setelah mulai.

#### [ ] Step V3.5 — Wizard Buat Acara: Langkah 3 (Biaya, Kuota & Pembayaran)
- **Target File**: `resources/views/organizer/events/create.blade.php` (Langkah 3)
- **Referensi Visual**: `scratch/visual_screens/Wizard event.html` (Langkah 3)
- **Penyelarasan Visual**:
  - Toggle jenis biaya: *Gratis* vs *Berbayar*.
  - Input harga tiket dalam Rupiah (dengan format pemisah ribuan otomatis).
  - Input kuota maksimal peserta dan poin SKP (opsional).
  - Bagian data rekening tujuan transfer bank atau unggah QRIS panitia.
- **Verifikasi**: Input nominal berbayar minimal Rp 1.000, nomor rekening dan nama pemilik wajib ada jika berbayar.

#### [ ] Step V3.6 — Wizard Buat Acara: Langkah 4 (Kelayakan Peserta / Eligibility)
- **Target File**: `resources/views/organizer/events/create.blade.php` (Langkah 4)
- **Referensi Visual**: `scratch/visual_screens/Wizard langkah 4.html`
- **Penyelarasan Visual**:
  - Pilihan radio audiens: *Publik (Umum & UMB)*, *Khusus Mahasiswa UMB*, *Terbatas (Prodi/Angkatan Tertentu)*.
  - Multi-select pill chips untuk pilihan Fakultas dan Program Studi yang diizinkan (semantik OR).
  - Dropdown rentang tahun angkatan yang diizinkan (semantik AND).
  - Ringkasan teks kalimat kelayakan otomatis di bawah pilihan (misal: *"Khusus mahasiswa Fasilkom angkatan 2023 s.d. 2024"*).
- **Verifikasi**: Sesuai dengan aturan bisnis PRD BR-04.

#### [ ] Step V3.7 — Pratinjau & Publikasi Acara (Preview & Publish)
- **Target File**: `resources/views/organizer/events/preview.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Pratinjau dan publikasi.html`
- **Penyelarasan Visual**:
  - Banner bar atas berwarna oranye/biru yang menandakan halaman ini adalah mode *Pratinjau*.
  - Render tampilan penuh persis seperti yang akan dilihat mahasiswa di halaman detail publik.
  - Tombol aksi panitia di bagian atas: "Edit Kembali", "Simpan Sebagai Draf", dan "Publikasikan Sekarang".
- **Verifikasi**: Aksi publikasi mengubah status acara menjadi `published` dan dapat diakses di katalog.

---

### BATCH 4: Panel Panitia — Operasional & Kehadiran

#### [ ] Step V4.1 — Antrean Verifikasi Pembayaran (Payment Verification Queue)
- **Target File**: `resources/views/organizer/registrations/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Verifikasi panitia.html` & `Verifikasi mobile.html`
- **Penyelarasan Visual**:
  - Layout 2 kolom split pada desktop:
    - Sisi kiri: Daftar antrean pendaftar dengan inisial avatar, nama, prodi, nominal transfer, waktu masuk, dan filter status (*Menunggu, Revisi, Semua*).
    - Sisi kanan: Detail pendaftar terpilih, zoom bukti transfer, pengecekan nominal unik (harga + kode unik), peringatan jika bukti transfer terdeteksi duplikat dengan pendaftar lain.
  - 3 Tombol aksi verifikasi: **Setujui** (hijau/biru), **Minta Revisi** (kuning/putih), dan **Tolak (Final)** (merah).
  - Versi mobile: Daftar kartu yang dapat di-tap untuk membuka modal verifikasi penuh.
- **Verifikasi**: Penolakan bersifat final, persetujuan menerbitkan kode tiket dan mengirim email notifikasi.

#### [ ] Step V4.2 — Ringkasan Acara & Manajemen Peserta
- **Target File**: `resources/views/organizer/events/show.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Ringkasan event.html`
- **Penyelarasan Visual**:
  - Tab navigasi halaman acara: *Ringkasan, Peserta Terdaftar, Pengaturan*.
  - Kartu ringkasan pendapatan tiket (jika berbayar) dan persentase kuota terisi.
  - Tabel peserta dengan kolom: Nama, NIM, Prodi, Status Tiket, Waktu Daftar, dan Waktu Hadir.
  - Tombol "Ekspor CSV" dan "Unduh PDF Daftar Hadir".
- **Verifikasi**: Fitur ekspor CSV dan cetak PDF daftar hadir berfungsi dengan data mutakhir.

#### [ ] Step V4.3 — Check-in Meja Pintu Digital (Door Check-in)
- **Target File**: `resources/views/organizer/events/checkin.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Check-in.html`
- **Penyelarasan Visual**:
  - Header counter kehadiran dengan diagram lingkaran persentase (`conic-gradient` 55% hadir).
  - Input pencarian cepat berbentuk tiket untuk mencari berdasarkan *Nama, NIM, atau Kode Tiket*.
  - Kartu hasil pencarian peserta dengan stempel status, tombol besar "Tandai Hadir" dengan haptic feel.
  - Feed daftar "Baru saja hadir" di bawah dengan waktu pencatatan.
- **Verifikasi**: Pencatatan kehadiran instan, penolakan jika tiket belum terkonfirmasi atau sudah pernah check-in.

---

### BATCH 5: Superadmin & Panel Moderasi

#### [ ] Step V5.1 — Dashboard Superadmin (Admin Overview)
- **Target File**: `resources/views/admin/dashboard.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Dashboard panitia.html` (Superadmin variant)
- **Penyelarasan Visual**:
  - Sidebar superadmin dengan penanda role warna merah/emas pembeda dari panitia.
  - Kartu statistik sistem: *Total Pengguna, Total Acara, Organisasi Aktif, Antrean Pengajuan Penyelenggara*.
  - Panel pintasan moderasi cepat dan log aktivitas terbaru.
- **Verifikasi**: Terproteksi ketat oleh `RoleMiddleware` khusus role `superadmin`.

#### [ ] Step V5.2 — Moderasi Acara Kampus (Event Moderation)
- **Target File**: `resources/views/admin/events/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Moderasi event.html`
- **Penyelarasan Visual**:
  - Tabel seluruh acara kampus dengan filter organisasi dan status moderasi (*Semua, Tayang, Disembunyikan*).
  - Tombol aksi "Sembunyikan Acara" dengan modal alasan moderasi.
  - Tombol "Pulihkan Acara" untuk mengembalikan status tayang.
  - Pill penanda status visibilitas acara.
- **Verifikasi**: Acara yang disembunyikan otomatis hilang dari katalog publik dan pendaftaran baru diblokir.

#### [ ] Step V5.3 — Manajemen Pengguna & Koreksi NIM (User Management)
- **Target File**: `resources/views/admin/users/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Pengguna.html`
- **Penyelarasan Visual**:
  - Tabel pengguna dengan avatar, nama, email, NIM, prodi, role badge, dan status akun (*Aktif / Ditangguhkan*).
  - Tombol modal "Koreksi NIM" dan "Rilis NIM" untuk menangani mahasiswa salah ketik NIM saat registrasi.
  - Tombol aksi "Tangguhkan Akun (Suspend)" dengan input alasan dan pemutusan sesi login seketika.
- **Verifikasi**: Sesuai BR-15, suspend memblokir login dan memutus token sesi aktif.

#### [ ] Step V5.4 — Manajemen Organisasi Kampus (Organization Management)
- **Target File**: `resources/views/admin/organizations/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Organisasi.html`
- **Penyelarasan Visual**:
  - Daftar organisasi kampus (BEM, HIMA, UKM, UKK) dengan logo, nama pembina, ketua, dan jumlah anggota.
  - Tombol review pengajuan organisasi baru (Setujui / Tolak).
  - Tombol toggle status organisasi (*Aktif / Ditangguhkan*).
- **Verifikasi**: Penangguhan organisasi membekukan publikasi acara baru dari organisasi bersangkutan.

#### [ ] Step V5.5 — Manajemen Master Data Kampus (Master Data)
- **Target File**: `resources/views/admin/master/index.blade.php`, `resources/views/admin/master/faculties.blade.php`, `resources/views/admin/master/study-programs.blade.php`, `resources/views/admin/master/categories.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Master data.html`
- **Penyelarasan Visual**:
  - Tab navigasi 3 master data: *Fakultas, Program Studi, Kategori Acara*.
  - Form inline / modal tambah dan edit dengan validasi kode dan nama.
  - Tabel master data rapi dengan counter relasi (misal jumlah prodi di fakultas tersebut).
  - Proteksi tombol hapus yang menampilkan modal peringatan jika data masih memiliki relasi aktif.
- **Verifikasi**: Proteksi integritas referensial (tidak bisa hapus prodi yang masih dipakai mahasiswa).

#### [ ] Step V5.6 — Log Audit Moderasi (Audit Trail)
- **Target File**: `resources/views/admin/logs/index.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Log moderasi.html`
- **Penyelarasan Visual**:
  - Tabel riwayat aksi moderasi superadmin yang kronologis.
  - Kolom: Waktu & Tanggal, Superadmin Pelaksana, Jenis Aksi (Badge warna), Target Objek, Alasan/Catatan.
  - Tombol "Ekspor Log CSV".
- **Verifikasi**: Log bersifat *immutable* (hanya bisa dibaca dan diekspor, tidak ada tombol edit/hapus).

---

### BATCH 6: Halaman Informasi & Error (Static & Support)

#### [x] Step V6.1 — Pusat Bantuan & FAQ (Help Center)
- **Target File**: `resources/views/pages/help.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Bantuan.html`
- **Penyelarasan Visual**:
  - Search box bantuan di header.
  - Kategori bantuan: *Untuk Mahasiswa / Peserta* dan *Untuk Panitia Penyelenggara*.
  - Komponen Accordion FAQ interaktif menggunakan Alpine.js.
  - Kotak kontak narahubung bantuan teknis TemuKampus.
- **Verifikasi**: Interaksi accordion membuka/menutup mulus di mobile & desktop.

#### [x] Step V6.2 — Kebijakan Privasi & Ketentuan Layanan (Privacy & Terms)
- **Target File**: `resources/views/pages/privacy.blade.php`, `resources/views/pages/terms.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Kebijakan privasi.html`
- **Penyelarasan Visual**:
  - Tipografi artikel yang nyaman dibaca (`prose` yang disesuaikan dengan font Jakarta Sans).
  - Penjelasan perlindungan data NIM mahasiswa UMB dan bukti pembayaran.
  - Sidebar daftar isi bab (*anchor links*) di sebelah kiri pada layar desktop.
- **Verifikasi**: Anchor link melompat tepat ke judul bab yang dituju.

#### [x] Step V6.3 — Halaman Error (404 Not Found & 500 Server Error)
- **Target File**: `resources/views/errors/404.blade.php`, `resources/views/errors/500.blade.php`
- **Referensi Visual**: `scratch/visual_screens/Halaman tidak ditemukan.html`
- **Penyelarasan Visual**:
  - Ilustrasi tiket sobek (*torn ticket*) bernuansa TemuKampus.
  - Angka error 404 berukuran besar dengan font display tebal.
  - Pesan teks bersahabat dalam bahasa Indonesia.
  - Tombol utama berbayang sticker "Kembali ke Beranda".
- **Verifikasi**: Tampil dengan benar saat URL tidak ditemukan atau terjadi exception.

---

### BATCH 7: Email Branding & Konfigurasi Pengiriman

#### [ ] Step V7.1 — Desain Template Email Universal TemuKampus & Konfigurasi SMTP Gmail
- **Target File**: `resources/views/emails/layout.blade.php`, `resources/views/emails/auth/reset-password.blade.php`, `resources/views/emails/tickets/confirmed.blade.php`, `resources/views/emails/tickets/needs-revision.blade.php`, `.env.example`
- **Referensi Desain**: Screenshot email resmi tim TemuKampus (senada dengan referensi OTP EcoDrop yang dilampirkan user).
- **Penyelarasan Visual & Konfigurasi**:
  - **Tampilan Visual Email**:
    - Lebar kartu 560px responsif, latar belakang abu-abu terang `#f4f6fb`.
    - Header berlatar Biru Kobalt `#2447f5` dengan logo TemuKampus dan ikon oranye.
    - Sapaan nama pengguna yang ramah dan teks ringkas jelas.
    - Kotak aksi dengan kode tiket / OTP besar di tengah ber-border rapi.
    - Tombol CTA utama rounded dengan warna brand.
    - Footer resmi Universitas Mercu Buana & tautan bantuan.
  - **Konfigurasi Pengiriman via Gmail Asli**:
    - Dokumentasi setup Google App Password 16 karakter di `.env`:
      ```env
      MAIL_MAILER=smtp
      MAIL_HOST=smtp.gmail.com
      MAIL_PORT=587
      MAIL_ENCRYPTION=tls
      MAIL_USERNAME=temukampus.official@gmail.com
      MAIL_PASSWORD=xxxx xxxx xxxx xxxx
      MAIL_FROM_ADDRESS=temukampus.official@gmail.com
      MAIL_FROM_NAME="TemuKampus"
      ```
- **Verifikasi**: Uji kirim email via `php artisan tinker` / notifikasi ke alamat email nyata, email masuk di kotak masuk (inbox) dengan sender nama dan avatar resmi.

---

## 4. Matriks Ringkasan Pelacakan (Tracker)

| Batch | Sub-Step | Halaman / Fitur | Target Blade | Status |
|---|---|---|---|---|
| **B1** | **V1.1** | Beranda (Home) Desktop & Mobile | `home.blade.php` + sections | [x] Selesai |
| **B1** | **V1.2** | Katalog Acara & Filter Drawer | `events/index.blade.php` | [x] Selesai |
| **B1** | **V1.3** | Detail Acara & Panel Sticky Tiket | `events/show.blade.php` | [x] Selesai |
| **B1** | **V1.4** | Formulir Pendaftaran & Upload Bukti | `events/register.blade.php` | [x] Selesai |
| **B1** | **V1.5** | Tiket Saya (Daftar Tiket) | `tickets/index.blade.php` | [x] Selesai |
| **B1** | **V1.6** | Detail Tiket Fisik & Stepper Hadir | `tickets/show.blade.php` | [x] Selesai |
| **B1** | **V1.7** | Halaman Profil Organisasi Publik | `organizations/show.blade.php` | [x] Selesai |
| **B2** | **V2.1** | Halaman Masuk (Login) Split Screen | `auth/login.blade.php` | [x] Selesai |
| **B2** | **V2.2** | Registrasi & Auto Parser NIM 11 Digit | `auth/register.blade.php` | [x] Selesai |
| **B2** | **V2.3** | Lupa Password & Reset Password | `auth/forgot-password.blade.php` | [x] Selesai — `20adf10`/`2a1c0fd` |
| **B2** | **V2.4** | Verifikasi Email & Konfirmasi Sukses | `auth/verify-email.blade.php` | [x] Selesai — kode 6 angka + tautan cadangan |
| **B2** | **V2.5** | Profil Saya & Status Keanggotaan | `profile/show.blade.php` | [x] Selesai — kartu identitas + ringkasan akun + **foto profil (crop/zoom)** |
| **B2** | **V2.6** | Pintu Masuk Penyelenggara & Landing Sesuai Peran | `auth/register.blade.php` | [x] Selesai — dua pintu, satu akun, approval tetap |
| **B3** | **V3.1** | Dashboard Penyelenggara & Metrik | `organizer/dashboard.blade.php` | [ ] Menunggu |
| **B3** | **V3.2** | Manajemen Acara Saya (Tabel Panitia) | `organizer/events/index.blade.php` | [ ] Menunggu |
| **B3** | **V3.3** | Wizard Buat Acara 1: Info & Poster | `organizer/events/create.blade.php` | [ ] Menunggu |
| **B3** | **V3.4** | Wizard Buat Acara 2: Jadwal & Lokasi | `organizer/events/create.blade.php` | [ ] Menunggu |
| **B3** | **V3.5** | Wizard Buat Acara 3: Biaya & Kuota | `organizer/events/create.blade.php` | [ ] Menunggu |
| **B3** | **V3.6** | Wizard Buat Acara 4: Target Audiens | `organizer/events/create.blade.php` | [ ] Menunggu |
| **B3** | **V3.7** | Pratinjau & Publikasi Acara Panitia | `organizer/events/preview.blade.php`| [ ] Menunggu |
| **B4** | **V4.1** | Antrean Verifikasi Pembayaran Split | `organizer/registrations/index.blade.php`| [ ] Menunggu |
| **B4** | **V4.2** | Ringkasan Acara & Peserta (CSV/PDF) | `organizer/events/show.blade.php` | [ ] Menunggu |
| **B4** | **V4.3** | Check-in Digital & Gauge Kehadiran | `organizer/events/checkin.blade.php` | [ ] Menunggu |
| **B5** | **V5.1** | Dashboard Superadmin & Metrik | `admin/dashboard.blade.php` | [ ] Menunggu |
| **B5** | **V5.2** | Moderasi Acara (Sembunyi/Pulih) | `admin/events/index.blade.php` | [ ] Menunggu |
| **B5** | **V5.3** | Manajemen Pengguna & Koreksi NIM | `admin/users/index.blade.php` | [ ] Menunggu |
| **B5** | **V5.4** | Manajemen Organisasi & Pengajuan | `admin/organizations/index.blade.php` | [ ] Menunggu |
| **B5** | **V5.5** | Master Data (Fakultas, Prodi, Kategori)| `admin/master/index.blade.php` | [ ] Menunggu |
| **B5** | **V5.6** | Log Audit Moderasi & Ekspor CSV | `admin/logs/index.blade.php` | [ ] Menunggu |
| **B6** | **V6.1** | Pusat Bantuan & Accordion FAQ | `pages/help.blade.php` | [x] Selesai |
| **B6** | **V6.2** | Kebijakan Privasi & Ketentuan | `pages/privacy.blade.php` | [x] Selesai |
| **B6** | **V6.3** | Halaman 404 Tiket Sobek & 500 Error | `errors/404.blade.php` | [x] Selesai |
| **B7** | **V7.1** | Template Email HTML & Setup Gmail | `emails/layout.blade.php` + .env | [ ] Menunggu |

---

## 5. Prosedur Eksekusi Setiap Step (Standard Operating Procedure)

Setiap kali menjalankan 1 sub-step:
1. **Buka file referensi HTML di `scratch/visual_screens/<nama-file>.html`** untuk memeriksa struktur markup, ukuran font, padding, border, badge, dan token warnanya.
2. **Perbarui Blade view dan komponen pendukung** dengan tetap menjaga blade directives (`@auth`, `@csrf`, `@method`, `@foreach`, dll) dan id/name atribut form.
3. **Jalankan uji DOM render** langsung terhadap view yang diubah untuk memastikan tidak ada syntax error Blade, undefined variable, atau null pointer exception:
   ```powershell
   php artisan test --filter=<NamaTestHalamanTerkait>
   ```
4. **Jalankan audit kualitas kode**:
   ```powershell
   vendor\bin\pint --test
   vendor\bin\phpstan analyse --memory-limit=2G
   ```
5. **Update checkbox di tabel matriks dokumen ini** menjadi `[x]` dan commit ke Git dengan pesan deskriptif:
   ```bash
   git add docs/12-UI-VISUAL-ALIGNMENT-PLAN.md <file-blade-yang-diubah>
   git commit -m "feat(ui): align <nama-halaman> with visual reference (Step V<nomor>)"
   git push origin main
   ```
