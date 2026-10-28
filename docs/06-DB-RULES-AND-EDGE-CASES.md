# TemuKampus — Aturan Database & Katalog Kasus Tepi

Melengkapi `02-ARCHITECTURE.md` §5. Isi: (A) aturan migration, (B) ketentuan per tabel (constraint, hapus, indeks, siklus data, PII), (C) invarian lintas tabel, (D) spesifikasi data seeder, (E) **katalog kasus tepi** yang harus ditangani, (F) retensi & penghapusan data, (G) rencana indeks untuk halaman utama.

---

## A. Aturan umum migration & skema

| # | Aturan |
|---|---|
| A1 | Engine **InnoDB**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. |
| A2 | Nama tabel jamak snake_case (`study_programs`); kolom snake_case; FK `<singular>_id`. |
| A3 | Semua FK memakai `foreignId()->constrained()` dengan perilaku hapus **eksplisit** (tabel B). Tidak ada FK tanpa indeks. |
| A4 | Enum disimpan sebagai `string` (varchar) + **enum PHP + cast**; **bukan** tipe `ENUM` MySQL (migrasi nilai baru lebih mudah). Nilai valid dijaga FormRequest/enum, dan (opsional) `CHECK` constraint untuk status penting. |
| A5 | Uang = `unsignedInteger` rupiah. **Dilarang** `float/double`. |
| A6 | Waktu = `datetime`/`timestamp` **UTC**; tampilan Asia/Jakarta (BR-24). |
| A7 | `softDeletes` hanya pada `events` (dan `organizations` bila perlu). Tabel transaksi (`registrations`, log) **tidak** soft delete. |
| A8 | Log (`registration_status_logs`, `moderation_logs`) **append-only**: tidak ada update/delete dari aplikasi. |
| A9 | Satu migration = satu tujuan. Nama deskriptif: `create_events_table`, `add_terms_accepted_at_to_users_table`. |
| A10 | Setelah tag `erd-v1`: **dilarang** mengedit migration yang sudah di `main`; tambah migration baru. `down()` wajib benar untuk migration baru. |
| A11 | Kolom `*_path` hanya menyimpan path relatif disk, **bukan** URL penuh. |
| A12 | Kolom terenkripsi (`wa_group_link`, `online_url`) bertipe `text` (hasil enkripsi lebih panjang). |
| A13 | Index diberi nama eksplisit bila panjang (batas 64 karakter MySQL). |
| A14 | Panjang `varchar` diberi batas wajar; email/slug yang di-index maksimal 191 (aman untuk `utf8mb4`). |
| A15 | Semua tabel punya `created_at/updated_at` kecuali pivot dan log (hanya `created_at`). |
| A16 | Seeder idempotent (`updateOrCreate`) untuk data referensi; dapat dijalankan ulang tanpa duplikat. |
| A17 | Factory harus menghasilkan data yang **lolos aturan bisnis** (NIM valid, tanggal logis). |
| A18 | `migrate:fresh --seed` harus selalu berhasil di `main`. |

---

## B. Ketentuan per tabel

Singkatan hapus: **R** = restrict (tolak hapus induk), **C** = cascade, **N** = set null.

| Tabel | FK & hapus | Unique | Indeks tambahan | Siapa yang menulis | PII? | Catatan siklus |
|---|---|---|---|---|---|---|
| `users` | `study_program_id` N | `email`, `nim` | `role`, `status`, `study_program_id` | Fortify actions, ProfileController, SuperAdmin tools | **Ya** (nama, email, NIM, WA) | Dihapus hanya lewat prosedur penghapusan akun (§F) |
| `faculties` | – | `code` | – | Superadmin (master data) | Tidak | Tidak dihapus bila punya prodi |
| `study_programs` | `faculty_id` R | `code` | `faculty_id`, `is_active` | Superadmin | Tidak | Nonaktifkan, jangan hapus bila dipakai |
| `organizations` | `faculty_id` N, `study_program_id` N | `slug` | `status`, `type` | Approve action, owner/superadmin | Tidak (kontak publik) | Suspend, jangan hapus bila punya event |
| `organization_members` | `organization_id` C, `user_id` C | `(organization_id, user_id)` | `user_id` | Approve action | Tidak | Hapus anggota → cek BR-18 |
| `organizer_applications` | `user_id` C, `organization_id` N, `reviewed_by` N | – | `(user_id, status)`, `status` | User, Superadmin | Sebagian | Final setelah diproses; dipertahankan sebagai riwayat |
| `categories` | – | `slug` | `sort_order` | Superadmin | Tidak | Tolak hapus bila dipakai |
| `events` | `organization_id` R, `created_by` R, `category_id` N, `hidden_by` N | `slug` | `(status,start_at)`, `organization_id`, `category_id`, `hidden_at`, `skp_points`, `is_paid` | Panitia, Superadmin (hidden) | Tidak | Soft delete hanya draf kosong |
| `event_faculties`, `event_study_programs` | `event_id` C, `faculty_id`/`study_program_id` R | PK komposit | – | Panitia (`sync`) | Tidak | Mengikuti event |
| `event_form_fields` | `event_id` C | `(event_id, key)` | `(event_id, sort_order)` | Panitia | Tidak | v1.5 |
| `registrations` | `event_id` R, `user_id` R, `verified_by` N, `checked_in_by` N | `(event_id, user_id)`, `ticket_code` | `(event_id, status)`, `(event_id, payment_proof_hash)`, `user_id`, `(event_id, unique_code)` | RegisterToEvent, verifikasi, batal | **Ya** (bukti bayar) | Tidak dihapus; bukti dihapus lewat retensi |
| `registration_status_logs` | `registration_id` C, `actor_id` N | – | `registration_id` | Setiap transisi | Tidak | Append-only |
| `moderation_logs` | `actor_id` N | – | `(target_type, target_id)`, `action`, `created_at` | Aksi superadmin/approval | Sebagian (alasan) | Append-only |
| `jobs`, `failed_jobs`, `sessions`, `cache`, `password_reset_tokens` | – | – | – | Framework | Sebagian | Bersihkan terjadwal (`queue:prune-failed`, sesi kedaluwarsa) |

**Aturan tambahan penting**
- `registrations.unique_code` **tidak** unik secara global; keunikan hanya di antara pendaftaran **aktif** pada event yang sama → ditegakkan di aplikasi dalam transaksi + indeks `(event_id, unique_code)` untuk performa (bukan unique constraint).
- `events.quota` null = tanpa batas; **bukan** 0.
- `events.price = 0` ⇔ `is_paid = false`. Validasi menjaga konsistensi.
- `users.nim` null hanya untuk `account_type=external` **atau** akun UMB yang NIM-nya dirilis (§E, E-31).
- `users.study_program_id` null untuk akun UMB = "perlu ditinjau".
- `ticket_code`: 8 karakter format `TK-XXXXXX`, alfabet tanpa `0 O 1 I L`, dibuat dengan generator acak aman (`random_int`), **retry** bila bentrok unique.

---

## C. Invarian lintas tabel (harus selalu benar)

| ID | Invarian | Ditegakkan oleh | Diuji oleh |
|---|---|---|---|
| I1 | Satu user ≤ 1 baris pendaftaran per event | `unique(event_id,user_id)` | test duplikat |
| I2 | Jumlah pendaftaran aktif event ≤ `quota` (bila ada) | transaksi + `lockForUpdate` | test konkurensi |
| I3 | `role=admin` ⇔ anggota ≥ 1 organisasi (untuk user non-superadmin) | Approve/RemoveMember action | test organizer flow |
| I4 | Event `published` selalu punya poster, jadwal, dan field wajib | `PublishEvent` validasi | test publish |
| I5 | `price>0` ⇒ minimal salah satu rekening lengkap atau QRIS (event berbayar terbit) | `PublishEvent` | test pembayaran |
| I6 | `registrations.status=confirmed` pada event berbayar ⇒ `verified_by` dan `verified_at` terisi | `ApproveRegistration` | test verifikasi |
| I7 | `payment_proof_path` null ⇔ event gratis **atau** bukti sudah dipurge | RegisterToEvent / purge | test purge |
| I8 | Tiap perubahan `registrations.status` punya satu baris log | helper `logTransition` di semua action | test transisi |
| I9 | `hidden_at` terisi ⇒ `hidden_by` dan `hidden_reason` terisi | `HideEvent` | test moderasi |
| I10 | `users.cohort_year` konsisten dengan digit 4–5 NIM | `Nim` parser + CorrectNim | test NIM |
| I11 | Tidak ada dua `unique_code` sama pada pendaftaran aktif event yang sama | `UniqueCodeGenerator` dalam transaksi | test kode unik |
| I12 | `start_at < end_at` pada event terbit; `registration_close_at ≤ end_at` | FormRequest + Publish | test validasi |
| I13 | Superadmin tidak pernah dibuat/dihapus dari UI | seeder/artisan saja | test otorisasi |

---

## D. Spesifikasi data seeder

**Referensi (produksi & dev):** dibaca dari **CSV** di `database/seeders/data/` (template di `docs/data-templates/`): fakultas, program studi (minimal `415` Teknik Informatika, `418` Sistem Informasi — FASILKOM), **organisasi resmi (BEM Universitas, DPM, BEM fakultas, HIMA, UKM, UKK)** tanpa anggota, 9 kategori; 1 superadmin dari `.env`. Seeder idempoten (`updateOrCreate`).

**Demo (hanya `local`/`staging`)** — cukup variatif agar semua state UI terlihat:

| Data | Jumlah | Variasi wajib |
|---|---|---|
| Organisasi | 8 | BEM FASILKOM (`bem_fakultas`), HIMA TI (`hima`, prodi 415), HIMA SI (prodi 418), UKK OASE (`ukk`), UKM Fotografi, UKM Musik, BEM Universitas, satu organisasi `suspended` |
| User panitia | 8 | 1–2 per organisasi; satu admin di 2 organisasi (uji switcher); satu `owner` + `staff` |
| User peserta | 80 | 70 UMB dengan NIM valid (campuran prodi/angkatan 2021–2025, 3 dengan kode prodi tak dikenal), 8 eksternal, 2 `suspended`, 5 belum verifikasi email |
| Event | 18 | gratis & berbayar; ber-SKP & tidak; audience public/umb_only/restricted (fakultas, prodi, angkatan); penuh (kuota habis); kuota null; sudah lewat; berlangsung; draf; `cancelled`; `hidden`; online & hybrid; jendela belum dibuka & sudah ditutup |
| Pendaftaran | 300 | semua status, termasuk `needs_revision`, `rejected`, `cancelled`; beberapa dengan hash bukti sama; beberapa `checked_in_at` |
| Bukti bayar | berkas contoh | 6 gambar sintetis (bukan data asli), disalin per pendaftaran |
| Pengajuan penyelenggara | 6 | pending, approved, rejected |
| Log | otomatis | dari seeding transisi |

Faker locale `id_ID`; semua email domain `@example.test`; password demo satu nilai di README (hanya dev). **Dilarang** data mahasiswa asli.

---

## E. Katalog kasus tepi (edge cases)

Setiap baris harus punya test atau pemeriksaan manual di checklist PR terkait.

### Akun & identitas
| ID | Situasi | Perilaku yang benar |
|---|---|---|
| E-01 | NIM 11 digit tapi prefiks tak dikenal | Akun dibuat, `study_program_id=null`, tampil di daftar "perlu ditinjau"; tidak lolos event `restricted`; boleh event `umb_only`/`public` |
| E-02 | NIM dengan spasi/strip | Dibersihkan ke digit sebelum validasi |
| E-03 | NIM angkatan masa depan (mis. `…99…`) | Ditolak: "NIM tidak valid" |
| E-04 | Email sama beda kapitalisasi | Dianggap sama (lowercase) → "sudah terdaftar" |
| E-05 | Orang lain mendaftar dengan NIM-mu | Pesan netral + jalur klaim; Superadmin bisa merilis NIM; akun pencatut yang tidak verifikasi email dibersihkan otomatis (BR-29) |
| E-06 | Dua tab registrasi dikirim bersamaan dengan NIM sama | Satu berhasil, satu kena unique violation → pesan ramah (bukan 500) |
| E-07 | Akun disuspend saat sedang login/mengisi form | Request berikutnya: logout paksa + pesan; data form tidak tersimpan |
| E-08 | Login dari perangkat lain setelah ganti password | Sesi lain dikeluarkan |
| E-09 | Pengguna eksternal mencoba event `umb_only` | Pesan "khusus mahasiswa UMB"; tombol daftar tidak aktif |
| E-10 | Email belum diverifikasi lalu klik daftar event | Diarahkan ke halaman verifikasi dengan pesan; `intended` dipertahankan |

### Event & jadwal
| ID | Situasi | Perilaku |
|---|---|---|
| E-11 | Judul sama dengan event lain | Slug otomatis bersufiks; judul boleh sama |
| E-12 | Event lintas tengah malam | Ditampilkan dengan tanggal mulai dan selesai; ICS benar |
| E-13 | Pendaftaran dibuka sebelum event dipublish | Tidak mungkin: `registration_open_at` efektif = max(open, published_at) |
| E-14 | Zona waktu: input panitia WIB | Konversi UTC saat simpan; tampil WIB; DST tidak berlaku |
| E-15 | Panitia mengubah jadwal setelah ada peserta | Diizinkan; email pemberitahuan ke peserta aktif; banner "Jadwal diperbarui" di detail |
| E-16 | Panitia menurunkan kuota di bawah jumlah aktif | Ditolak (BR-14) dengan angka jelas |
| E-17 | Mengubah gratis↔berbayar setelah ada peserta | Ditolak (BR-14) |
| E-18 | Event dibatalkan padahal ada pendaftar berbayar | Email ke semua; status pendaftaran tetap; panitia diingatkan urus refund di luar sistem |
| E-19 | Event `hidden` saat peserta punya tiket confirmed | Tiket tetap tampil (tanpa tautan publik ke event); pendaftaran baru ditolak |
| E-20 | Panitia dikeluarkan dari organisasi saat edit | Aksi berikutnya 403; draf tetap milik organisasi |
| E-21 | Poster dihapus/rusak di disk | Fallback gambar bermotif tiket; tidak 500; log peringatan |
| E-22 | Deskripsi berisi HTML/script | Dibuang saat render (BR-26); tersimpan apa adanya sebagai Markdown |
| E-23 | Event tanpa `end_at` pada draf | Boleh draf; publish ditolak |

### Pendaftaran & pembayaran
| ID | Situasi | Perilaku |
|---|---|---|
| E-24 | Dua orang mendaftar di slot terakhir bersamaan | Tepat satu berhasil; yang lain "Kuota penuh" (I2) |
| E-25 | User klik "Kirim" dua kali | Satu pendaftaran; klik kedua diarahkan ke tiket (unique violation ditangani) |
| E-26 | Upload gagal di tengah / jaringan putus | Tidak ada pendaftaran setengah jadi; file yatim dibersihkan |
| E-27 | Bukti bayar bukan gambar / MIME palsu | Ditolak server (mime asli), pesan jelas |
| E-28 | Bukti sama dipakai dua peserta | Peringatan duplikat di antrean (BR-22); keputusan di panitia |
| E-29 | Peserta transfer sebelum/ sesudah kode unik kedaluwarsa | Panitia boleh menyetujui nominal harga dasar/kode lama (kode unik hanya bantu) |
| E-30 | Peserta ditolak lalu mencoba daftar lagi | Ditolak: "Pendaftaranmu ditolak panitia. Hubungi <organisasi>." (BR-11) |
| E-31 | Pemilik NIM sah mengklaim NIM yang diduduki akun lain | Superadmin merilis NIM akun pencatut → pemilik sah dapat memperbarui profil/registrasi |
| E-32 | Peserta membatalkan setelah `confirmed` berbayar | Boleh sebelum acara; tidak ada refund otomatis; kuota dilepas; panitia melihat di daftar (status Dibatalkan) |
| E-33 | Pendaftaran gratis lalu event berubah menjadi berbayar | Tidak mungkin setelah ada peserta (E-17) |
| E-34 | Event penuh kemudian ada yang batal | Slot terbuka kembali; tombol daftar aktif lagi (tidak ada daftar tunggu di MVP) |
| E-35 | Peserta menunggu verifikasi saat event sudah mulai | Tetap bisa diverifikasi sampai event berakhir; setelah berakhir antrean menampilkan label "Event selesai", aksi tetap diizinkan untuk arsip (dengan konfirmasi) |
| E-36 | Nomor WA peserta salah/tidak aktif | Tidak divalidasi aktif/tidaknya; hanya format; panitia melihat nomor apa adanya |
| E-37 | Ticket code ditebak orang lain | 404 (bukan 403) + otorisasi pemilik; alfabet 30 karakter × 6 = ~7,3×10⁸ kemungkinan + rate limit |

### Panitia, verifikasi, hadir
| ID | Situasi | Perilaku |
|---|---|---|
| E-38 | Dua panitia memproses item yang sama | Yang kedua mendapat pesan "Sudah diproses oleh <nama>" (cek status terkini) |
| E-39 | Panitia organisasi A membuka `/panitia/pendaftaran/{id}` milik B | 404/403 (cek kepemilikan event ↔ organisasi) |
| E-40 | Peserta `confirmed` tidak muncul di daftar hadir | Tidak mungkin; query hanya `confirmed`; test memastikan |
| E-41 | Daftar hadir sangat panjang (≥ 500) | Paginasi PDF, header berulang, batas memori (chunk) |
| E-42 | Nama peserta panjang/berkarakter khusus | Pemotongan/wrap rapi, font mendukung Latin-Extended |
| E-43 | Panitia mengekspor CSV berisi sel diawali `=`/`+` | Diberi prefiks `'` (CSV injection) |

### Sistem & operasional
| ID | Situasi | Perilaku |
|---|---|---|
| E-44 | Queue worker mati | Aplikasi tetap benar; email tertunda; status di tiket tetap akurat; `failed_jobs` dipantau |
| E-45 | SMTP gagal | Job retry 3×; setelah itu masuk `failed_jobs`; tidak ada efek ke data bisnis |
| E-46 | Disk penuh/ upload gagal | Pesan "Gagal menyimpan berkas. Coba lagi."; log error; tidak ada pendaftaran |
| E-47 | Dua migration baru berbarengan | Aturan CONTRIBUTING §11 |
| E-48 | Jam server meleset | Semua keputusan waktu memakai waktu server (UTC), bukan jam klien |
| E-49 | Pengguna menonaktifkan JS | Halaman publik & form GET tetap jalan; wizard & dropzone punya fallback form biasa |
| E-50 | Superadmin tak sengaja menyembunyikan event | Tampilkan kembali dengan alasan; log; email ke owner |
| E-51 | Bot mengirim banyak registrasi | Throttle + (opsional) honeypot field + verifikasi email wajib |
| E-52 | Penghapusan akun diminta pengguna | Prosedur §F; riwayat pendaftaran dianonimkan, bukan dihapus |

---

## F. Retensi & penghapusan data

| Data | Retensi | Tindakan |
|---|---|---|
| Bukti bayar (file) | `PROOF_RETENTION_DAYS` (90) hari setelah event berakhir | `proofs:purge` menghapus file & mengosongkan path (BR-27) |
| Akun belum verifikasi | 7 hari | `users:prune-unverified` (BR-29) |
| `registration_status_logs`, `moderation_logs` | Selama sistem hidup (audit) | Tidak dihapus; tidak mengandung PII selain ID aktor |
| `failed_jobs` | 30 hari | `queue:prune-failed --hours=720` terjadwal |
| Sesi | Sesuai `SESSION_LIFETIME` (120 menit idle) | Dibersihkan otomatis |
| Backup DB | 30 hari | Terenkripsi; uji restore tiap bulan |

**Prosedur penghapusan akun (atas permintaan pengguna, lewat Superadmin):**
1. Verifikasi identitas peminta (email terdaftar).
2. Anonimkan `users`: `name="Pengguna dihapus"`, `email="deleted-{id}@invalid"`, `nim=null`, `phone=null`, `institution_name=null`, `status=suspended`, password acak; hapus keanggotaan organisasi (cek BR-18).
3. Pendaftaran tetap ada (integritas laporan panitia) tetapi menampilkan nama anonim; bukti bayar dihapus segera.
4. Catat di `moderation_logs` (`user.anonymize`).

---

## G. Rencana indeks & query halaman utama

| Halaman | Query inti | Indeks yang dipakai | Target |
|---|---|---|---|
| Beranda | `events` visible + upcoming, `withCount` registrasi aktif, `with(organization,category)` | `(status,start_at)`, `hidden_at` | ≤ 8 query |
| `/acara` | + filter kategori/harga/SKP/format/org + LIKE | `category_id`, `is_paid`, `skp_points`, `organization_id` | ≤ 10 query, tanpa N+1 |
| Detail event | event + org + category + pivot eligibility + count aktif + registrasi user | `slug` unique, `(event_id,status)`, `(event_id,user_id)` | ≤ 8 query |
| Antrean verifikasi | registrasi event berstatus pending/revisi + user + prodi | `(event_id,status)` | ≤ 6 query |
| Daftar peserta | registrasi event + user + prodi (+filter) | `(event_id,status)` | ≤ 6 query, chunk untuk CSV |
| Dashboard Superadmin | agregat `COUNT` | indeks status/role | di-cache 60 dtk |

Gunakan `EXPLAIN` pada query di atas saat fase 12; tidak ada full table scan pada tabel `registrations`/`events` untuk jalur utama.

---

## H. Data referensi awal (dari tim, 27 Okt 2026)

**Pemetaan kode NIM → program studi → fakultas** (sumber seeder `study_programs.csv`):

| Kode | Program studi | Fakultas |
|---|---|---|
| 411 | Teknik Sipil | Teknik |
| 412 | Teknik Arsitektur | Teknik |
| 413 | Teknik Mesin | Teknik |
| 414 | Teknik Elektro | Teknik |
| 415 | Teknik Informatika | Ilmu Komputer (FASILKOM) |
| 416 | Teknik Industri | Teknik |
| 417 | Desain Interior | Desain dan Seni Kreatif (FDSK) |
| 418 | Sistem Informasi | Ilmu Komputer (FASILKOM) |
| 419 | Desain Produk | Desain dan Seni Kreatif (FDSK) |
| 423 | Desain Komunikasi Visual | Desain dan Seni Kreatif (FDSK) |
| 431 | Manajemen (S1) | Ekonomi dan Bisnis (FEB) |
| 432 | Akuntansi (S1) | Ekonomi dan Bisnis (FEB) |
| 441 | Broadcasting | Ilmu Komunikasi (FIKOM) |
| 442 | Public Relations | Ilmu Komunikasi (FIKOM) |
| 443 | Marketing Komunikasi | Ilmu Komunikasi (FIKOM) |
| 445 | Digital Komunikasi | Ilmu Komunikasi (FIKOM) |
| 461 | Psikologi | Psikologi |

*Sumber: data yang dikumpulkan tim (27 Okt 2026). Kode prodi D3 (Akuntansi, Manajemen) dan S2/S3 belum diketahui; akun dengan kode tak dikenal tetap dibuat dan ditandai 'perlu ditinjau' (BR-02).*

**Ormawa yang di-seed (47):** 5 BEM fakultas, 5 DPM fakultas, 18 HIMA, 17 UKM, 2 UKK (`organizations.csv`). Psikologi hanya memiliki HIMA Psikologi (tidak ada BEM/DPM fakultas dalam daftar). HIMA Manajemen D-III belum terhubung ke kode prodi (kode D3 belum diketahui). Lima klub (Korean Club, Japan Club, Orange Media, Esport UMB, Debate) bertanda `verified=no` untuk tipe UKM/UKK.

**Aturan dari data ini:** kode prodi unik 3 digit; setiap prodi terhubung ke tepat satu fakultas; HIMA hanya boleh terhubung ke prodi dari fakultas yang sama (divalidasi saat seeding); organisasi yang di-seed tidak memiliki anggota.
