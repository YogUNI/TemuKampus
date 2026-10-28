# TemuKampus — Spesifikasi Fitur Rinci (Bagian B)

Bagian B: **katalog, pendaftaran, tiket, verifikasi, daftar hadir, superadmin, notifikasi, command terjadwal** (F-15 s.d. F-37). Bagian A ada di `05-FEATURE-SPECS-A.md` (termasuk errata PRD yang berlaku juga di sini).

---

## F-15 Beranda
**Route:** `GET /` · **Akses:** publik · **Acuan:** FR-CAT-001.

| Bagian | Isi & aturan data |
|---|---|
| Hero | 3 poster event terdekat yang punya poster; urut `start_at` naik; judul + kolom cari berbentuk tiket; chip filter: Gratis, Ber-SKP, Minggu ini, 3 kategori teratas (berdasarkan jumlah event aktif) |
| Segera berlangsung | `visible()` + `end_at ≥ now`, urut `start_at` naik, maks 8; tautan "Lihat semua" → `/acara` |
| Cocok untuk kamu | hanya bila login & `account_type=umb` & prodi dikenal: `eligibleFor(user)` + belum terdaftar aktif, maks 8; disembunyikan bila kosong |
| Ber-SKP | `skp_points IS NOT NULL`, maks 8 |
| Organisasi | (opsional v1.5) deretan logo organisasi aktif |

**Detail minor:**
- Event yang **penuh** tetap tampil (badge "Penuh"), diurutkan setelah yang masih ada slot pada section yang sama.
- Cache 60 detik untuk section publik (kunci per guest); "Cocok untuk kamu" tidak di-cache.
- Empty state hero bila nol event: ajakan jadi penyelenggara (dengan tautan sesuai status login).
- `<title>`: "TemuKampus — Event kampus UMB"; meta description tetap; OG default.
- Jumlah query ≤ 8, tidak bertambah dengan jumlah event.
**Test:** event draft/hidden/cancelled tidak muncul; urutan; "Cocok untuk kamu" hanya untuk UMB; tidak ada N+1.

## F-16 Katalog, pencarian, filter
**Route:** `GET /acara` · **Parameter query:**

| Param | Nilai | Semantik |
|---|---|---|
| `q` | teks ≥ 2 karakter | LIKE pada `title`, `summary`, `organizations.name`; karakter `%`/`_` di-escape; dipotong 80 karakter |
| `kategori` | slug | satu kategori |
| `waktu` | `hari-ini`, `pekan-ini`, `bulan-ini`, `rentang` (+ `dari`, `sampai` format `YYYY-MM-DD`) | `pekan-ini` = Senin–Minggu berjalan (WIB); event berlangsung yang beririsan juga masuk |
| `harga` | `gratis` / `berbayar` | `is_paid` |
| `skp` | `1` | `skp_points IS NOT NULL` |
| `format` | `offline`/`online`/`hybrid` | |
| `org` | slug organisasi | |
| `cocok` | `1` | hanya login+UMB: `eligibleFor(user)` |
| `arsip` | `1` | termasuk event yang sudah selesai (default: tidak) |
| `urut` | `terdekat` (default) / `terbaru` | `start_at` naik / `published_at` turun |
| `page` | angka | 12 per halaman |

**Detail minor:**
- Semua filter disimpan di URL (bisa dibagikan); tombol "Hapus semua filter".
- Filter aktif tampil sebagai chip yang bisa dihapus satu-satu.
- Jumlah hasil: "23 event ditemukan".
- Parameter tidak valid diabaikan (tidak menyebabkan 500).
- Empty state: "Tidak ada event yang cocok. Coba hapus filter <nama filter terakhir>." + tombol.
- Tanpa JS tetap bekerja (form GET). Livewire `CatalogFilters` (fase 7.8) hanya peningkatan.
- Meta `robots` `noindex` untuk kombinasi filter selain halaman pertama tanpa filter (hindari duplikasi).
- Indeks mendukung: `(status, start_at)`, `skp_points`, `is_paid`, `category_id`, `organization_id`.
**Test:** tiap filter + kombinasi, escape wildcard, rentang tanggal, `cocok` hanya untuk eligible, paginasi mempertahankan query.

## F-17 Detail event & panel CTA
**Route:** `GET /e/{slug}` · **Acuan:** FR-CAT-005, PRD §7.4.1.

**Konten:** poster (klik untuk zoom), judul, organisasi (logo+nama → `/o/{slug}`), badge (harga, SKP, sertifikat, format, syarat), jadwal (tanggal panjang + jam + "WIB"; durasi), lokasi, deskripsi (Markdown aman), syarat peserta (kalimat `EligibilitySummary`), kuota ("Sisa 12 dari 50" / "Tanpa batas" / "Penuh"), jendela pendaftaran ("Dibuka 3 Nov, ditutup 12 Nov 23.59 WIB"), panel CTA.

**Detail minor:**
- Event offline: tombol "Buka di peta" (tautan pencarian Google Maps dengan `location_name+address` di-URL-encode, `rel="noopener noreferrer"`).
- Event online/hybrid: teks "Link meeting dikirim setelah pendaftaranmu terkonfirmasi" (**bukan** URL-nya).
- Link grup WA: teks "Link grup WhatsApp muncul setelah terkonfirmasi."
- Nomor rekening/QRIS **tidak** tampil di sini (hanya di form pendaftaran).
- Data terstruktur JSON-LD `Event` (nama, tanggal ISO, lokasi, organizer, offers harga) untuk mesin pencari.
- Pratinjau link: `og:title`, `og:description` (ringkasan), `og:image` (poster 1200), `og:url`, `twitter:card=summary_large_image`.
- Event `cancelled` yang punya pendaftar: tetap dapat dibuka dengan banner; tanpa pendaftar → 404 untuk publik.
- Event `hidden`: 404 untuk publik; pemilik/superadmin melihat banner alasan.
- Event lewat: label "Acara selesai" dan CTA nonaktif; tetap bisa dibuka (arsip).
- Pemilik event (panitia) melihat tombol "Ubah" dan "Lihat peserta" di halaman publik.
- Sticky CTA di mobile menampilkan harga + tombol.
**State CTA:** 11 state sesuai PRD 7.4.1, dihitung oleh satu service `RegistrationGate` (output: `state`, `label`, `message`, `action_url`) dan **dipakai ulang** oleh server saat POST agar tombol & aturan tidak pernah berbeda.
**Test:** satu test per state; visibilitas (draft/hidden/cancelled); WA/online URL tidak muncul di HTML non-confirmed.

## F-18 Berbagi, OG, kalender
- **Salin link:** Clipboard API; fallback `execCommand`/pilih teks; toast "Link disalin".
- **WhatsApp:** `https://wa.me/?text=` + teks ter-encode: `"{judul} — {tanggal}\nDaftar di: {url}"`.
- **ICS** `GET /e/{slug}/kalender.ics`: `Content-Type: text/calendar; charset=utf-8`, nama file `{slug}.ics`; `UID=event-{id}@temukampus`; `DTSTAMP`, `DTSTART/DTEND` UTC; `SUMMARY`, `DESCRIPTION` (ringkasan + URL), `LOCATION`, `URL`; baris dilipat 75 oktet, akhir baris `CRLF`, karakter `, ; \ newline` di-escape.
- URL kanonik di meta: `https://domain/e/{slug}` (tanpa parameter).
**Test:** keluaran ICS valid (parse ulang), escape, event tanpa `end_at` ditolak di publish.

## F-19 Form pendaftaran & RegisterToEvent
**Route:** `GET/POST /e/{slug}/daftar` · **Middleware:** `auth`, `active`, `verified`, `profile.complete`, `throttle:upload`.

**GET:** jalankan `RegistrationGate`; bila state ≠ "bisa daftar" redirect ke detail dengan pesan. Tampilkan: ringkasan event, data profil (read-only), dan untuk event berbayar **nominal transfer tepat** = harga + **kode unik yang dipesan untuk user ini** (lihat di bawah), rekening/QRIS dengan tombol salin, dropzone bukti.

**Kode unik dipesan saat form dibuka (tanpa menahan slot).**
- Kenapa: peserta harus tahu nominal tepatnya **sebelum** transfer, padahal pendaftaran baru terkirim setelah bukti diunggah (keputusan D-04). Maka kode dipesan lebih dulu.
- Cara: `UniqueCodeGenerator::reserve($event, $user)` memilih angka acak 1–999 yang belum dipakai pendaftaran aktif **dan** belum dipesan user lain, lalu menyimpannya di cache (`Cache::add`, kunci `paycode:{event}:{kode}` → `user_id`, dan `paycode:user:{event}:{user}` → `kode`) selama `unique_code_ttl_minutes` (default **120**). Membuka form dua kali menghasilkan kode yang **sama** untuk user yang sama.
- Saat POST (di dalam transaksi): bila pesanan user masih berlaku dan kodenya tidak dipakai pendaftaran aktif lain → dipakai. Bila kedaluwarsa/bentrok → server memberi kode **baru**, tiket menampilkan nominal terbaru dan panitia tetap bisa menyetujui bukti dengan nominal lama (lihat catatan). Setelah dipakai/dibatalkan, pesanan cache dihapus.
- Ini **bukan** penahanan slot: kuota tidak berkurang sampai pendaftaran terkirim.
- **Kode unik adalah alat bantu pencocokan, bukan syarat.** Panitia boleh menyetujui bukti yang nominalnya sama dengan harga dasar atau kode lama (tertulis di panel verifikasi). Teks di form: "Transfer persis Rp 25.137 agar panitia lebih cepat memverifikasi."
- Event tanpa `use_unique_code`: nominal = harga dasar, tanpa pemesanan.

**Field POST:**
| Field | Aturan |
|---|---|
| `payment_proof` | event berbayar: wajib, gambar JPG/PNG/WebP ≤ 4 MB, dimensi min 300×300 |
| `consent` | wajib dicentang |
| `answers.*` | (v1.5) sesuai `event_form_fields` |

**Alur server:** `RegisterToEvent` (ARCHITECTURE §7.4) → sukses: redirect ke `/tiket/{kode}` dengan flash "Pendaftaran terkirim" (berbayar) atau "Kamu terdaftar!" (gratis).
**Pemetaan galat domain → pesan:** lihat `07` §2 (kode `PROFILE_INCOMPLETE`, `CLOSED`, `NOT_ELIGIBLE`, `ALREADY_REGISTERED`, `REJECTED_FINAL`, `FULL`, `PROOF_REQUIRED`, `EVENT_HIDDEN`, ...). Semua galat dikembalikan ke halaman form (bukan 500) dengan pesan jelas.
**Detail minor:**
- Cegah klik ganda: tombol nonaktif + `idempotency` lewat unique `(event_id,user_id)`; bila tabrakan terjadi, tangani `UniqueConstraintViolationException` → arahkan ke tiket yang sudah ada.
- Pratinjau gambar sebelum kirim + tombol ganti; peringatan bila gambar sangat gelap/kecil (opsional).
- Tombol "Salin" untuk nominal dasar dan nomor rekening.
- Waktu pendaftaran disimpan (`created_at`), `consent_at=now`, `proof_uploaded_at=now`.
- Pengguna yang memakai koneksi lambat: progress upload (Alpine + XHR) dan penanganan batas waktu.
- Setelah submit berhasil, tombol Back tidak mengirim ulang (pola PRG).
**Test:** lengkap per ARCHITECTURE §14 + tabrakan unik + file dibersihkan saat gagal.

## F-20 Halaman tiket
**Route:** `GET /tiket/{ticket_code}` · **Akses:** pemilik; selain itu **404**.

| Status | Tampilan |
|---|---|
| `pending_verification` | Stempel "Menunggu verifikasi", nominal tepat + kode unik, perkiraan "Biasanya diverifikasi dalam 1×24 jam" (teks dapat dikonfigurasi panitia), tombol Batalkan |
| `needs_revision` | Panel revisi dengan `review_note` + tombol "Kirim bukti baru" + Batalkan |
| `confirmed` | Stempel "Terkonfirmasi", link grup WA (tombol), URL meeting (online), detail lokasi, tombol Batalkan (sebelum acara), tambah ke kalender |
| `rejected` | Stempel "Ditolak" + alasan; tidak ada aksi; teks "Hubungi panitia: <kontak organisasi>" |
| `cancelled` | Stempel "Dibatalkan"; tombol "Daftar lagi" bila masih dibuka |

**Detail minor:** stepper (Terkirim → Diverifikasi → Terkonfirmasi → Hadir[v1.5]); kode tiket besar & bisa disalin; **tombol cetak** (CSS print untuk tiket sederhana); bukti bayar milik sendiri bisa dilihat (thumbnail → route terotorisasi); data tidak menampilkan nomor rekening setelah `confirmed`; link event kembali.
**Test:** akses user lain → 404; link WA hanya `confirmed`; tombol sesuai status.

## F-21 Tiket Saya
**Route:** `GET /tiket`. Tab:
| Tab | Isi |
|---|---|
| Akan datang | `confirmed` & event `end_at ≥ now`; urut `start_at` naik |
| Menunggu | `pending_verification` + `needs_revision` (badge merah bila ada revisi) |
| Selesai | `confirmed` & event berakhir; urut terbaru |
| Dibatalkan | `cancelled` + `rejected` |
Tab aktif tersimpan di query (`?tab=`); jumlah di tiap tab; paginasi 10; empty state per tab dengan ajakan. Kartu = `x-ticket` ringkas.
**Test:** pemetaan tab, urutan, isolasi data per user.

## F-22 Batalkan pendaftaran
- Syarat: BR-12 (event belum mulai; status sesuai). Modal: judul "Batalkan pendaftaran?", isi tergantung berbayar ("Pembayaran tidak dikembalikan otomatis. Hubungi panitia untuk pengembalian dana."), tombol "Batalkan pendaftaran" (danger) dan "Kembali".
- Efek: status `cancelled`, `cancelled_at`, kuota & kode unik dilepas (kolom `unique_code` di-null-kan; riwayat di log), log transisi, email konfirmasi pembatalan ke peserta.
- Setelah batal: tombol "Daftar lagi" (bila jendela masih terbuka) memakai baris yang sama.
- Bukti bayar yang sudah diunggah tetap disimpan sampai retensi (untuk sengketa).
**Test:** tidak bisa batal setelah mulai, tidak bisa batal `rejected`, kuota lepas, user lain 404.

## F-23 Unggah ulang bukti
- Hanya status `needs_revision` dan pemilik. Aturan file sama F-19.
- Hash baru dihitung; file lama dihapus **setelah** commit; status → `pending_verification`; `review_note` dipertahankan di riwayat log; `verified_*` dikosongkan.
- Batas 5 kali unggah ulang per pendaftaran (hitung dari `registration_status_logs`); lewat batas → "Hubungi panitia."
**Test:** status lain ditolak, batas 5, file lama terhapus.

## F-24 Dashboard panitia & daftar event panitia
**Route:** `/panitia`, `/panitia/acara`.
- Kartu ringkas organisasi aktif: event aktif, total pendaftar, menunggu verifikasi (badge), terkonfirmasi, "Total transfer terverifikasi" = `SUM(amount_due)` status `confirmed` (label jelas bahwa ini nilai dari sistem, bukan saldo rekening).
- Tabel event: Judul, Status (draf/terbit/dibatalkan/tersembunyi), Tanggal, Kuota terpakai ("38/50" + bar), Menunggu verifikasi, aksi cepat (Antrean, Peserta, Ubah, Lihat publik, Batalkan).
- Filter status & pencarian judul; urut terbaru; paginasi.
- Event `hidden` menampilkan lencana + alasan.
- Empty state: "Belum ada event. Buat event pertama organisasimu."
**Test:** hanya event org aktif; hitungan akurat; tidak ada N+1.

## F-25 Daftar peserta & ekspor CSV
**Route:** `/panitia/acara/{event}/peserta`, `/peserta.csv`.
| Kolom tabel | Catatan |
|---|---|
| No | urut tampilan |
| Nama | |
| NIM | `-` untuk eksternal |
| Prodi · Angkatan | eksternal: nama institusi |
| WhatsApp | tautan `wa.me/<nomor>` |
| Status | `x-status-pill` |
| Nominal | `amount_due` |
| Waktu daftar | WIB |
Filter status (default: semua aktif), pencarian nama/NIM, urut nama/NIM/waktu. Ringkasan di atas: jumlah per status.
**CSV:** UTF-8 **dengan BOM** (agar Excel Indonesia membaca benar), pemisah `,`, kolom sama + `ticket_code`; nama file `peserta-{slug}-{YYYYMMDD}.csv`; default hanya `confirmed` (`?status=semua` untuk lainnya); **proteksi CSV injection**: sel yang diawali `= + - @` diberi prefiks `'`; streaming (chunk 500).
**Test:** isolasi lintas organisasi, escape CSV, BOM, filter.

## F-26 Antrean verifikasi
**Route:** `/panitia/acara/{event}/verifikasi`.
- Daftar kiri: `pending_verification` dan `needs_revision`, terlama dulu; tiap item: nama, nominal, "x menit lalu", ikon peringatan bila hash duplikat; pencarian nama/NIM.
- Panel kanan: data peserta, **nominal seharusnya** (besar + salin), kode unik, bukti (zoom, putar, buka asli di tab baru lewat route terotorisasi; orientasi EXIF benar), riwayat revisi sebelumnya.
- Aksi: **Setujui**; **Minta revisi** (alasan wajib 10–500, template: "Bukti buram", "Nominal tidak sesuai", "Bukan bukti transfer"); **Tolak** (alasan wajib; modal konfirmasi karena final, BR-11).
- Setelah aksi: toast, otomatis ke item berikutnya; bila kosong → state "Semua sudah diverifikasi."
- **Konflik dua panitia:** bila item sudah diproses orang lain → pesan "Sudah diverifikasi oleh <nama>" dan daftar disegarkan; aksi dicek ulang di server (status terkini).
- Peringatan duplikat (BR-22) memuat tautan ke pendaftaran yang memakai hash sama.
- v1.5: pintasan `A/R/X/J/K`, bulk approve, Livewire.
**Test:** transisi sah/tidak sah, alasan wajib, otorisasi lintas organisasi, concurrency dua aksi bersamaan (satu menang).

## F-27 Daftar hadir PDF
**Route:** `/panitia/acara/{event}/daftar-hadir.pdf`.
- A4 potret; header: nama event, organisasi, tanggal & lokasi, jumlah peserta; tabel: **No · Nama · NIM · Prodi/Institusi · Tanda tangan** (lebar TTD ≥ 35%); 25 baris per halaman; header tabel diulang; footer "Halaman x dari y — dicetak <waktu WIB>".
- Hanya `confirmed`; urut abjad nama (opsi `?urut=nim`).
- Hitam-putih ramah cetak, font ≥ 10 pt, garis tegas.
- Lembar tambahan opsional "Peserta tanpa data" **tidak ada**: peserta harus terdaftar (aturan di pintu).
- Nama berkas: `daftar-hadir-{slug}.pdf`.
**Test:** hanya confirmed, jumlah halaman, karakter non-ASCII (nama berhuruf khusus) tidak rusak, akses lintas org ditolak.

## F-28 Check-in digital (v1.5)
Route `POST /panitia/pendaftaran/{id}/hadir`. Cari nama/NIM/kode tiket → tombol "Hadir" (mengisi `checked_in_at`, `checked_in_by`); dobel check-in → pesan "Sudah check-in pukul <jam>"; hitungan hadir/total live; ekspor kehadiran; bisa dibatalkan oleh panitia (dengan log).

## F-29 Dashboard Superadmin
Kartu: pengguna (total, 7 hari terakhir), organisasi aktif, event terbit mendatang, pendaftaran 30 hari, pengajuan menunggu (tautan). Panel: pengajuan terbaru (aksi cepat), akun "prodi tak dikenal", log moderasi terbaru. Cache 60 dtk. Semua angka punya definisi di tooltip/teks bantu.

## F-30 Moderasi event
`/admin/acara`: cari judul/organisasi, filter status & tersembunyi. **Sembunyikan:** alasan wajib 10–500 → `hidden_at/by/reason`, log, email ke owner organisasi; pendaftaran baru ditolak (BR-15). **Tampilkan kembali:** konfirmasi, log. Detail event bisa dibuka (pratinjau pemilik).

## F-31 Kelola pengguna
`/admin/pengguna`: cari nama/email/NIM; filter role/status/"prodi tak dikenal". **Suspend** (alasan wajib → `status`, `suspended_at/reason`, log), **Aktifkan**. **Koreksi NIM** (`CorrectNim`): NIM baru divalidasi (BR-01..03) + alasan wajib + unik; `study_program_id`/`cohort_year` dihitung ulang; log. **Rilis NIM** (BR-30): untuk akun dengan NIM yang diklaim orang lain (set `nim=null`, tandai perlu melengkapi; akun itu tidak bisa daftar event sampai NIM benar). Tidak bisa suspend diri sendiri atau superadmin lain.

## F-32 Master data
CRUD fakultas, program studi, kategori.
- **Prodi:** `code` tepat 3 digit, unik; tidak bisa dihapus bila dipakai (user/organisasi/event) → gunakan `is_active=false`; mengubah `code` ditolak bila sudah dipakai NIM (informasi: tidak mengubah NIM lama).
- **Fakultas:** `code` unik; tidak bisa dihapus bila punya prodi.
- **Kategori:** slug otomatis unik; urutan dapat diatur (`sort_order`); hapus ditolak bila dipakai event (alihkan ke "Lainnya").
- Impor CSV prodi (kode, nama, fakultas) untuk pengisian cepat (v1.5).
**Test:** semua aturan hapus/ubah.

## F-33 Log moderasi
`/admin/log`: tabel waktu (WIB), aktor, aksi (label Indonesia), target (tautan), alasan; filter aksi/aktor/rentang; append-only (tidak ada edit/hapus); ekspor CSV (v1.5).

## F-34 Notifikasi email
Daftar, pemicu, penerima, subjek, isi: lihat `07-MESSAGES-AND-EMAILS.md` §4. Aturan teknis: `ShouldQueue` + `afterCommit`; `tries=3`, `backoff=[60,300]`; bahasa Indonesia; tombol bertema Cobalt; tidak mengirim link WA/URL meeting selain pada email "Terkonfirmasi"; footer berisi alasan menerima email + kontak bantuan; gagal kirim → `failed_jobs` dan **status di aplikasi tetap benar**.

## F-35 Command terjadwal
| Command | Jadwal | Fungsi |
|---|---|---|
| `proofs:purge` | harian 02:00 | Hapus file bukti bayar event yang berakhir > `PROOF_RETENTION_DAYS` (BR-27); kosongkan `payment_proof_path` |
| `users:prune-unverified` | harian 02:30 | Hapus akun belum verifikasi email > 7 hari tanpa event/pendaftaran (BR-29) |
| `registrations:report` (opsional) | mingguan | Ringkasan statistik ke Superadmin |
Semua command: idempotent, log jumlah yang diproses, `--dry-run`, test.

## F-36 Halaman statis & error
- **403/404/419/500/503** bertema, pesan manusiawi, tombol "Kembali ke beranda" dan (untuk 419) "Muat ulang halaman".
- **Privasi** & **Syarat**: draf awal (data yang dikumpulkan, tujuan, siapa bisa melihat, retensi, hak penghapusan via admin, kontak). **[Perlu ditinjau pihak berwenang kampus bila dipakai resmi.]**
- **Bantuan**: FAQ pendek (cara daftar, kenapa belum terkonfirmasi, cara jadi panitia, NIM dipakai orang lain) + form kontak/ email bantuan.
- **Halaman organisasi/Tentang**: singkat.
- `robots.txt` & `sitemap.xml` (event publik + organisasi).

## F-37 Form builder kustom (v1.5)
Tipe: teks, paragraf, pilihan (select), radio, checkbox, angka. Properti: `label`, `key` (otomatis slug unik per event), `help_text`, `is_required`, `options` (maks 20), `sort_order` (drag). Maks 10 pertanyaan per event. Jawaban di `registrations.answers` (JSON, divalidasi sesuai definisi saat daftar). Pertanyaan **terkunci** setelah ada pendaftar (boleh tambah opsional baru). Tampil di tabel peserta & CSV. Pertanyaan tidak boleh meminta data sensitif (teks peringatan di builder: NIK, nomor kartu, password).
