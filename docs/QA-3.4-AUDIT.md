# TemuKampus — Laporan Audit QA Responsif, Aksesibilitas (WCAG 2.2 AA) & Anti-Slop (Sub-step 3.4)

| Informasi Audit | Keterangan |
|---|---|
| **Tanggal Audit** | 29 Oktober 2026 |
| **Pemeriksa** | Senior Laravel Engineer & QA Lead TemuKampus |
| **Lingkungan** | Windows 11 Laragon (PHP 8.5.12, MySQL 8.4.3, Laravel 13.39.0) |
| **Metode Audit** | Otomasi browser Chromium Headless v145 via CDP (Port 9333), inspeksi DOM/CSS, validasi pembacaan screen-reader/ARIA, dan verifikasi statis kode Blade |
| **Standar Kepatuhan** | WCAG 2.2 Level AA, Pedoman Desain TemuKampus (`docs/04-DESIGN.md` §11 & §12) |
| **Status Akhir** | **100% Lolos / Hijau** (Semua temuan teratasi dan teruji dengan tes regresi) |

---

## 1. Ruang Lingkup Audit & Matriks Pengujian

Pengujian dilakukan secara menyeluruh pada **11 halaman** di 3 lebar viewport utama serta uji reflow zoom 200%:
1. **Ponsel (Mobile)**: `360 × 800 px`
2. **Tablet**: `768 × 1024 px`
3. **Desktop**: `1440 × 900 px`
4. **Uji Reflow Zoom 200%**: `1440 px` dengan skala halaman 2× (lebar efektif 720 px tanpa horizontal scroll)
5. **Uji Aksesibilitas Khusus**: Navigasi keyboard, kontras warna, pembacaan heading, skip link, atribut ARIA, dan `prefers-reduced-motion: reduce`.

### Halaman yang Diaudit:
1. `/` — Beranda publik
2. `/acara` — Katalog acara
3. `/e/seminar-ai-2026` — Detail acara
4. `/login` — Halaman masuk
5. `/register` — Halaman pendaftaran akun
6. `/tiket` — Tiket saya (terotentikasi pengguna UMB)
7. `/tiket/TK-D9K49Q` — Detail tiket (terotentikasi pengguna UMB)
8. `/panitia/acara/buat` — Wizard buat acara panitia (terotentikasi admin ormawa)
9. `/admin` — Dashboard analitik & moderasi (terotentikasi superadmin)
10. `/_dev/komponen` — Katalog komponen dasar
11. `/_dev/halaman` — Katalog komponen halaman

---

## 2. Matriks Temuan & Status Perbaikan

| Halaman | Komponen / Lokasi | Isu yang Ditemukan | Kategori Standar | Tindakan Perbaikan yang Diterapkan | Status |
|---|---|---|---|---|---|
| **Semua Halaman (Layout App)** | Footer Navigasi (`resources/views/layouts/app.blade.php`) | Tautan "Privasi" berdimensi `42 × 44 px` (lebar kurang 2 px dari batas 44 px) | WCAG 2.5.8 (Target Size), DESIGN §11 | Menambahkan kelas padding horizontal `px-1` pada seluruh tautan footer sehingga lebar sentuh menjadi ≥ 50 px | **Selesai** |
| **Detail Event** | Kartu Penyelenggara (`resources/views/events/show.blade.php`) | Tautan profil organisasi (`HIMA TI`) berdimensi tinggi 40 px | WCAG 2.5.8, DESIGN §11 | Menambahkan kelas `min-h-11` pada pembungkus tautan `<a class="group flex min-h-11 items-center ...">` | **Selesai** |
| **Login & Register** | Card Sisi Kiri / Hero Auth (`resources/views/layouts/auth.blade.php`) | Ikon centang memakai kelas `text-signal-500` telanjang di atas latar gelap | DESIGN §2 (Aturan Kontras Warna Signal) | Mengganti ikon warna signal telanjang dengan badge solid bulat `<span class="bg-signal-500 text-ink-900">` | **Selesai** |
| **Login & Register** | Header Mobile Auth (`resources/views/layouts/auth.blade.php`) | Tautan logo mobile memiliki tinggi 36 px | WCAG 2.5.8, DESIGN §11 | Menambahkan kelas `min-h-11` pada `<a class="mb-6 flex min-h-11 items-center ...">` | **Selesai** |
| **Login & Register** | Tautan Switch Auth (`resources/views/auth/login.blade.php` & `register.blade.php`) | Tautan "Daftar sekarang" & "Masuk" pada footer formulir memiliki area sentuh vertikal terbatas | WCAG 2.5.8, DESIGN §11 | Mengubah tautan menjadi `inline-flex min-h-11 items-center px-1` | **Selesai** |
| **Panel Panitia & Admin** | Topbar Mobile Panel (`resources/views/layouts/panel.blade.php`) | Tautan logo TemuKampus dan tautan "Lihat situs" berdimensi tinggi 32 px dan 20 px | WCAG 2.5.8, DESIGN §11 | Menambahkan kelas `min-h-11` pada logo dan `inline-flex min-h-11 items-center px-2` pada tautan "Lihat situs" | **Selesai** |
| **Wizard Panitia** | Toolbar Markdown Deskripsi (`resources/views/panitia/events/steps/info.blade.php`) | Tombol formatting Markdown (B, I, List, Link) serta tab Tulis/Pratinjau berukuran `36 × 36 px` | WCAG 2.5.8, DESIGN §11 | Menyesuaikan ukuran tombol menjadi `min-h-11 min-w-11` dan tab menjadi `min-h-11 px-3` | **Selesai** |

---

## 3. Hasil Audit Spesifik WCAG 2.2 Level AA

### 3.1 Reflow & Bebas Horizontal Scroll (WCAG 1.4.10)
- **Viewport 360 px**: Seluruh 11 halaman terbukti `scrollWidth <= clientWidth` (0 overflow horizontal). Konten mengalir ke bawah secara alami tanpa ada teks atau tombol yang terpotong.
- **Zoom 200% (720 px)**: Diuji pada skala 200% desktop, semua layout reflow dengan sempurna tanpa pembentukan scrollbar horizontal pada body root.

### 3.2 Kontras Warna Teks & Elemen UI (WCAG 1.4.3 & 1.4.11)
- **Teks Utama (`--color-ink-900`: `#12162B`) di atas Paper (`#F4F6FB`)**: Rasio kontras **14.8:1** (Jauh melampaui batas minimum 4.5:1).
- **Teks Sekunder (`--color-ink-600`: `#424968`) di atas Paper/Surface**: Rasio kontras **7.6:1**.
- **Aksi Brand (`--color-cobalt-500`: `#2447F5`) di atas Putih**: Rasio kontras **6.4:1**.
- **Penegakan Aturan Signal (`--color-signal-500`: `#FF7A2F`)**: Sesuai `04-DESIGN.md` §2, warna Signal **tidak pernah dipakai sebagai teks di atas putih** (rasio 2.6:1). Teks di atas latar Signal selalu memakai `ink-900` (rasio **7.1:1**).

### 3.3 Navigasi Keyboard & Visual Focus Indicator (WCAG 2.1.1 & 2.4.7)
- **Indikator Fokus**: Menggunakan token `:focus-visible { outline: 3px solid var(--color-cobalt-500); outline-offset: 2px; }`. Cincin fokus biru kobalt terlihat kontras dan tajam pada semua elemen interaktif.
- **Skip Link**: Seluruh layout (`app`, `auth`, `panel`) memiliki tautan aksesibilitas `<a href="#konten" class="sr-only focus:not-sr-only ...">Lewati ke konten</a>` yang langsung menjadi elemen fokus pertama saat tombol Tab ditekan.
- **Roving Tabindex pada Tabs**: Komponen `<x-tabs>` mengimplementasikan pergerakan fokus via panah keyboard kiri/kanan, Home, dan End (`role="tablist"` dan `role="tab"`).

### 3.4 Hierarki Heading & Struktur Dokumen (WCAG 1.3.1 & 2.4.6)
- Setiap halaman dipastikan memiliki tepat **satu elemen `<h1>`**.
- Halaman detail tiket yang berfokus pada konten kartu menyertakan `<h1 class="sr-only">` untuk keterbacaan pembaca layar tanpa mengacaukan tata letak visual.
- Tidak ada lonjakan level heading yang tidak logis (misalnya langsung dari `h1` ke `h4`).

### 3.5 Aksesibilitas Gambar & Ikon (WCAG 1.1.1)
- Seluruh elemen `<img>` memiliki atribut `alt` yang deskriptif (mis. poster event memuat judul acara).
- Ikon dekoratif memiliki `aria-hidden="true"`.
- Ikon tombol mandiri dilengkapi dengan `:aria-label` dan `:title` dalam Bahasa Indonesia (misalnya tombol format Markdown "Tebal", "Miring", "Daftar", "Tautan").

### 3.6 Media Query `prefers-reduced-motion` (WCAG 2.3.3)
- Diuji dengan mengaktifkan emulasi `prefers-reduced-motion: reduce`.
- Durasi transisi dan animasi CSS langsung dipangkas menjadi `0.01ms` (`!important`), meniadakan pergerakan yang memicu ketidaknyamanan vestibular bagi pengguna yang sensitif.

---

## 4. Hasil Pemeriksaan Daftar Anti-Slop (`docs/04-DESIGN.md` §12)

| Kriteria Anti-Slop | Hasil Pengujian | Bukti Verifikasi |
|---|---|---|
| **Tidak ada gradien dekoratif ungu/neon** | **Lolos** | Palet hanya menggunakan warna solid yang bermakna (Cobalt, Ink, Paper, Surface, Signal, Mint, Danger). |
| **Tidak ada pemisah titik tengah ("·") antar metadata** | **Lolos** | Terverifikasi via regex test dan audit seluruh template Blade (0 pelanggaran). |
| **Tidak ada emoji sebagai ikon UI** | **Lolos** | Seluruh ikon bersumber dari 1 set konsisten Lucide SVG (`<x-icon>`). |
| **Tidak ada kode hex warna hardcoded di view** | **Lolos** | Terverifikasi via feature test otomatis `AccessibilityAndResponsiveTest` (0 hex di file Blade). |
| **Radius bertingkat sesuai fungsi** | **Lolos** | Chip (`999px`), kontrol input/tombol (`12px`), kartu event (`20px`), tiket (`28px`), bottom sheet (`24px`). |
| **Karakter unik platform** | **Lolos** | Motif tiket bertakik (`x-ticket`), stempel status miring (`x-stamp`), bayangan stiker keras (`4px 4px 0 0 #12162B`). |

---

## 5. Bukti Tangkapan Layar (33 Berkas)

Seluruh bukti tangkapan layar tersimpan di direktori `docs/screenshots/`:

| No | Halaman | Resolusi 360 px (Mobile) | Resolusi 768 px (Tablet) | Resolusi 1440 px (Desktop) |
|:---:|---|---|---|---|
| 1 | **Beranda** (`/`) | `beranda-360.png` | `beranda-768.png` | `beranda-1440.png` |
| 2 | **Katalog Acara** (`/acara`) | `acara-360.png` | `acara-768.png` | `acara-1440.png` |
| 3 | **Detail Acara** (`/e/seminar-ai-2026`) | `detail-event-360.png` | `detail-event-768.png` | `detail-event-1440.png` |
| 4 | **Masuk / Login** (`/login`) | `login-360.png` | `login-768.png` | `login-1440.png` |
| 5 | **Daftar Akun** (`/register`) | `register-360.png` | `register-768.png` | `register-1440.png` |
| 6 | **Tiket Saya** (`/tiket`) | `tiket-saya-360.png` | `tiket-saya-768.png` | `tiket-saya-1440.png` |
| 7 | **Detail Tiket** (`/tiket/TK-D9K49Q`) | `tiket-detail-360.png` | `tiket-detail-768.png` | `tiket-detail-1440.png` |
| 8 | **Wizard Acara Panitia** (`/panitia/acara/buat`) | `panitia-wizard-360.png` | `panitia-wizard-768.png` | `panitia-wizard-1440.png` |
| 9 | **Dashboard Superadmin** (`/admin`) | `admin-dashboard-360.png` | `admin-dashboard-768.png` | `admin-dashboard-1440.png` |
| 10 | **Dev Komponen** (`/_dev/komponen`) | `dev-komponen-360.png` | `dev-komponen-768.png` | `dev-komponen-1440.png` |
| 11 | **Dev Halaman** (`/_dev/halaman`) | `dev-halaman-360.png` | `dev-halaman-768.png` | `dev-halaman-1440.png` |

---

## 6. Kesimpulan & Rekomendasi
Sub-step **3.4** telah selesai dilaksanakan secara komprehensif. Seluruh 6 halaman inti UTS beserta layout pembungkus publik, auth, dan panel telah terverifikasi responsif, aksesibel, ramah pengguna mobile, serta bebas dari segala bentuk "AI slop".
Aplikasi siap untuk melangkah ke sub-step penutupan UTS: **3.5** (Checklist kumpul UTS, penandaan git tag `v0.1-uts`, dan konfirmasi 6 halaman ke dosen).

