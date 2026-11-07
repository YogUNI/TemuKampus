# TemuKampus — Spesifikasi Fitur Rinci (Bagian A)

Bagian A: **akun, penyelenggara, organisasi, manajemen event** (F-01 s.d. F-14). Bagian B (`05-FEATURE-SPECS-B.md`): katalog, pendaftaran, verifikasi, superadmin, notifikasi (F-15 s.d. F-37).

Dokumen ini adalah **checklist hal-hal kecil** per fitur: field & validasi, aturan database, alur & kasus tepi, detail UX, dan test. Agent wajib membacanya untuk sub-step yang relevan, bersama `01-PRD.md` dan `02-ARCHITECTURE.md`. Pesan galat lengkap ada di `07-MESSAGES-AND-EMAILS.md`; kasus tepi global di `06-DB-RULES-AND-EDGE-CASES.md`.

## Errata terhadap PRD v1.0 (hasil pendalaman fitur)
| # | Perubahan | Alasan |
|---|---|---|
| 1 | Role `admin` **boleh** mengajukan organisasi tambahan (policy `OrganizerApplicationPolicy::create` untuk `user` dan `admin`). Matriks PRD diperbarui. | Banyak mahasiswa aktif di lebih dari satu organisasi; selaras dengan org switcher (FR-ORG-009) |
| 2 | Kolom `events.description`, `start_at`, `end_at` **nullable** (draft boleh belum lengkap); kelengkapan dicek saat publish. | "Simpan draf" harus bisa dari langkah mana pun |
| 3 | **BR-29** Akun belum terverifikasi email > 7 hari dihapus otomatis (command `users:prune-unverified`) bila belum punya event/pendaftaran. | Mencegah NIM "diduduki" akun palsu |
| 4 | **BR-30** NIM yang sudah dipakai: pesan netral + jalur klaim lewat Superadmin (rilis NIM). | Korban pencatutan NIM tetap bisa mendaftar |
| 5 | **BR-31** Poster **wajib** saat publish. | Katalog poster-first |
| 6 | Slug event bisa diubah **selama draft**; terkunci setelah publish pertama. | Judul awal sering berubah |

---

## F-01 Registrasi akun
**Acuan:** FR-AUTH-001/002/009, BR-01..03, BR-29, BR-30 · **Route:** `GET/POST /register` · **Akses:** guest · **Throttle:** 5 percobaan/jam/IP.

| Field | Komponen | Aturan | Pesan galat (ringkas) |
|---|---|---|---|
| `account_type` | radio (default "Mahasiswa UMB") | wajib, `umb`/`external` | "Pilih jenis akun." |
| `name` | text, autofocus | wajib, 2–120 karakter, di-`trim`, hanya huruf/spasi/`.` `'` `-` | "Nama 2–120 karakter, tanpa angka." |
| `email` | email | wajib, format valid, ≤ 191, **di-lowercase**, unik | "Email sudah terdaftar. Masuk atau atur ulang password." |
| `nim` | text, `inputmode=numeric`, `maxlength=11`, `autocomplete=off` | wajib bila `umb`; regex `^\d{11}$`; angkatan ≤ tahun berjalan; unik | "NIM harus 11 digit angka." / "NIM ini sudah dipakai akun lain. Bukan kamu yang mendaftar? Hubungi admin lewat halaman Bantuan." |
| `institution_name` | text | wajib bila `external`, 2–150 | "Tulis asal institusimu." |
| `phone` | tel | **opsional** saat daftar (wajib sebelum daftar event), format 08xx/+62xx, 9–14 digit | "Nomor WhatsApp tidak valid." |
| `password` | password + tombol tampil/sembunyi | min 8, harus ada huruf & angka, tidak boleh sama dengan email | "Password minimal 8 karakter dengan huruf dan angka." |
| `password_confirmation` | password | harus sama | "Konfirmasi password tidak sama." |
| `terms` | checkbox | wajib dicentang (link Syarat & Privasi) | "Setujui syarat dan kebijakan privasi untuk lanjut." |

**Database:** `users` row baru: `role=user`, `status=active`, `account_type`, `nim`, `study_program_id` (lookup `code`), `cohort_year`, `phone` (dinormalisasi E.164, mis. `081234567890` → `+6281234567890`), `institution_name`, `email_verified_at=null`. `faculty` tidak disimpan (turunan). `role/status/suspended_*` **tidak** pernah diisi dari request.

**Alur:** isi form → pratinjau prodi/angkatan dari NIM (UI) → submit → validasi server → buat user (transaksi) → login otomatis → kirim email verifikasi (queued) → redirect ke `/email/verify` (atau `intended`).

**Detail minor:**
- Pratinjau NIM real-time: "Teknik Informatika · Angkatan 2024"; prefiks tak dikenal → "Program studi belum dikenali, tidak apa-apa. Admin akan meninjau." (jangan blokir).
- Spasi/strip pada NIM dibuang otomatis sebelum validasi (`41524 010001` → `41524010001`).
- Email di-trim dan di-lowercase **sebelum** cek unik.
- Tombol submit nonaktif + teks "Membuat akun…" setelah klik; cegah klik ganda.
- Salah satu field galat → fokus ke field pertama yang galat; pesan dibacakan (`aria-live`).
- Setelah registrasi, `intended` (mis. halaman event) dipertahankan sampai email terverifikasi.
- Tidak ada pemilihan role; superadmin tidak pernah bisa dibuat dari form ini.
- `terms_accepted_at` disimpan (kolom `users.terms_accepted_at`, timestamp).

**Test:** kelima kasus acceptance FR-AUTH-001/002; NIM duplikat; email beda kapitalisasi; phone dinormalisasi; password lemah; throttle; `role` di payload diabaikan.

## F-02 Login & logout
**Route:** `GET/POST /login`, `POST /logout` · **Throttle:** 5/menit per (email+IP).

| Field | Aturan |
|---|---|
| `email` | wajib, di-lowercase |
| `password` | wajib |
| `remember` | checkbox opsional |

**Alur & detail:**
- Gagal → pesan generik "Email atau password tidak cocok." (tanpa membocorkan keberadaan akun).
- Akun `suspended` → "Akunmu ditangguhkan. Alasan: <suspended_reason>. Hubungi admin untuk bantuan." (setelah kredensial benar).
- Berhasil → regenerate sesi; redirect `intended` → bila tidak ada: admin/superadmin ke `/` (menu "Panel" tersedia di header), user ke `/`.
- Logout via POST + CSRF; setelah logout kembali ke `/`; sesi dihapus.
- Link "Lupa password?"; tombol tampil/sembunyi password; `autocomplete=username/current-password`.
- Sesi untuk akun yang di-suspend saat sedang login: middleware `active` memaksa logout di request berikutnya + pesan.

**Test:** kredensial salah, suspended, throttle, remember me, redirect intended, logout.

## F-03 Verifikasi email
**Route:** `/email/verify`, `/email/verify/{id}/{hash}`, `POST /email/verification-notification`.
- Email berisi tombol "Verifikasi email" (tautan bertanda tangan, berlaku 60 menit).
- Halaman `/email/verify`: menjelaskan, tombol "Kirim ulang" (throttle 6/menit), tautan "Ganti akun" (logout).
- Pengguna belum verifikasi: boleh jelajah publik, **tidak** boleh daftar event & ajukan penyelenggara; banner tipis di atas halaman.
- Selesai → halaman sukses + tombol "Lanjut ke <intended / beranda>".
- Tautan kedaluwarsa/invalid → halaman jelas + tombol kirim ulang.
**Test:** link valid/kedaluwarsa/salah user, resend throttle, middleware `verified` pada route daftar & ajukan.

## F-04 Lupa & reset password
**Route:** `/forgot-password`, `/reset-password/{token}`.
- Form email → pesan sukses **selalu sama** "Jika email terdaftar, tautan atur ulang sudah dikirim."
- Token berlaku 60 menit, sekali pakai; throttle bawaan 1 permintaan/menit.
- Form reset: password + konfirmasi (aturan sama dengan F-01). Setelah berhasil: semua sesi lain dikeluarkan, redirect ke `/login` dengan flash "Password diganti. Silakan masuk."
- Email reset memakai tema email TemuKampus (lihat `07`).
**Test:** email tidak ada (pesan sama), token kedaluwarsa, token dipakai ulang.

## F-05 Profil & password
**Route:** `GET/PUT /profil`, `PUT /profil/password`.
| Field | Aturan |
|---|---|
| `name` | sama F-01 |
| `phone` | wajib untuk "profil lengkap", normalisasi E.164 |
| `institution_name` | hanya `external` |
| `nim`, `study_program`, `cohort_year`, `account_type`, `email` | **read-only** (tampil sebagai teks); keterangan: "Untuk mengubah NIM atau email, hubungi admin." |
| Ganti password: `current_password`, `password`, `password_confirmation` | current harus benar; password baru ≠ lama |

**Detail minor:**
- Kartu "Kelengkapan profil": daftar centang (nama, email terverifikasi, nomor WA, NIM) + tombol langsung ke bagian yang kurang.
- Menyimpan profil → toast "Profil disimpan".
- Tidak ada upload avatar di MVP (inisial nama sebagai avatar warna dari `ink`).
- Hapus akun: tidak ada tombol di MVP; teks "Ingin akunmu dihapus? Hubungi admin" (BR privasi, NFR-02).
- Ganti email **tidak** didukung di MVP (risiko pengambilalihan akun); lewat Superadmin.
**Test:** ubah phone dinormalisasi, field read-only tidak bisa dimanipulasi lewat request, ganti password salah/benar.

## F-06 Akun ditangguhkan (cross-cutting)
- `EnsureActive` middleware di seluruh grup `auth`.
- Efek: logout paksa, pesan alasan, tidak bisa login (F-02). Event organisasi tidak otomatis disembunyikan (BR-16); data pendaftaran tetap.
- Superadmin melihat tanda "Ditangguhkan" + alasan di daftar pengguna.

## F-01a Pintu masuk penyelenggara (V2.6)
**Route:** `GET/POST /register` dengan `peran=penyelenggara`. **Akses:** publik (tamu).
Form pendek: nama pengurus, email, password, **nama organisasi**, jenis organisasi (kecuali `kampus`), fakultas (wajib untuk `hima` & `bem_fakultas`); **NIM dan WhatsApp opsional**. NIM kosong → `account_type = organisasi` dan `institution_name` = nama organisasi; NIM terisi → `account_type = umb` + prodi/angkatan dari NIM.
Satu transaksi membuat `users` + `organizer_applications` (`pending`, `proposed_org_name`/`proposed_org_type`, alasan default + naungan fakultas). Nama organisasi unik (case-insensitive) terhadap `organizations.name` dan pengajuan `pending` lain.
Setelah verifikasi email → `/ajukan-penyelenggara` (kartu status). Persetujuan Superadmin tetap (BR-17); akun tetap milik orang, bukan akun bersama organisasi.
**Landing login:** `intended` → `superadmin /admin` → `admin /panitia` → pengajuan pending `/ajukan-penyelenggara` → beranda.

## F-07 Pengajuan penyelenggara
**Acuan:** FR-ORG-002..005, BR-17 · **Route:** `GET/POST /ajukan-penyelenggara` · **Akses:** `user` atau `admin`, email terverifikasi.

| Field | Aturan |
|---|---|
| `mode` | radio: "Bergabung ke organisasi yang sudah ada" / "Daftarkan organisasi baru" |
| `organization_id` | wajib bila mode=ada; select dengan pencarian, hanya organisasi `active`; user belum menjadi anggota |
| `proposed_org_name` | wajib bila baru; 3–150; unik (case-insensitive) terhadap `organizations.name` → "Organisasi ini sudah terdaftar. Pilih dari daftar." |
| `proposed_org_type` | wajib bila baru; enum OrganizationType (kecuali `kampus`, hanya Superadmin) |
| `faculty_id` / `study_program_id` | wajib bila tipe `bem_fakultas` / `hima`; opsional lainnya |
| `reason` | wajib, 20–1000 karakter, "Jelaskan perananmu di organisasi ini" |

**Database:** `organizer_applications` (`status=pending`). Aturan satu pending per user ditegakkan dengan `lockForUpdate` pada baris `users` dalam transaksi.
**Alur/UI:**
- Jika ada pengajuan `pending`: form diganti kartu status ("Menunggu ditinjau sejak <tanggal>") + tombol "Batalkan pengajuan" (menghapus/menandai `withdrawn`, opsional v1.5; MVP: tidak ada).
- Setelah ditolak: kartu menampilkan catatan Superadmin + tombol "Ajukan lagi".
- Setelah disetujui: tombol "Buka panel panitia".
- Teks bantu: "Pengajuan ditinjau admin TemuKampus. Biasanya 1–2 hari."
**Test:** satu pending, nama organisasi bentrok, user eksternal boleh? (**Ya**, selama email terverifikasi; Superadmin menilai alasan), admin mengajukan organisasi kedua, throttle 3/hari.

## F-08 Tinjau pengajuan (Superadmin)
**Route:** `/admin/pengajuan` (+ `POST .../{application}/setujui|tolak`).
- Tab: Menunggu (default) / Disetujui / Ditolak. Urut terlama dulu pada tab Menunggu.
- Detail: nama, NIM+prodi (untuk UMB), email, WA, organisasi target / usulan, alasan, riwayat pengajuan sebelumnya.
- **Setujui:** modal konfirmasi; dapat mengedit nama/tipe organisasi baru sebelum menyetujui; transaksi BR-17; slug org unik (`-2`, `-3` bila bentrok); email ke pengaju.
- **Tolak:** catatan wajib 10–500 karakter dengan template cepat ("Data organisasi belum jelas", "Sudah ada organisasi serupa", "Perlu surat tugas pengurus").
- Aksi pada pengajuan yang sudah diproses → "Pengajuan ini sudah ditinjau oleh <nama>." (idempotent, tanpa efek ganda).
- Jika organisasi baru dengan nama yang sama sudah dibuat sementara itu → galat + saran "Gabungkan ke organisasi yang ada".
- Badge angka pengajuan menunggu di menu sidebar.
- Setiap keputusan → `moderation_logs` (`application.approve|reject`).
**Test:** atomik (gagal di tengah = tidak ada org/member/role), role tidak turun untuk superadmin, double-click aman.

## F-09 Organisasi: halaman publik, ubah profil, org switcher
**Route:** `GET /o/{slug}`, `GET/PUT /panitia/organisasi/{id}/ubah`, `POST /panitia/organisasi-aktif`.

**Halaman publik:** logo (fallback inisial), nama, tipe (label Indonesia), fakultas/prodi bila ada, deskripsi, Instagram (tautan `https://instagram.com/<handle>` rel `noopener`), daftar event mendatang + arsip (tab). Organisasi `suspended` → 404.
**Form ubah (owner saja):**
| Field | Aturan |
|---|---|
| `name` | wajib 3–150, unik (abaikan diri sendiri) |
| `description` | ≤ 1000, teks biasa |
| `instagram` | handle tanpa `@`, regex `^[A-Za-z0-9._]{1,30}$` |
| `contact_email` | opsional, email valid (tampil publik: tampilkan hanya bila diisi) |
| `logo` | gambar JPG/PNG/WebP ≤ 1 MB, min 256×256, rasio dipotong persegi; hasil WebP 256 px |
| `type`, `slug`, `faculty/prodi` | **read-only** untuk owner (diubah Superadmin) |

**Org switcher:** muncul bila anggota > 1 organisasi; org aktif disimpan di sesi (`active_organization_id`) dan **divalidasi keanggotaannya di setiap request**; default = organisasi pertama (atau terakhir dipakai). Semua daftar/aksi panitia difilter org aktif.
**Staf vs owner:** staf boleh kelola event & verifikasi; hanya owner boleh ubah profil organisasi.
**Test:** staf tidak bisa edit profil; org lain tidak bisa dipilih lewat manipulasi session; slug tidak berubah saat nama berubah.

## F-10 Wizard event (buat & ubah)
**Acuan:** FR-EVT-001..008 · **Route:** `GET/POST /panitia/acara/buat`, `GET/PUT /panitia/acara/{event}/ubah` · **Akses:** anggota org aktif.

**Struktur:** 4 langkah dalam satu halaman (Alpine), tombol "Simpan draf" menyimpan semua isian yang valid kapan pun (hanya `title` + `category_id` yang wajib untuk draf pertama). Tombol "Lanjut" per langkah hanya memvalidasi langkah itu di klien (kemudahan); **validasi server selalu penuh** per status (draf longgar, publish ketat).

### Langkah 1 — Info
| Field | Aturan (draf / publish) |
|---|---|
| `title` | wajib 5–160 |
| `slug` | otomatis dari judul, **bisa diedit selama draf**; `^[a-z0-9]+(?:-[a-z0-9]+)*$`, 3–80, unik; terkunci setelah publish pertama |
| `category_id` | wajib, ada di `categories` |
| `summary` | opsional ≤ 280; bila kosong saat publish diisi otomatis dari 160 karakter pertama deskripsi (teks polos) |
| `description` | publish: wajib 30–10.000 karakter; Markdown (tombol toolbar: tebal, miring, daftar, tautan) + tab Pratinjau |
| `poster` | publish: wajib (BR-31); lihat F-11 |

### Langkah 2 — Waktu & tempat
| Field | Aturan |
|---|---|
| `format` | wajib: `offline`/`online`/`hybrid` |
| `location_name` | publish & format ≠ online: wajib ≤ 160 |
| `location_address` | opsional ≤ 255 |
| `online_url` | publish & format ≠ offline: wajib, `https://` ≤ 500; disimpan terenkripsi; dikirim hanya ke peserta confirmed |
| `start_at` | publish: wajib & **di masa depan**; draf: bebas; input tanggal+jam zona WIB, disimpan UTC |
| `end_at` | publish: wajib & > `start_at` & ≤ `start_at` + 14 hari |
| `registration_open_at` | opsional; ≤ `registration_close_at` |
| `registration_close_at` | opsional; ≤ `end_at` (default saat kosong = `start_at`) |

### Langkah 3 — Peserta & kuota (lihat F-12 untuk eligibility)
| Field | Aturan |
|---|---|
| `quota` | opsional integer 1–100.000; kosong = tanpa batas; edit: ≥ pendaftaran aktif (BR-14) |
| `skp_points` | opsional integer 1–100; kosong = tidak ada SKP |
| `certificate_provided` | checkbox |
| `wa_group_link` | opsional; host harus `chat.whatsapp.com` (atau `whatsapp.com/channel/...`); terenkripsi |

### Langkah 4 — Pembayaran (lihat F-13)

**UI minor:**
- Stepper di atas + kolom pratinjau kartu event live (desktop); di mobile pratinjau sebagai tombol "Lihat pratinjau".
- Peringatan saat meninggalkan halaman dengan perubahan belum disimpan (`beforeunload`).
- Penanda langkah yang punya galat (ikon + teks), bukan hanya warna.
- Waktu selalu ditampilkan "WIB" di samping input.
- Label status draf di header ("Draf — belum tampil di katalog").
- Setelah simpan sukses: toast "Draf disimpan" dan tetap di halaman.

**Test:** draf minimal, validasi publish (tiap aturan), slug unik & terkunci, `online_url`/`wa_group_link` terenkripsi di DB, organisasi bukan milik user ditolak, tanggal lampau tidak bisa dipublish.

## F-11 Poster & unggah gambar
**Aturan unggah:** tipe JPG/PNG/WebP (validasi mime asli), ≤ 3 MB, dimensi min 600×750, maks 6000×6000 (cegah gambar berukuran ekstrem), SVG ditolak.
**Pemrosesan (queued bila berat):** hapus EXIF (termasuk geolokasi), orientasi diperbaiki, **normalisasi rasio master 4:5 (center-crop)**, konversi WebP, varian lebar **240**, **600**, **800**, dan **1200** (proporsional, tanpa crop tambahan), simpan `posters/{yyyy}/{random}.webp`; `poster_path` menunjuk varian utama. Varian 600 & 240 dipakai aplikasi mobile, 800 & 1200 dipakai web.
**UI:** dropzone, pratinjau rasio 4:5 dengan bingkai pemotongan, teks panduan "Disarankan 1080×1350 px (4:5)", tombol ganti/hapus.
**Edge:** ganti poster → file lama dihapus **setelah** commit sukses; gagal memproses → pesan "Gambar tidak bisa diproses. Coba file lain." dan poster lama tetap; `alt` = "Poster <judul>".
**Test:** mime palsu, ukuran berlebih, SVG, gambar sangat besar, penghapusan file lama.

## F-12 Eligibility builder (peserta)
**Acuan:** BR-04.
- Pilihan `audience`: **Publik** / **Khusus mahasiswa UMB** / **Terbatas** (menampilkan sub-form).
- Sub-form Terbatas: multi-select **fakultas** (centang) dan **program studi** (dikelompokkan per fakultas, bisa dicari), rentang **angkatan** (dua input angka, 2000–tahun depan, min ≤ max).
- Ringkasan kalimat otomatis di bawah form (dan dipakai sebagai badge): contoh "Khusus: Fakultas Ilmu Komputer atau Teknik Informatika (angkatan 2023–2024)". Logika kalimat dibuat satu fungsi (`EligibilitySummary`) dan dipakai di kartu, detail, dan email.
- Validasi: `restricted` wajib punya minimal satu dari (fakultas, prodi, angkatan); `public`/`umb_only` mengosongkan pivot.
- Mengubah audience setelah ada pendaftar → boleh, tapi tampil peringatan "Pendaftar yang sudah masuk tidak ikut terpengaruh."
**DB:** `event_faculties`, `event_study_programs` disinkronkan (`sync`) dalam transaksi bersama update event.
**Test:** tabel data-driven EligibilityChecker (lihat ARCHITECTURE §14) + ringkasan kalimat.

## F-13 Pengaturan pembayaran
**Acuan:** BR-08, BR-09, BR-19, BR-20.
| Field | Aturan |
|---|---|
| `is_paid` | toggle; tidak bisa diubah setelah ada pendaftaran aktif |
| `price` | wajib bila berbayar; integer 1.000–10.000.000 rupiah; input dengan pemisah ribuan otomatis, nilai kirim integer |
| `use_unique_code` | toggle default **aktif** (teks: "Tambahkan 3 digit unik agar mudah dicocokkan dengan mutasi rekening") |
| `payment_bank_name` | wajib bila berbayar tanpa QRIS; ≤ 60 |
| `payment_account_number` | wajib bila berbayar tanpa QRIS; digit saja, 5–30 |
| `payment_account_name` | wajib bila ada nomor rekening; ≤ 100 |
| `payment_qris` | gambar ≤ 2 MB; (min salah satu: rekening **atau** QRIS) |
| `payment_instructions` | opsional ≤ 1000 (mis. "Cantumkan nama saat transfer") |
**UI:** pratinjau "Peserta akan melihat: Rp 25.137 (kode unik 137)" dan tombol salin; saat gratis, seluruh field pembayaran disembunyikan dan dikosongkan di server (BR-20).
**Edge:** harga berubah setelah ada pendaftaran → ditolak (kunci BR-14); nomor rekening ditampilkan **hanya** di halaman pendaftaran/tiket, tidak di HTML detail publik.
**Test:** kombinasi rekening/QRIS, gratis membersihkan field, lock setelah pendaftar.

## F-14 Publikasi, pratinjau, batalkan, hapus
- **Pratinjau** (`/panitia/acara/{event}/pratinjau`): tampil persis seperti halaman publik + banner "Pratinjau — belum dipublikasikan".
- **Publikasikan:** validasi ketat (judul, kategori, deskripsi, poster, format+lokasi/URL, jadwal valid & masa depan, kuota valid, eligibility valid, pembayaran valid). Daftar kekurangan ditampilkan sebagai checklist dengan tautan ke langkah wizard. Sukses: `status=published`, `published_at=now`, slug terkunci, toast "Dipublikasikan" + panel bagikan (salin link, kirim ke WhatsApp).
- **Batal publikasi:** hanya bila 0 pendaftaran aktif (BR-28); kembali ke draf.
- **Batalkan event:** alasan wajib 10–500; `status=cancelled`; email ke semua pendaftar aktif (queued); pendaftaran tetap tercatat; banner di halaman event; tidak ada refund otomatis (teks pengingat untuk panitia: "Urus pengembalian dana peserta secara langsung").
- **Hapus:** hanya draf tanpa pendaftaran (soft delete); konfirmasi modal mengetik judul? (tidak perlu; cukup konfirmasi).
- **Gandakan (v1.5):** salin semua pengaturan kecuali tanggal, slug baru, status draf, poster disalin.
- Aksi pada event tersembunyi (hidden) oleh Superadmin: semua tombol ubah/publish dinonaktifkan dengan banner alasan (BR-15).
**Test:** tiap kekurangan publish memblokir; batal publikasi dengan/ tanpa pendaftar; batalkan mengirim email; hapus hanya draf kosong.
