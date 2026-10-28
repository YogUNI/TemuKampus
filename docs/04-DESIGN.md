# TemuKampus — Design System

Dokumen ini adalah acuan visual dan UX untuk seluruh halaman. Agent dan manusia wajib mengikutinya; token ada di `resources/css/app.css` (`@theme`), komponen di `resources/views/components`.

> Logo masih tahap iterasi. Palet di bawah mengikuti arah logo terpilih (tiket + pin lokasi, biru kobalt + oranye). Jika logo final berubah, cukup ubah **token** di §13 — jangan hard-code warna di view.

---

## 1. Arah desain

**Subjek.** Platform event kampus untuk mahasiswa UMB. Pengguna utama membuka halaman dari **link WhatsApp di ponsel**, ingin tahu tiga hal dalam hitungan detik: *event apa, kapan, boleh/tidak aku ikut (dan bayar berapa).* Panitia butuh layar kerja yang cepat dan jelas.

**Pekerjaan utama desain.** (1) Membuat poster event menjadi bintang. (2) Membuat keputusan "bisa daftar atau tidak" terbaca tanpa berpikir. (3) Membuat verifikasi bukti bayar secepat memilah foto.

**Satu hal yang diingat orang (spend boldness in one place): motif TIKET.**
- Kartu pendaftaran, tiket peserta, dan kolom pencarian utama berbentuk **tiket dengan takik (notch) dan garis sobekan**.
- Tombol dan kartu unggulan memakai **bayangan offset keras** ("stiker") yang terinspirasi lapisan oranye di logo.
- Status dicap seperti **stempel** miring tipis.
Segala hal lain di halaman dibuat tenang dan disiplin supaya motif ini menonjol.

**Prinsip.**
1. **Poster-first.** Gambar poster adalah visual utama; UI di sekitarnya netral.
2. **Jawab dulu, hias kemudian.** Harga, SKP, syarat peserta, dan sisa kuota tampil sebagai badge terstruktur, bukan paragraf.
3. **Mobile adalah desain utama.** Desktop adalah pelebaran, bukan sebaliknya.
4. **Setiap elemen struktural membawa informasi** (garis, border, nomor, label hanya bila punya arti).
5. **Bahasa manusia.** Kata kerja sederhana, kalimat biasa (sentence case), tanpa jargon sistem.

### 1.1 Catatan peninjauan (menghindari tampilan "default")
Rencana awal diuji terhadap kebiasaan desain otomatis yang umum, lalu diubah:
- ~~Latar krem hangat + aksen terakota~~ → latar **putih kebiruan dingin**; oranye dipakai hemat sebagai sinyal, bukan tema.
- ~~Kartu bulat seragam dengan bayangan abu halus~~ → radius **bertingkat sesuai fungsi**, kartu diam hanya ber-border; bayangan keras hanya untuk elemen yang bisa ditekan/diunggulkan.
- ~~Eyebrow huruf kapital di atas tiap judul, "01/02/03", panah → di tombol, label "KATA — fragmen"~~ → **tidak dipakai**.
- ~~Animasi fade-slide di setiap section~~ → **satu** momen gerak di beranda; selebihnya gerak hanya sebagai respons aksi.
- ~~Satu kata di judul diberi warna/italic~~ → judul memakai satu gaya utuh.

---

## 2. Warna

Empat warna inti + dua semantik. Semua nilai ada skalanya di §13.

| Nama | Hex | Peran |
|---|---|---|
| **Cobalt** | `#2447F5` | Aksi utama, tautan, SKP, fokus |
| **Ink** | `#12162B` | Teks utama, bayangan keras, ikon |
| **Paper** | `#F4F6FB` | Latar halaman (putih kebiruan dingin) |
| **Surface** | `#FFFFFF` | Kartu, form, tiket |
| **Signal** | `#FF7A2F` | Titik "temu", penanda sisa kuota, offset stiker, stempel menunggu |
| **Mint** `#14A37F` / **Danger** `#D93C3C` | | Sukses / galat (selalu disertai teks dan ikon) |

**Aturan kontras (penting).**
- Cobalt di atas putih ≈ **6,4:1** (aman untuk teks). Putih di atas Cobalt sama.
- **Signal (oranye) di atas putih ≈ 2,6:1 — DILARANG untuk teks atau ikon kecil.** Pakai Signal sebagai bidang/titik/bayangan; teks di atas Signal memakai **Ink** (≈ 7:1).
- Teks sekunder minimal `ink-500` (`#5C6482`, ≈ 5,8:1). `ink-400` hanya untuk placeholder/dekoratif.
- Warna tidak boleh menjadi satu-satunya pembeda status: selalu sertakan teks/ikon.

**Pemetaan status pendaftaran** (komponen `x-status-pill` / stempel):

| Status | Label | Warna |
|---|---|---|
| `pending_verification` | Menunggu verifikasi | Amber (`#8A5A00` teks, `#FFF1CC` latar) |
| `needs_revision` | Perlu revisi | Signal (teks Ink, latar `orange-100`) |
| `confirmed` | Terkonfirmasi | Mint (`#0B6B54` teks, `#D8F5EC` latar) |
| `rejected` | Ditolak | Danger (`#C62F2F` teks, `#FDE3E3` latar) |
| `cancelled` | Dibatalkan | Ink-500 di atas `ink-100` |

**Badge event:** `Gratis` (outline Mint), `Rp 25.000` (isi Ink, teks putih), `SKP 2` (isi Cobalt, teks putih), `Khusus TI` (outline Ink), `Sisa 12` (isi Signal, teks Ink), `Penuh` (isi Danger-100, teks Danger-600), `Dibuka 3 Nov` / `Ditutup` (outline ink-500).

---

## 3. Tipografi

| Peran | Keluarga | Catatan |
|---|---|---|
| **Display** (judul, angka besar, stempel) | **Bricolage Grotesque** (variable) | Berkarakter, ramah; bobot 600–800 |
| **Body & UI** | **Plus Jakarta Sans** (variable) | Terbaca di layar kecil; bobot 400/500/600/700 |

Dipasang via npm (`@fontsource-variable/...`), **self-host**, tanpa CDN. Fallback: `ui-sans-serif, system-ui, "Segoe UI", sans-serif`. Jika nama paket berbeda saat instalasi, pilih padanan dengan karakter serupa dan perbarui token — jangan beralih ke font umum seperti Inter/Roboto/Arial.

**Skala** (mobile → desktop, line-height dalam kurung):
| Token | Ukuran | Pemakaian |
|---|---|---|
| `text-xs` | 12 px (16) | Keterangan kecil, hanya bila bukan informasi penting |
| `text-sm` | 14 px (20) | Meta, label form, badge |
| `text-base` | 16 px (26) | Isi, input (min 16 px agar iOS tidak zoom) |
| `text-lg` | 18 px (28) | Lead, deskripsi singkat |
| `text-xl` | 22 px (30) | Judul kartu, subjudul |
| `text-2xl` | 28 px (34) | Judul bagian |
| `text-3xl` | 36 px (40) | Judul halaman |
| `text-hero` | `clamp(2.5rem, 7vw, 4.5rem)` (1.04) | Hanya judul beranda |

**Aturan:**
- Sentence case di semua tempat. **Tanpa huruf kapital semua** untuk label/eyebrow.
- Panjang baris deskripsi ≤ 70 karakter (`max-w-prose`).
- Angka (harga, tanggal, kuota) memakai `font-variant-numeric: tabular-nums`.
- Judul memakai satu gaya (tidak ada satu kata berbeda warna/italic).
- Rata kiri sebagai default; hanya empty state dan hero auth yang boleh rata tengah.

---

## 4. Bentuk, bayangan, dan motif tiket

**Radius bertingkat (bukan satu radius untuk semua):**
| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--radius-chip` | 999px | Chip filter, pill status |
| `--radius-control` | 12px | Input, tombol, select |
| `--radius-badge` | 8px | Badge, tag |
| `--radius-card` | 20px | Kartu event, panel |
| `--radius-ticket` | 28px | Tiket & kolom cari utama |
| `--radius-sheet` | 24px (atas) | Bottom sheet & modal mobile |

**Garis & bayangan:**
- Kartu diam: border `1.5px` `ink-200`, **tanpa bayangan**.
- **Bayangan stiker** (`--shadow-sticker: 4px 4px 0 0 var(--color-ink-900)`) untuk tombol utama dan satu kartu unggulan per layar. Saat ditekan: `translate(2px,2px)` + bayangan menjadi `2px 2px`.
- **Stiker oranye** (`--shadow-sticker-signal: 5px 5px 0 0 var(--color-signal-500)`) untuk tiket peserta dan elemen "sorotan".
- Bayangan lembut (`--shadow-float`) **hanya** untuk layer melayang (dropdown, modal, toast).

**Anatomi tiket (`x-ticket`):**
```
 ╭───────────────────────────────┬──────────╮
 │  [poster kecil]  Judul event   ┆   TK-7F3KQ9│
 │                  Sab, 14 Nov   ┆  [stempel] │   ← takik di sisi kiri & kanan,
 │                  Aula Kampus A ┆  Terkonfirmasi │   garis putus-putus ┆ = sobekan
 ╰───────────────────────────────┴──────────╯
```
Implementasi: dua bagian (utama + stub) dengan `mask` radial-gradient untuk takik dan `border-left: 2px dashed` untuk garis sobekan.
```css
.ticket {
  --notch: 12px; --notch-y: 62%;
  border-radius: var(--radius-ticket);
  -webkit-mask:
    radial-gradient(circle var(--notch) at 0 var(--notch-y), #0000 97%, #000) left / 51% 100% no-repeat,
    radial-gradient(circle var(--notch) at 100% var(--notch-y), #0000 97%, #000) right / 51% 100% no-repeat;
          mask: /* sama */;
}
```
Uji di Chrome, Safari iOS, dan Firefox; sediakan fallback tanpa takik bila `mask` tidak didukung.

**Stempel status** (`x-stamp`): teks display 700, border 2px, radius 8px, `rotate(-3deg)`, warna sesuai §2, opasitas penuh. Bukan dekorasi: ia *adalah* status.

**Ikon.** Satu set saja (Lucide, sebagai komponen SVG inline `<x-icon name="..."/>`), stroke 1.75, ukuran 20/24. Tidak ada emoji sebagai ikon UI, tidak mencampur gaya ikon.

---

## 5. Layout & responsivitas

- **Breakpoint:** `sm 640`, `md 768`, `lg 1024`, `xl 1280`. Kontainer maks **1200 px**, padding sisi 16 (mobile) / 24 / 32.
- **Grid kartu event:** 1 kolom (< 640) → 2 (≥ 640) → 3 (≥ 1024) → 4 (≥ 1280). Rasio poster **4:5** (`aspect-[4/5]`), `object-cover`, titik fokus bisa diatur panitia (v1.5).
- **Navigasi mobile (publik & peserta):** header ringkas (logo + ikon cari + avatar) dan **tab bar bawah** untuk pengguna login: *Beranda · Cari · Tiket · Akun*. Tab bar menghormati `safe-area-inset-bottom`.
- **Navigasi desktop:** header dengan logo, pencarian, "Acara", "Tiket saya", menu akun. Tombol "Ajukan jadi penyelenggara" ada di menu akun, bukan di header utama.
- **Panel (panitia & superadmin):** sidebar kiri (desktop) → drawer (mobile). Tabel berubah menjadi daftar kartu di bawah 768 px.
- **Jarak:** skala 4 px (4, 8, 12, 16, 24, 32, 48, 64). Jarak antar-section 48–64; di dalam kartu 16–24.
- **Target sentuh ≥ 44×44 px.** Tombol utama di mobile bisa **sticky di bawah** layar (detail event & form daftar).

---

## 6. Wireframe halaman kunci (ASCII)

### 6.1 Beranda `/`
```
┌─ Header: [logo TemuKampus]            [Cari] [Masuk] ─┐
│                                                        │
│  Event kampus UMB,                    ┌──┐┌──┐┌──┐     │  ← 3 poster event nyata
│  tanpa cari-cari di grup WA.          │P1││P2││P3│     │     bertumpuk miring tipis
│  Lihat jadwal, cek syarat,            └──┘└──┘└──┘     │     (satu-satunya animasi masuk)
│  daftar sekali jalan.                                  │
│  ╭─────────────────────────────────────╮               │
│  ┆  [ikon cari] Cari event, organisasi, topik ┆ [Cari]  │  ← kolom cari = tiket bertakik
│  ╰─────────────────────────────────────╯               │     (ikon dari set Lucide)
│  (Gratis) (Ber-SKP) (Minggu ini) (Seminar) (Lomba)     │  ← chip filter
├────────────────────────────────────────────────────────┤
│  Segera berlangsung                       Lihat semua  │
│  [kartu][kartu][kartu][kartu]                          │
│  Cocok untuk kamu (hanya bila login & akun UMB)        │
│  [kartu][kartu][kartu]                                 │
│  Ber-SKP                                               │
│  [kartu][kartu][kartu]                                 │
├────────────────────────────────────────────────────────┤
│  Footer: tentang · panduan panitia · privasi · syarat  │
└────────────────────────────────────────────────────────┘
```
Keterangan: judul hero rata kiri, satu gaya. Tidak ada angka statistik "10K+ pengguna" atau blok gradien. Jika belum ada event, hero menampilkan empty state yang mengajak panitia ("Belum ada event. Punya acara? Ajukan jadi penyelenggara.").

### 6.2 Detail event `/e/{slug}`
```
Mobile                              Desktop
┌───────────────┐                   ┌────────────────────────┬──────────────┐
│ [poster 4:5]  │                   │ Judul besar            │ ╭──────────╮ │
│ Judul         │                   │ Organisasi (logo+nama) │ ┆ Rp 25.000 ┆ │ ← panel CTA = tiket
│ HIMA TI       │                   │ [poster 4:5]  Deskripsi│ ┆ Sisa 12   ┆ │   sticky di kanan
│ [SKP 2][Rp25rb]│                  │ (Markdown)    Jadwal   │ ┆ Khusus TI ┆ │
│ Sab 14 Nov 09.00│                 │               Lokasi   │ ┆ [Daftar & bayar]│
│ Aula Kampus A │                   │               Syarat   │ ╰──────────╯ │
│ Syarat peserta│                   └────────────────────────┴──────────────┘
│ Deskripsi ... │
├───────────────┤
│ [Daftar & bayar]│ ← tombol sticky bawah (mobile)
└───────────────┘
```
Panel CTA mengikuti 11 state di PRD §7.4.1. Pesan "tidak eligible" memakai bahasa jelas: *"Event ini khusus mahasiswa Teknik Informatika."* + tautan "Lihat event lain yang cocok untukmu".

### 6.3 Form pendaftaran `/e/{slug}/daftar`
```
┌ Judul event (ringkas) ───────────────────────────┐
│ Datamu (dari profil)                              │
│  Raka Pratama · 41524010001                       │
│  Teknik Informatika · Angkatan 2024   [Ubah profil]│
│ ───────────────────────────────────────────────── │
│ Pembayaran                                        │
│  Transfer tepat:     Rp 25.137  [Salin]           │
│  Bank XYZ 1234567890 a.n. HIMA TI  [Salin]        │
│  atau scan QRIS:     [gambar QRIS]                │
│  Kode unik 137 membantu panitia mencocokkan.      │
│ ───────────────────────────────────────────────── │
│ Bukti bayar                                       │
│  ┌ seret foto/tangkapan layar ke sini ┐ [pratinjau]│
│ [x] Aku setuju datanya dipakai panitia untuk event ini │
│ [ Kirim pendaftaran ]  ← sticky di mobile          │
└────────────────────────────────────────────────────┘
```
Event gratis: bagian pembayaran dan bukti tidak muncul; tombol "Daftar".

### 6.4 Tiket `/tiket/{kode}`
```
╭────────────────────────────────────────╮
│ [stempel: Terkonfirmasi]                │
│ Judul event                             │
│ Sab 14 Nov 2026 · 09.00 WIB             │  ← pemisah titik tengah dihindari;
│ Aula Kampus A                           │     gunakan baris terpisah
┆────────────────────────────────────────┆  ← sobekan
│ Kode tiket  TK-7F3KQ9      [QR di v2]   │
╰────────────────────────────────────────╯
Stepper:  ● Terkirim   ● Diverifikasi   ● Terkonfirmasi   ○ Hadir
[ Gabung grup WhatsApp ]  ← hanya status confirmed
[ Batalkan pendaftaran ]  (tombol sekunder, konfirmasi modal)
```
Saat `needs_revision`: panel oranye berisi alasan panitia + tombol "Kirim bukti baru".

### 6.5 Antrean verifikasi (panitia)
```
┌ Daftar (kiri) ─────────────┬ Pratinjau (kanan) ──────────────────────────┐
│ Cari nama/NIM  [Semua ▾]   │ Raka Pratama · 41524010001 · TI 2024        │
│ ▸ Raka P.   Rp 25.137  2m  │ Nominal seharusnya: Rp 25.137  (kode 137)   │
│   Dina A.   Rp 25.482  5m  │ ┌─────────────────────────┐ ⚠ Bukti ini sama │
│   Budi S.   Rp 25.911  9m  │ │   gambar bukti (zoom)   │   dengan Dina A. │
│   ...                      │ └─────────────────────────┘                 │
│ 12 menunggu · 3 revisi     │ [Setujui] [Minta revisi] [Tolak]            │
└────────────────────────────┴─────────────────────────────────────────────┘
```
Setelah aksi, otomatis lompat ke item berikutnya dan toast "Disetujui". Mobile: daftar penuh layar → ketuk membuka pratinjau sebagai halaman.

### 6.6 Wizard event (panitia)
Stepper horizontal 4 langkah: **Info → Waktu & tempat → Peserta & kuota → Pembayaran**; kolom kanan (desktop) menampilkan **pratinjau kartu event live**. Tombol: "Simpan draf" (sekunder) dan "Lanjut" / "Pratinjau" (utama). Ringkasan eligibility otomatis berbentuk kalimat ("Khusus: Teknik Informatika, angkatan 2023–2024").

### 6.7 Dashboard Superadmin
Baris kartu statistik (4: pengguna, organisasi, event aktif, pengajuan menunggu — dengan angka besar display font), di bawahnya dua kolom: **Pengajuan menunggu** (aksi cepat) dan **Aktivitas terbaru** (log). Tanpa grafik dekoratif; tambahkan grafik hanya bila menjawab pertanyaan nyata (mis. pendaftaran 30 hari).

---

## 7. Komponen (Blade)

| Komponen | Props/slot utama | Aturan |
|---|---|---|
| `x-button` | `variant` primary/secondary/ghost/danger, `size`, `loading`, `href` | Primary = Cobalt + bayangan stiker Ink; tinggi min 44px; state loading mengganti label ("Mengirim…") dan menonaktifkan klik ganda |
| `x-input`, `x-select`, `x-textarea`, `x-label` | `label`, `error`, `hint`, `required` | Label selalu terlihat (bukan placeholder-only); galat di bawah field + `aria-describedby`; input ≥ 16px |
| `x-dropzone` | `accept`, `max` | Pratinjau gambar, ukuran file, hapus; teks galat spesifik ("Ukuran maksimal 4 MB") |
| `x-event-card` | `event` | Poster 4:5, badge baris atas, judul 2 baris (clamp), organisasi, tanggal; seluruh kartu tautan; fokus terlihat; tanpa hover berlebihan (cukup naik 2px + border Cobalt) |
| `x-badge` | `tone`, `icon` | Sesuai §2 |
| `x-status-pill`, `x-stamp` | `status` | Satu sumber pemetaan (enum `color()`/`label()`) |
| `x-ticket` | `registration` | §4 |
| `x-stepper` | `steps`, `current` | Sekuens nyata → boleh bernomor/titik |
| `x-chip` | `href` atau toggle | Filter cepat; `aria-pressed` bila toggle |
| `x-tabs` | | Keyboard (panah) + `role="tablist"` |
| `x-modal` / `x-sheet` | | Alpine; fokus terperangkap; Esc menutup; mobile = bottom sheet |
| `x-toast` | `type` | Teks aksi sama dengan label tombol ("Dipublikasikan"); otomatis hilang 5 dtk, bisa ditutup |
| `x-empty-state` | `title`, `body`, `action` | Mengajak bertindak; ilustrasi = bentuk geometris tiket sederhana, bukan clipart |
| `x-skeleton` | | Untuk daftar/kartu saat memuat (Livewire/komponen async) |
| `x-table` | | Responsif → kartu di mobile; header lengket; urutan kolom sesuai tugas panitia |
| `x-stat` | `label`, `value`, `hint` | Angka display font |
| `x-pagination` | | Ringkas di mobile |
| `x-icon` | `name` | Satu set |

**State wajib** pada setiap komponen interaktif: default, hover, `:focus-visible` (ring 3px Cobalt + offset 2px putih), active, disabled, loading, error.

---

## 8. Gerak (motion)

- **Satu momen orkestrasi:** saat beranda dimuat, tiga poster hero masuk bertahap (translate + rotate kecil, 450 ms, stagger 90 ms). Hanya sekali per kunjungan.
- **Gerak yang menjawab aksi:** tombol stiker menekan (translate 2px), modal/sheet muncul (180–220 ms), toast masuk dari bawah, stempel status "jatuh" ke tiket saat berubah menjadi Terkonfirmasi (sekali, 250 ms), stepper maju.
- Tidak ada fade-slide per section, tidak ada hover bergerak di semua kartu, tidak ada parallax.
- Durasi 120–250 ms, easing `cubic-bezier(.2,.8,.2,1)`.
- `@media (prefers-reduced-motion: reduce)` → semua animasi menjadi perubahan instan.

---

## 9. Email, OG, dan aset

- **Email:** tema Markdown mail Laravel dengan header logo, tombol Cobalt (`#2447F5`), font sistem, teks Indonesia pendek. Sertakan ringkasan event + tombol "Lihat tiket". Jangan sertakan link grup WA di email selain konfirmasi `confirmed`.
- **Open Graph:** `og:image` = poster varian 1200 px; bila tidak ada poster, gunakan gambar cadangan bermotif tiket + nama event. `og:title` = judul event; `og:description` = ringkasan (≤ 160 karakter) + "Daftar di TemuKampus".
- **Favicon/app icon:** versi tiket+pin 32/180/512 px; ikon aplikasi: tanda putih di atas Cobalt.
- **Unggahan poster:** sarankan 1080×1350 px (4:5), JPG/PNG/WebP ≤ 3 MB; tampilkan panduan di wizard + pratinjau pemotongan.
- **Ilustrasi:** tidak memakai clipart stok. Visual = poster peserta + motif tiket geometris.

---

## 10. Penulisan (copy)

**Suara:** ramah, jelas, sopan; memakai "kamu"; kalimat aktif; sentence case. Tombol menyebut apa yang terjadi. Kata yang sama dipakai di seluruh alur (tombol "Publikasikan" → toast "Dipublikasikan").

| Konteks | Pakai | Hindari |
|---|---|---|
| CTA daftar | **Daftar** / **Daftar & bayar** | Submit, Klik di sini |
| Kirim form | **Kirim pendaftaran**, **Kirim bukti** | Proses, OK |
| Verifikasi | **Setujui**, **Minta revisi**, **Tolak** | Approve, Reject |
| Simpan | **Simpan draf**, **Simpan perubahan** | Save |
| Batal | **Batalkan pendaftaran** | Hapus |
| Gagal login | "Email atau password tidak cocok. Coba lagi atau atur ulang password." | "Terjadi kesalahan" |
| Kuota penuh | "Kuota sudah penuh. Lihat event lain yang cocok untukmu." | "Maaf, tidak tersedia" |
| Tidak eligible | "Event ini khusus mahasiswa Teknik Informatika." | "Akses ditolak" |
| Upload gagal | "Berkas harus berupa gambar JPG, PNG, atau WebP dan maksimal 4 MB." | "File tidak valid" |
| Kosong | "Belum ada tiket. Cari event yang seru dulu." + tombol "Cari event" | "No data" |
| Revisi | "Panitia minta bukti baru: <alasan>. Kirim ulang supaya pendaftaranmu bisa diverifikasi." | "Pending" |

Galat tidak meminta maaf berlebihan dan selalu menjelaskan cara memperbaiki. Format: tanggal "Sab, 14 Nov 2026", jam "09.00 WIB", uang "Rp 25.000".

---

## 11. Aksesibilitas (WCAG 2.2 AA)

- Fokus selalu terlihat; urutan tab logis; **skip link** "Lewati ke konten".
- Semua gambar bermakna punya `alt` (poster: "Poster <judul>"); dekoratif `alt=""`.
- Form: label terhubung, galat via `aria-describedby`, `autocomplete` benar (`name`, `email`, `tel`), `inputmode="numeric"` untuk NIM.
- Status tidak hanya warna: teks + ikon.
- Modal: fokus terperangkap, kembali ke pemicu, `aria-modal`.
- Target sentuh ≥ 44 px; spasi antar target cukup.
- Zoom 200% tanpa kehilangan fungsi; tidak ada teks di dalam gambar untuk informasi kunci (harga/tanggal harus teks HTML).
- Hormati `prefers-reduced-motion` dan (opsional) `prefers-color-scheme` — mode gelap bukan target MVP; token disiapkan agar bisa ditambah kemudian.

---

## 12. Daftar periksa anti-"AI slop" (wajib lolos sebelum merge UI)

- [ ] Tidak ada gradien ungu/neon sebagai dekorasi; tidak ada gradien sama sekali kecuali bila bermakna.
- [ ] Tidak ada kartu seragam dengan bayangan abu halus di mana-mana.
- [ ] Tidak ada label huruf kapital berjarak ("EYEBROW") di atas judul.
- [ ] Tidak ada penomoran 01/02/03 kecuali isi benar-benar berurutan.
- [ ] Tidak ada panah "→" ditambahkan otomatis di tombol/tautan.
- [ ] Tidak ada pemisah titik-tengah antar meta ("A · B · C") — gunakan elemen terpisah atau baris baru.
- [ ] Tidak ada statistik/testimoni palsu atau placeholder "Lorem ipsum" di build final.
- [ ] Tidak ada emoji sebagai ikon UI; satu set ikon saja.
- [ ] Tidak ada animasi masuk di setiap section; gerak hanya sesuai §8.
- [ ] Judul tanpa satu kata berbeda warna/italic.
- [ ] Hex tidak muncul di view (hanya token).
- [ ] Halaman terlihat benar di 360 px dan 1440 px; teks tidak terpotong.
- [ ] Satu elemen yang diingat per layar (motif tiket/stempel/poster), sisanya tenang.
- [ ] Uji "mirror": hapus satu hiasan dari tiap halaman sebelum menyerahkan.

---

## 13. Token (`resources/css/app.css`)

```css
@import "tailwindcss";
@import "@fontsource-variable/bricolage-grotesque";
@import "@fontsource-variable/plus-jakarta-sans";

@theme {
  /* Font */
  --font-display: "Bricolage Grotesque Variable", ui-sans-serif, system-ui, sans-serif;
  --font-sans: "Plus Jakarta Sans Variable", ui-sans-serif, system-ui, "Segoe UI", sans-serif;

  /* Cobalt (brand) */
  --color-cobalt-50:  #EDF1FE;
  --color-cobalt-100: #DCE4FD;
  --color-cobalt-200: #BCCBFB;
  --color-cobalt-300: #92A9F8;
  --color-cobalt-400: #5C7DF6;
  --color-cobalt-500: #2447F5;
  --color-cobalt-600: #1A36D1;
  --color-cobalt-700: #1428A3;
  --color-cobalt-800: #0F1E7A;
  --color-cobalt-900: #0B1655;

  /* Signal (accent) — jangan untuk teks di atas putih */
  --color-signal-50:  #FFF4EC;
  --color-signal-100: #FFE5D1;
  --color-signal-200: #FFC9A3;
  --color-signal-300: #FFA86E;
  --color-signal-400: #FF8F4D;
  --color-signal-500: #FF7A2F;
  --color-signal-600: #E65F14;
  --color-signal-700: #B8480B;

  /* Ink (netral dingin) */
  --color-paper:   #F4F6FB;
  --color-surface: #FFFFFF;
  --color-ink-100: #E9ECF4;
  --color-ink-200: #D5D9E6;
  --color-ink-300: #B3B9CC;
  --color-ink-400: #8189A3;
  --color-ink-500: #5C6482;
  --color-ink-600: #424968;
  --color-ink-700: #2C3250;
  --color-ink-800: #1C2140;
  --color-ink-900: #12162B;

  /* Semantik */
  --color-mint-100: #D8F5EC;  --color-mint-500: #14A37F;  --color-mint-700: #0B6B54;
  --color-amber-100: #FFF1CC; --color-amber-700: #8A5A00;
  --color-danger-100: #FDE3E3; --color-danger-500: #D93C3C; --color-danger-600: #C62F2F;

  /* Bentuk */
  --radius-chip: 999px;
  --radius-control: 12px;
  --radius-badge: 8px;
  --radius-card: 20px;
  --radius-ticket: 28px;
  --radius-sheet: 24px;

  /* Bayangan */
  --shadow-sticker: 4px 4px 0 0 var(--color-ink-900);
  --shadow-sticker-press: 2px 2px 0 0 var(--color-ink-900);
  --shadow-sticker-signal: 5px 5px 0 0 var(--color-signal-500);
  --shadow-float: 0 12px 32px -8px rgb(18 22 43 / 0.25);

  /* Gerak */
  --ease-snap: cubic-bezier(.2, .8, .2, 1);
}

@layer base {
  html { background: var(--color-paper); color: var(--color-ink-900); font-family: var(--font-sans); }
  :focus-visible { outline: 3px solid var(--color-cobalt-500); outline-offset: 2px; }
  .tabular { font-variant-numeric: tabular-nums; }
}

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
}
```
Nama utilitas Tailwind v4 mengikuti nama variabel (`bg-cobalt-500`, `text-ink-900`, `font-display`, `rounded-(--radius-card)`, `shadow-(--shadow-sticker)`). Pastikan sintaks akhir dicek di dokumentasi Tailwind v4 saat implementasi.

---

## 14. Prompt desain untuk agent (salin-tempel)

> Kamu mendesain UI TemuKampus. Baca `docs/04-DESIGN.md` utuh. Untuk halaman <NAMA>, buat dulu rencana singkat: elemen yang diingat di halaman ini (satu saja), wireframe ASCII mobile + desktop, dan komponen yang dipakai. Cek rencana terhadap daftar §12 dan §1.1; revisi bila ada yang terdengar seperti tampilan generik. Baru tulis Blade + token. Uji 360 px dan 1440 px, state loading/kosong/galat, fokus keyboard. Laporkan screenshot dan hal yang kamu ubah dari rencana awal.
