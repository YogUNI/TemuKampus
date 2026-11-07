# TemuKampus — Product Requirements Document (PRD)

| | |
|---|---|
| Versi | 1.0 (menggantikan "EventMate Project Brief v1.0") |
| Status | Draf untuk disepakati tim (Yoga, Haikal, Lukman) |
| Mata kuliah | Pemrograman Web Enterprise — Laravel wajib |
| Stack | Laravel 13.x, PHP 8.5 (≥ 8.5.12), MySQL 8, Blade + Tailwind v4 + Alpine.js |
| Dokumen terkait | `02-ARCHITECTURE.md`, `03-IMPLEMENTATION-PLAN.md`, `04-DESIGN.md`, `../AGENTS.md` |

**Cara membaca.** Setiap kebutuhan punya ID agar bisa dirujuk di kode, test, dan PR (`FR-` fungsional, `BR-` aturan bisnis, `NFR-` non-fungsional). Prioritas: **M** = Must (MVP), **S** = Should (v1.5), **C** = Could (v2). Label keputusan: **[Disepakati]**, **[Rekomendasi]**, **[Terbuka]**.

---

## 1. Visi, masalah, dan tujuan

### 1.1 Visi
Satu tempat bagi mahasiswa Universitas Mercu Buana (UMB) untuk menemukan event kampus dan mendaftar, dan satu tempat bagi ormawa/UKM/UKK untuk mempublikasikan event, menerima pendaftaran, memverifikasi pembayaran, dan menyiapkan daftar hadir — tanpa Google Form, tanpa rekap manual di grup WhatsApp.

### 1.2 Masalah nyata hari ini (dari pengalaman tim)
1. Poster dan broadcast event tersebar di grup WhatsApp dan sosial media masing-masing penyelenggara; mahasiswa mudah ketinggalan info.
2. Pendaftaran memakai Google Form berbeda-beda: mahasiswa mengisi identitas (nama, NIM, prodi/fakultas) berulang kali.
3. Event berbayar: peserta transfer/QRIS lalu mengunggah bukti; panitia mencocokkan satu per satu secara manual.
4. Syarat peserta berbeda-beda (semua mahasiswa UMB, khusus fakultas/prodi tertentu, atau publik) dan sulit ditegakkan di Google Form.
5. Setelah daftar, peserta diberi link grup WhatsApp; link sering bocor ke non-peserta.
6. Registrasi ulang di lokasi memakai kertas tanda tangan (seperti tamu kondangan); data tidak terhubung dengan sistem pendaftaran.
7. Sebagian event memberi sertifikat berpoin SKP/SKPI, sebagian tidak; info ini jarang jelas di poster.

### 1.3 Tujuan produk
| ID | Tujuan |
|---|---|
| G1 | Katalog event kampus terpusat yang bisa dibuka dari link WhatsApp tanpa login |
| G2 | Pendaftaran cepat: profil diisi sekali, form berikutnya otomatis terisi |
| G3 | Penyelenggara bisa mengatur siapa yang boleh daftar (publik / khusus UMB / fakultas / prodi / angkatan) |
| G4 | Alur pembayaran manual yang rapi: bukti diunggah bersamaan dengan pendaftaran, panitia memverifikasi lewat antrean khusus |
| G5 | Daftar hadir siap cetak yang hanya berisi peserta terkonfirmasi |
| G6 | Superadmin dapat memantau dan menindak event/akun bermasalah |
| G7 | Memenuhi tugas mata kuliah (UTS P1–P5, lalu UAS) dan layak dipakai nyata (production-grade) |

### 1.4 Non-goals (tidak dikerjakan di MVP)
Payment gateway/otomatisasi pembayaran, refund otomatis, aplikasi mobile native, chat, marketplace tiket antar-pengguna, integrasi SIA UMB, penerbitan sertifikat otomatis (v2), event penyelenggara di luar UMB (penyelenggara selalu organisasi UMB; **peserta** boleh eksternal jika event publik).

### 1.5 Metrik keberhasilan (target awal, [Rekomendasi])
| Metrik | Target |
|---|---|
| Waktu dari buka link event sampai pendaftaran terkirim (user sudah login, profil lengkap) | < 60 detik |
| Waktu verifikasi satu bukti bayar oleh panitia | < 15 detik |
| Event yang mengganti Google Form dengan TemuKampus (pilot 1 semester) | ≥ 5 organisasi |
| Pendaftaran ganda / melebihi kuota | 0 (dijamin oleh DB + transaksi) |
| LCP halaman event di jaringan 4G | < 2,5 detik |

---

## 2. Persona

| Persona | Deskripsi | Kebutuhan utama |
|---|---|---|
| **Raka, mahasiswa UMB** (TI angkatan 2024) | Menerima info event dari WhatsApp, mencari event ber-SKP | Menemukan event yang cocok untuk prodinya, daftar cepat, punya bukti tiket |
| **Dina, peserta eksternal** | Mahasiswa kampus lain / publik | Mendaftar event publik tanpa NIM UMB |
| **Kak Bima, panitia HIMA** | Sekretaris/humas yang mengelola pendaftaran | Form pendaftaran fleksibel, antrean verifikasi cepat, daftar hadir |
| **Sinta, superadmin** | Pengelola platform (kemahasiswaan/tim) | Menyetujui penyelenggara, menyembunyikan event bermasalah |

## 3. Glosarium
| Istilah | Arti |
|---|---|
| Ormawa | Organisasi mahasiswa: BEM universitas/fakultas, DPM, himpunan (HIMA) prodi, UKM, UKK |
| UKM / UKK | Unit Kegiatan Mahasiswa / Unit Kegiatan Khusus (tingkat universitas, event untuk semua prodi) |
| Panitia / Admin | Pengguna dengan role `admin`, anggota satu atau lebih organisasi |
| SKP / SKPI | Satuan Kredit Poin / Surat Keterangan Pendamping Ijazah — poin kegiatan kemahasiswaan |
| Registrasi ulang | Pengecekan kehadiran + tanda tangan di lokasi acara |
| NIM | Nomor Induk Mahasiswa, 11 digit |
| Kode unik | Tiga digit tambahan pada nominal transfer agar mutasi rekening mudah dicocokkan |
| Bukti bayar | Gambar tangkapan layar/foto bukti transfer atau QRIS |

---

## 4. Ruang lingkup per rilis

| Modul | MVP (M) | v1.5 (S) | v2 (C) |
|---|---|---|---|
| Autentikasi + profil + NIM | ✔ | Login Google (opsional) | |
| Organisasi + anggota + pengajuan penyelenggara | ✔ (persetujuan Superadmin) | Owner mengundang staf | |
| Event (CRUD, publish, poster, SKP, eligibility, pembayaran manual) | ✔ | Gandakan event, form kustom (form builder) | OG image otomatis, event berseri |
| Katalog + pencarian + filter + detail + share + .ics | ✔ | Filter "cocok untuk saya" lanjutan, bookmark | Rekomendasi |
| Pendaftaran + tiket + riwayat | ✔ | Jawaban form kustom | QR tiket |
| Verifikasi pembayaran | ✔ (antrean, setujui/tolak/revisi, deteksi duplikat) | Bulk approve, pintasan keyboard lanjutan | Impor mutasi rekening (CSV) |
| Daftar hadir | ✔ (PDF/CSV cetak) | Check-in digital (cari NIM, tap hadir) | QR scan check-in |
| Notifikasi | ✔ (email, antrean queue) | Notifikasi in-app, pengumuman massal ke peserta | WhatsApp gateway (opsional) |
| Superadmin + moderasi | ✔ | Statistik lanjutan | Ekspor laporan |
| Sertifikat | info SKP/sertifikat sebagai badge | | Sertifikat otomatis dari kehadiran |

Pembagian di atas adalah **[Rekomendasi]**; hanya MVP yang wajib untuk UTS-UAS.

---

## 5. Role dan hak akses

### 5.1 Role
| Role | Siapa | Cara mendapatkan |
|---|---|---|
| `user` | Semua akun baru (mahasiswa UMB atau eksternal) | Registrasi |
| `admin` | Panitia anggota organisasi | Pengajuan disetujui Superadmin |
| `superadmin` | Pengelola platform | Dibuat lewat seeder/artisan, tidak bisa dibuat dari UI publik |

Jenis akun (`account_type`): `umb` (punya NIM) atau `external` (tanpa NIM). Role dan jenis akun adalah dua hal berbeda.

### 5.2 Matriks hak akses
| Kegiatan | Guest | User | Admin (organisasinya) | Superadmin |
|---|---|---|---|---|
| Lihat katalog, detail event, profil organisasi | ✔ | ✔ | ✔ | ✔ |
| Registrasi/login | ✔ | – | – | – |
| Daftar event (jika eligible) | – | ✔ | ✔ (sebagai peserta) | ✔ (boleh, tidak wajib) |
| Lihat/batalkan tiket sendiri | – | ✔ | ✔ | ✔ |
| Ajukan jadi penyelenggara (organisasi baru/tambahan) | – | ✔ | ✔ | – |
| Buat/ubah/publish event organisasi sendiri | – | – | ✔ | ✔ (memantau) |
| Lihat peserta & bukti bayar | – | – | ✔ event organisasinya | ✔ semua |
| Verifikasi pembayaran | – | – | ✔ event organisasinya | ✔ (darurat) |
| Setujui/tolak pengajuan penyelenggara | – | – | – | ✔ |
| Sembunyikan event, suspend akun/organisasi | – | – | – | ✔ |
| Kelola master data (fakultas, prodi, kategori) | – | – | – | ✔ |

Semua pembatasan **harus ditegakkan di server** (Policy), bukan hanya disembunyikan di UI.

---

## 6. Perjalanan pengguna (user journeys)

**J1 — Mahasiswa menemukan dan mendaftar event berbayar.**
Buka link dari WhatsApp → halaman event (tanpa login) → baca syarat, harga, SKP → tekan "Daftar" → diminta login/daftar (kembali ke event setelahnya) → profil sudah lengkap (NIM, prodi otomatis) → halaman pendaftaran menampilkan nominal **Rp 25.137** (harga + kode unik), rekening/QRIS → unggah bukti → kirim → halaman tiket status "Menunggu verifikasi" → email konfirmasi → panitia setujui → status "Terkonfirmasi", link grup WhatsApp muncul.

**J2 — Mahasiswa mencari event ber-SKP untuk prodinya.**
Beranda → filter "Ber-SKP" + "Cocok untuk saya" → daftar event yang eligible → buka detail.

**J3 — Panitia membuat event dan memverifikasi.**
Login → dashboard panitia → "Buat event" (wizard 4 langkah: Info → Waktu & tempat → Peserta & kuota → Pembayaran) → pratinjau → publish → bagikan link → antrean verifikasi (dua panel: daftar peserta + pratinjau bukti) → setujui/tolak/minta revisi → H-1 cetak daftar hadir (hanya peserta terkonfirmasi).

**J4 — Mahasiswa menjadi penyelenggara.**
Profil → "Ajukan jadi penyelenggara" → pilih organisasi yang sudah ada atau usulkan organisasi baru + alasan → status "Menunggu" → Superadmin setujui → role berubah menjadi admin, masuk dashboard panitia.

**J5 — Superadmin menindak event bermasalah.**
Dashboard → daftar event → sembunyikan dengan alasan → event hilang dari katalog, panitia melihat banner alasan, pendaftar lama tetap tercatat.

---

## 7. Kebutuhan fungsional

### 7.1 Autentikasi & profil (FR-AUTH)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-AUTH-001 | Registrasi dengan: nama, email, password (+konfirmasi), jenis akun (mahasiswa UMB / eksternal). Mahasiswa UMB wajib NIM; eksternal wajib nama institusi. | M |
| FR-AUTH-002 | Prodi, fakultas, dan angkatan **diturunkan otomatis dari NIM** (lihat BR-01..03); user tidak mengisinya manual. | M |
| FR-AUTH-003 | Login/logout, "ingat saya", pembatasan percobaan login (rate limit). | M |
| FR-AUTH-004 | Verifikasi email; email belum terverifikasi tidak boleh daftar event atau mengajukan penyelenggara. | M |
| FR-AUTH-005 | Reset password lewat email. | M |
| FR-AUTH-006 | Profil: ubah nama, nomor WhatsApp, password. NIM **tidak dapat diubah** sendiri (BR-23). | M |
| FR-AUTH-007 | Akun `suspended` tidak bisa login; pesan jelas dengan alasan. | M |
| FR-AUTH-008 | "Profil lengkap" = nama + email terverifikasi + nomor WA (+ NIM bila UMB). Wajib sebelum mendaftar event. | M |
| FR-AUTH-009 | Redirect kembali ke halaman event setelah login/registrasi (`intended`). | M |
| FR-AUTH-010 | Login Google | S |

**Acceptance (FR-AUTH-001/002).**
- Given NIM `41524010001`, When registrasi, Then prodi = Teknik Informatika, angkatan = 2024 tersimpan.
- Given NIM 10 digit atau mengandung huruf, Then ditolak dengan pesan "NIM harus 11 digit angka".
- Given kode prodi tidak ada di master data, Then registrasi tetap diterima dengan `study_program_id = null` dan ditandai "perlu ditinjau" untuk Superadmin (agar mahasiswa asli tidak terblokir).
- Given NIM sudah dipakai akun lain, Then ditolak.

### 7.2 Organisasi & pengajuan penyelenggara (FR-ORG)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-ORG-001 | Master organisasi (**pra-terdaftar dari daftar resmi lewat seeder**; organisasi baru lewat pengajuan): nama, slug, tipe (BEM universitas, DPM, BEM fakultas, HIMA, UKM, UKK, kampus, lainnya), fakultas/prodi (opsional), logo, deskripsi, Instagram. | M |
| FR-ORG-002 | User mengajukan: (a) bergabung ke organisasi yang ada, atau (b) mendaftarkan organisasi baru; wajib alasan. | M |
| FR-ORG-003 | Satu user hanya boleh punya **satu** pengajuan berstatus `pending`. | M |
| FR-ORG-004 | Superadmin menyetujui/menolak (catatan wajib saat menolak). Setujui: role → `admin`, tercatat di `organization_members` (organisasi baru → `owner`; organisasi lama → `staff`). | M |
| FR-ORG-005 | Pengajuan yang ditolak boleh diajukan ulang (satu pending pada satu waktu). | M |
| FR-ORG-006 | Halaman publik organisasi `/o/{slug}`: profil + event mendatang + arsip. | M |
| FR-ORG-007 | Owner mengubah profil organisasi. | M |
| FR-ORG-008 | Owner mengundang/menghapus staf (tetap butuh persetujuan Superadmin untuk pemberian role admin pertama kali). | S |
| FR-ORG-009 | Admin yang tergabung di banyak organisasi memilih organisasi aktif (org switcher). | M |

### 7.3 Pengelolaan event (FR-EVT)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-EVT-001 | Buat event (wizard): judul, ringkasan, deskripsi (Markdown aman), kategori, poster, format (offline/online/hybrid), lokasi/URL online, waktu mulai-selesai. | M |
| FR-EVT-002 | Pengaturan pendaftaran: buka/tutup pendaftaran (default: buka saat publish, tutup saat acara mulai), kuota (kosong = tanpa batas). | M |
| FR-EVT-003 | Pengaturan peserta (eligibility): `public` / `umb_only` / `restricted` dengan daftar fakultas, daftar prodi, rentang angkatan (BR-04). | M |
| FR-EVT-004 | Pengaturan pembayaran: gratis/berbayar; harga; bank, nomor rekening, atas nama; unggah QRIS; toggle kode unik; instruksi tambahan. | M |
| FR-EVT-005 | Info SKP/SKPI (poin, kosong = tidak ada) dan flag "mendapat sertifikat". | M |
| FR-EVT-006 | Link grup WhatsApp (disimpan terenkripsi, hanya terlihat peserta terkonfirmasi) dan URL meeting online (BR-13). | M |
| FR-EVT-007 | Status event: `draft` → `published` → `cancelled`. Pratinjau sebelum publish. Validasi kelengkapan saat publish. | M |
| FR-EVT-008 | Ubah event dengan batasan (BR-14). Hapus hanya draft tanpa pendaftaran; selain itu batalkan. | M |
| FR-EVT-009 | Dashboard panitia: per event jumlah pendaftar, menunggu verifikasi, terkonfirmasi, kuota terpakai, total nominal terverifikasi. | M |
| FR-EVT-010 | Gandakan event (salin pengaturan, tanggal dikosongkan). | S |
| FR-EVT-011 | Form pendaftaran kustom (form builder): teks, paragraf, pilihan, radio, checkbox, angka; wajib/opsional; urutan. | S |
| FR-EVT-012 | Pengumuman massal via email ke peserta terkonfirmasi. | S |

### 7.4 Katalog & detail (FR-CAT)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-CAT-001 | Beranda: pencarian, chip filter cepat, "Segera berlangsung", "Ber-SKP", "Gratis", daftar event terbaru; bagian "Cocok untuk kamu" bila login. | M |
| FR-CAT-002 | Halaman `/acara`: filter kategori, tanggal (hari ini/pekan ini/bulan ini/rentang), gratis/berbayar, ber-SKP, format, organisasi, "cocok untuk saya". Parameter filter tersimpan di URL (bisa dibagikan). | M |
| FR-CAT-003 | Pencarian kata kunci pada judul, ringkasan, nama organisasi. | M |
| FR-CAT-004 | Kartu event: poster, judul, organisasi, tanggal, badge (harga, SKP, syarat peserta), sisa kuota/penuh, status pendaftaran. | M |
| FR-CAT-005 | Detail event `/e/{slug}`: semua info + panel CTA yang berubah sesuai kondisi (lihat 7.4.1). | M |
| FR-CAT-006 | Tombol bagikan: salin link, kirim ke WhatsApp; meta Open Graph (judul, deskripsi, poster) agar pratinjau link cantik. | M |
| FR-CAT-007 | Tambah ke kalender (`.ics`). | M |
| FR-CAT-008 | Event yang sudah lewat tetap bisa dibuka (arsip) namun tidak bisa didaftari. | M |
| FR-CAT-009 | Event `draft`, `cancelled` (di katalog), atau tersembunyi (`hidden_at`) tidak tampil di katalog dan 404 bagi publik; tetap dapat dilihat panitia pemilik dan Superadmin. Event `cancelled` yang sudah punya pendaftar tetap bisa dibuka lewat link dengan banner "Dibatalkan". | M |

#### 7.4.1 State CTA pada detail event (urutan evaluasi)
1. Event dibatalkan → banner "Event dibatalkan", tanpa CTA.
2. Event sudah berakhir → "Pendaftaran ditutup (acara selesai)".
3. Belum login → tombol "Masuk untuk daftar".
4. Email belum terverifikasi → "Verifikasi email dulu".
5. Profil belum lengkap → "Lengkapi profil".
6. Sudah punya tiket aktif → tombol "Lihat tiket" + status.
7. Tidak eligible → pesan alasan spesifik (mis. "Event ini khusus mahasiswa Teknik Informatika").
8. Pendaftaran belum dibuka → "Dibuka pada <tanggal>".
9. Pendaftaran ditutup → "Pendaftaran ditutup".
10. Kuota penuh → "Kuota penuh".
11. Selain itu → tombol "Daftar" (berbayar: "Daftar & bayar").

### 7.5 Pendaftaran & tiket (FR-REG)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-REG-001 | Halaman pendaftaran menampilkan data profil (read-only untuk NIM/prodi), ringkasan event, dan—jika berbayar—nominal yang harus dibayar, rekening/QRIS, dropzone bukti bayar. | M |
| FR-REG-002 | Server memvalidasi seluruh aturan (BR-04..09) di dalam satu transaksi dengan penguncian baris event. | M |
| FR-REG-003 | Event gratis → status langsung `confirmed`. Event berbayar → `pending_verification`. | M |
| FR-REG-004 | Halaman tiket `/tiket/{ticket_code}`: stepper status, kode tiket, detail event, tombol batalkan, unggah ulang bukti (saat `needs_revision`), link WhatsApp (hanya `confirmed`). | M |
| FR-REG-005 | "Tiket Saya": tab Akan datang / Menunggu verifikasi / Selesai / Dibatalkan. | M |
| FR-REG-006 | Peserta dapat membatalkan sebelum acara dimulai (BR-12). | M |
| FR-REG-007 | Peserta dapat mendaftar ulang setelah membatalkan (menggunakan baris pendaftaran yang sama). | M |
| FR-REG-008 | Persetujuan penggunaan data (checkbox) pada pendaftaran. | M |
| FR-REG-009 | Jawaban form kustom disimpan di `registrations.answers`. | S |
| FR-REG-010 | QR pada tiket. | C |

### 7.6 Verifikasi pembayaran & daftar hadir (FR-VER)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-VER-001 | Antrean verifikasi per event: daftar `pending_verification`/`needs_revision`, urut terlama dulu, filter & cari (nama, NIM). | M |
| FR-VER-002 | Panel pratinjau: bukti bayar (zoom), data peserta, nominal yang seharusnya dibayar, tanda peringatan bila hash bukti sama dengan pendaftaran lain di event yang sama (BR-22). | M |
| FR-VER-003 | Aksi: **Setujui**, **Minta revisi** (alasan wajib), **Tolak** (alasan wajib). Setiap aksi tercatat di `registration_status_logs`. | M |
| FR-VER-004 | Pintasan keyboard: `A` setujui, `R` revisi, `X` tolak, `J/K` berikutnya/sebelumnya. | S |
| FR-VER-005 | Bulk approve beberapa pendaftaran terpilih. | S |
| FR-VER-006 | Daftar peserta terkonfirmasi: cari, urut abjad/NIM, ekspor CSV. | M |
| FR-VER-007 | **Daftar hadir PDF**: nomor, nama, NIM, prodi, kolom tanda tangan; hanya `confirmed`; ukuran A4, header nama event/tanggal. | M |
| FR-VER-008 | Check-in digital: cari nama/NIM → tombol "Hadir" (mengisi `checked_in_at`). | S |
| FR-VER-009 | Panitia dapat melihat bukti bayar hanya untuk event organisasinya. | M |

### 7.7 Superadmin & moderasi (FR-SA)
| ID | Kebutuhan | Pri |
|---|---|---|
| FR-SA-001 | Dashboard: jumlah user, organisasi, event aktif, pendaftaran, pengajuan menunggu. | M |
| FR-SA-002 | Tinjau pengajuan penyelenggara (FR-ORG-004). | M |
| FR-SA-003 | Daftar event: cari/filter, sembunyikan/tampilkan kembali dengan alasan. | M |
| FR-SA-004 | Daftar pengguna: cari (NIM/email/nama), suspend/aktifkan dengan alasan, lihat akun yang kode prodinya tidak dikenal. | M |
| FR-SA-005 | Daftar organisasi: suspend/aktifkan. | M |
| FR-SA-006 | Master data: fakultas, program studi (kode 3 digit), kategori. | M |
| FR-SA-007 | Log moderasi (siapa, apa, kapan, alasan). | M |
| FR-SA-008 | Koreksi NIM pengguna (dengan alasan; tercatat di log). | M |

### 7.8 Notifikasi (FR-NTF)
| Pemicu | Penerima | Kanal MVP |
|---|---|---|
| Verifikasi email, reset password | User | Email |
| Pendaftaran terkirim (berbayar) | Peserta | Email |
| Pendaftaran terkonfirmasi (gratis/disetujui) | Peserta | Email (berisi tiket + info WA) |
| Diminta revisi / ditolak (+alasan) | Peserta | Email |
| Pengajuan penyelenggara disetujui/ditolak | Pengaju | Email |
| Pendaftaran baru menunggu verifikasi | — | Tidak ada email; badge angka di dashboard (hindari spam) |
| Event dibatalkan | Peserta aktif | Email |
| Event disembunyikan Superadmin | Owner organisasi | Email |
| Pengumuman massal | Peserta terkonfirmasi | Email (S) |

Semua email dikirim lewat queue (database driver) dan memakai bahasa Indonesia.

---

## 8. Aturan bisnis (Business Rules)

| ID | Aturan |
|---|---|
| **BR-01** | NIM valid = tepat 11 karakter digit (`^\d{11}$`), disimpan sebagai string, unik per akun. |
| **BR-02** | Tiga digit pertama NIM = kode program studi; dicocokkan ke `study_programs.code`. Contoh: `415` = Teknik Informatika, `418` = Sistem Informasi. **17 kode awal S1 sudah dikumpulkan tim** (411–419, 423, 431, 432, 441–443, 445, 461; lihat `docs/data-templates/study_programs.csv` dan `06-DB-RULES-AND-EDGE-CASES.md` §H). Kode D3 dan S2/S3 belum diketahui. Kode tak dikenal → `study_program_id = null` + flag tinjauan. |
| **BR-03** | Digit ke-4 dan ke-5 = angkatan (`20` + YY). Contoh `41524010001` → angkatan 2024. Angkatan harus antara 2000 dan tahun berjalan; selain itu NIM ditolak. |
| **BR-04** | **Eligibility.** `public`: semua akun terverifikasi. `umb_only`: hanya `account_type = umb`. `restricted`: hanya `umb` dan lolos **semua** kondisi berikut: (a) jika daftar fakultas **atau** daftar prodi tidak kosong → fakultas pengguna ada di daftar fakultas **ATAU** prodi pengguna ada di daftar prodi (OR); (b) jika `cohort_min`/`cohort_max` terisi → angkatan pengguna dalam rentang (AND). Pengguna tanpa prodi (kode tak dikenal) dianggap tidak lolos event `restricted`. |
| **BR-05** | Pendaftaran hanya bila: event `published`, `hidden_at` kosong, sekarang ≥ `registration_open_at` (default: `published_at`), sekarang < `registration_close_at` (default: `start_at`), dan event belum berakhir. |
| **BR-06** | **Kuota.** Pendaftaran aktif = `pending_verification` + `needs_revision` + `confirmed`. Jika `quota` tidak kosong dan jumlah aktif ≥ kuota → ditolak "Kuota penuh". Pengecekan dilakukan setelah mengunci baris event (`lockForUpdate`) dalam transaksi. |
| **BR-07** | Satu user hanya boleh punya satu baris pendaftaran per event (`unique(event_id, user_id)`). Pendaftaran ulang setelah `cancelled` memakai baris yang sama. |
| **BR-08** | Event berbayar: bukti bayar **wajib** diunggah bersama pendaftaran (gambar JPG/PNG/WebP ≤ 4 MB). Event gratis: tidak ada upload. |
| **BR-09** | **Kode unik.** Jika `use_unique_code`: `amount_due = price + unique_code`. `unique_code` (1–999) **dipesan saat halaman pendaftaran dibuka** (cache, default 120 menit, satu kode per user per event) agar peserta tahu nominal tepat sebelum transfer; tidak boleh sama dengan pendaftaran aktif lain pada event yang sama. Jika pesanan kedaluwarsa/bentrok saat submit → kode baru diberikan. Semua terpakai → tanpa kode (`0`). Gratis → `amount_due = 0`. Kode unik hanya **alat bantu pencocokan**, bukan syarat transfer. |
| **BR-10** | Transisi status pendaftaran hanya yang tercantum pada diagram status di `02-ARCHITECTURE.md` §6.1; transisi lain ditolak. |
| **BR-11** | `rejected` bersifat final untuk event tersebut: user tidak bisa mendaftar ulang (mencegah spam bukti palsu). Untuk bukti kabur gunakan `needs_revision`. |
| **BR-12** | Peserta dapat membatalkan hanya bila event belum dimulai dan status ∈ {pending_verification, needs_revision, confirmed}. Tidak ada refund otomatis; teks pada halaman pembatalan menjelaskan pengembalian dana diurus panitia di luar sistem. Pembatalan melepaskan kuota dan kode unik. |
| **BR-13** | `wa_group_link` dan `online_url` hanya dikirim ke browser untuk pemilik pendaftaran `confirmed`, panitia organisasi, dan Superadmin. Tidak pernah ada di HTML publik, JSON publik, atau email ke non-confirmed. |
| **BR-14** | **Batasan edit event** setelah ada pendaftaran aktif: `quota` tidak boleh < jumlah pendaftaran aktif; `is_paid` dan `price` terkunci; jadwal boleh diubah (peserta diberi tahu lewat email); eligibility boleh diubah tetapi tidak mengeluarkan peserta yang sudah terdaftar. |
| **BR-15** | Event disembunyikan Superadmin: hilang dari katalog, pendaftaran baru ditolak, pendaftar lama tetap tersimpan, panitia melihat banner alasan. Hanya Superadmin yang dapat menampilkannya kembali. |
| **BR-16** | Akun `suspended`: tidak bisa login; sesi aktif dihentikan di request berikutnya; event organisasinya tidak otomatis disembunyikan (keputusan manual Superadmin). |
| **BR-17** | Persetujuan pengajuan (atomik): buat organisasi baru bila perlu, buat `organization_members`, ubah role menjadi `admin`, tulis log, kirim email. |
| **BR-18** | Jika seorang admin dikeluarkan dari organisasi terakhirnya, role kembali ke `user`. |
| **BR-19** | Event berbayar tidak boleh dipublish tanpa minimal salah satu: nomor rekening lengkap atau gambar QRIS. |
| **BR-20** | Event gratis: `price = 0`, field pembayaran dikosongkan, pendaftaran langsung `confirmed`. |
| **BR-21** | `end_at` harus setelah `start_at`; `registration_close_at` ≤ `end_at`; kuota bila diisi ≥ 1. |
| **BR-22** | Hash SHA-256 file bukti disimpan. Jika hash yang sama sudah dipakai pendaftaran lain **di event yang sama**, antrean verifikasi menampilkan tanda peringatan (bukan blokir otomatis). |
| **BR-23** | NIM tidak dapat diubah oleh pengguna. Koreksi hanya oleh Superadmin (FR-SA-008) dan tercatat di log. |
| **BR-24** | Semua waktu disimpan UTC di database dan ditampilkan Asia/Jakarta (WIB). |
| **BR-25** | Slug event dibuat dari judul, unik; bila bentrok ditambah sufiks acak pendek. Slug tidak berubah setelah publish (link yang sudah dibagikan tetap hidup). |
| **BR-26** | Deskripsi event dirender dari Markdown dengan HTML mentah dibuang. |
| **BR-27** | Retensi bukti bayar: file dihapus otomatis `PROOF_RETENTION_DAYS` (default 90) hari setelah event berakhir; baris database tetap, `payment_proof_path` dikosongkan. |
| **BR-28** | Event berstatus `published` tidak boleh kembali ke `draft` bila sudah ada pendaftaran aktif; gunakan pembatalan. |
| **BR-29** | Akun yang belum memverifikasi email lebih dari 7 hari, dan belum punya event/pendaftaran, dihapus otomatis (`users:prune-unverified`) agar NIM tidak "diduduki" akun palsu. |
| **BR-30** | NIM yang sudah dipakai ditolak dengan pesan netral; pemilik asli dapat mengklaim lewat Superadmin yang bisa **merilis NIM** dari akun yang tidak sah (tercatat di log). |
| **BR-31** | Poster **wajib** saat publish event. |

---

## 9. Inventaris halaman

| # | Halaman | Route | Akses | Isi utama | UTS |
|---|---|---|---|---|---|
| 1 | Beranda | `/` | Publik | Hero + pencarian, sorotan, event terbaru | ✔ P4 |
| 2 | Katalog | `/acara` | Publik | Filter + grid | |
| 3 | Detail event | `/e/{slug}` | Publik | Info lengkap + CTA | ✔ P4 |
| 4 | Profil organisasi | `/o/{slug}` | Publik | Profil + event | |
| 5 | Login / Registrasi | `/login`, `/register` | Guest | Form (registrasi dengan NIM) | ✔ P4 |
| 6 | Lupa/reset password, verifikasi email | `/forgot-password`, `/reset-password/{token}`, `/email/verify` | Guest/Auth | | |
| 7 | Daftar event (form) | `/e/{slug}/daftar` | User | Konfirmasi profil, pembayaran, upload bukti | |
| 8 | Tiket Saya | `/tiket` | User | Tab riwayat | ✔ P4 |
| 9 | Detail tiket | `/tiket/{ticket_code}` | Pemilik | Status, link WA, batalkan | |
| 10 | Profil saya | `/profil` | User | Data diri, password | |
| 11 | Ajukan penyelenggara | `/ajukan-penyelenggara` | User | Form + status | |
| 12 | Dashboard panitia | `/panitia` | Admin | Ringkasan organisasi aktif | |
| 13 | Daftar event panitia | `/panitia/acara` | Admin | Tabel event + aksi | |
| 14 | Form event (wizard) | `/panitia/acara/buat`, `/panitia/acara/{id}/ubah` | Admin | 4 langkah | ✔ P4 (salah satu dari 13/14) |
| 15 | Peserta event | `/panitia/acara/{id}/peserta` | Admin | Tabel, ekspor, daftar hadir | |
| 16 | Antrean verifikasi | `/panitia/acara/{id}/verifikasi` | Admin | Dua panel | |
| 17 | Profil organisasi (ubah) | `/panitia/organisasi/{id}/ubah` | Owner | | |
| 18 | Dashboard Superadmin | `/admin` | Superadmin | Statistik | ✔ P4 |
| 19 | Pengajuan penyelenggara | `/admin/pengajuan` | Superadmin | Tinjau | |
| 20 | Event / Pengguna / Organisasi | `/admin/acara`, `/admin/pengguna`, `/admin/organisasi` | Superadmin | Moderasi | |
| 21 | Master data | `/admin/master/{fakultas\|prodi\|kategori}` | Superadmin | CRUD | |
| 22 | Log moderasi | `/admin/log` | Superadmin | | |
| 23 | Halaman error 403/404/419/500, kebijakan privasi, syarat | — | Publik | | |

Enam halaman UTS (P4) yang direkomendasikan: **1, 3, 5, 8, 14 (atau 13), 18** — mencakup tiga role. Konfirmasi dengan instruksi dosen.

---

## 10. Kebutuhan non-fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 Keamanan | Hash password (bcrypt/argon bawaan Laravel), CSRF di semua form, Policy di semua aksi sensitif, rate limit login/daftar/upload, validasi mime asli, bukti bayar di disk privat, `{!! !!}` dilarang untuk konten pengguna, cookie `secure`+`httpOnly`+`SameSite=Lax` di production, header keamanan dasar, `APP_DEBUG=false` di production. Runtime PHP selalu versi yang sudah ditambal (≥ 8.5.12 per 25 Okt 2026) dan dipantau terhadap pengumuman keamanan PHP. |
| NFR-02 Privasi (UU PDP) | Data pribadi: nama, email, NIM, WA, bukti bayar. Hanya panitia event terkait dan Superadmin yang melihat. Persetujuan eksplisit saat mendaftar. Kebijakan privasi tersedia. Retensi bukti (BR-27). Pengguna dapat meminta penghapusan akun lewat Superadmin (anonimisasi, riwayat pendaftaran dipertahankan tanpa PII). |
| NFR-03 Performa | LCP < 2,5 s (4G), tidak ada N+1 pada halaman publik, indeks DB pada kolom filter, gambar poster dibuat versi ter-resize (lebar 240, 600, 800, dan 1200 px, WebP bila memungkinkan), `loading="lazy"`, paginasi 12 item. |
| NFR-04 Aksesibilitas | WCAG 2.2 AA: kontras, fokus terlihat, label form, `alt` poster, navigasi keyboard, `prefers-reduced-motion`. |
| NFR-05 Responsif | Mobile-first (≥ 360 px), diuji juga 768, 1024, 1440. |
| NFR-06 Kompatibilitas | Chrome, Edge, Safari, Firefox dua versi terakhir; Android Chrome & iOS Safari. |
| NFR-07 Lokalisasi | UI Bahasa Indonesia; validasi & email Indonesia; format tanggal "Sab, 14 Nov 2026, 09.00 WIB"; rupiah "Rp 25.000". |
| NFR-08 Keandalan | Transaksi untuk alur pendaftaran/verifikasi; backup database harian di production; queue worker dengan retry; email gagal masuk `failed_jobs`. |
| NFR-09 Observabilitas | Log terstruktur, halaman error informatif tanpa membocorkan detail, Pail untuk dev; (opsional) Sentry/Flare di production. |
| NFR-10 Maintainability | Pint + Larastan level ≥ 6 hijau, cakupan test untuk seluruh BR, dokumentasi sinkron dengan kode. |
| NFR-11 Skalabilitas awal | Target ribuan pengguna, ratusan event/tahun: satu server + MySQL cukup; kuota kritis aman lewat penguncian baris. |

---

## 11. Data pribadi & siapa yang boleh melihat

| Data | Pemilik | Peserta lain | Panitia event | Superadmin | Publik |
|---|---|---|---|---|---|
| Nama | ✔ | – | ✔ (peserta event-nya) | ✔ | – |
| Email | ✔ | – | ✔ | ✔ | – |
| NIM, prodi, angkatan | ✔ | – | ✔ | ✔ | – |
| No. WhatsApp | ✔ | – | ✔ | ✔ | – |
| Bukti bayar | ✔ | – | ✔ | ✔ | – |
| Link grup WA | peserta confirmed | – | ✔ | ✔ | – |

---

## 12. Asumsi, risiko, dan pertanyaan terbuka

### 12.1 Asumsi
- Penyelenggara bersedia memindahkan pendaftaran dari Google Form (perlu pilot dengan satu-dua organisasi, mis. OASE).
- Format NIM berlaku sama untuk seluruh mahasiswa UMB (dikonfirmasi tim).
- Kode prodi selain 415 dan 418 akan dikumpulkan tim dari data resmi sebelum seeding.

### 12.2 Risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Lingkup membengkak | UTS/UAS tidak selesai | Rilis MVP/v1.5/v2, kunci fitur MVP, tolak fitur di luar PRD |
| Skema DB berubah di tengah jalan | Migration berantakan | ERD ditandatangani tiga anggota (rencana 1.3) sebelum migration |
| Tiga orang + banyak agent AI → gaya kode berbeda | Konflik & bug | `AGENTS.md`, branch per tugas, review wajib, Pint/Larastan |
| NIM bisa dipalsukan | Orang luar lolos event khusus UMB | Soft verification + cek KTM di pintu (daftar hadir); email kampus opsional v1.5 |
| Bukti bayar palsu | Kerugian penyelenggara | Hash duplikat, kode unik, verifikasi manual, `rejected` final |
| Data pribadi bocor | Reputasi, hukum | Policy + disk privat + retensi + tes otorisasi |
| Email tidak terkirim | Peserta tidak tahu status | Queue + retry, status selalu terlihat di halaman tiket |
| Izin kampus belum ada | Tidak boleh dipakai resmi | Tanyakan ke kemahasiswaan sebelum rilis publik |

### 12.3 Pertanyaan terbuka [Terbuka]
1. Apakah dosen mengizinkan Fortify (headless) dan Livewire untuk komponen interaktif? (Halaman UTS tetap Blade.)
2. Siapa yang berwenang menyatakan SKP/SKPI sah — apakah cukup label dari penyelenggara?
3. Perlu persetujuan resmi kemahasiswaan UMB sebelum dipakai publik?
4. Hosting production (VPS/Laravel Cloud/shared hosting) dan domain.
5. Kebijakan refund per event: diatur panitia di deskripsi atau fitur khusus?
6. Apakah email kampus akan dipakai sebagai syarat verifikasi tambahan?

---

## 13. Catatan keputusan (Decision Log)

| ID | Keputusan | Sumber |
|---|---|---|
| D-01 | Nama produk **TemuKampus** (bukan EventMate) | Tim |
| D-02 | Penyelenggara adalah organisasi UMB; peserta boleh eksternal bila event publik | Tim |
| D-03 | Pembayaran manual: bukti diunggah bersama pendaftaran, panitia verifikasi | Tim |
| D-04 | **Tidak ada penahanan slot** dengan timer; bukti diunggah saat daftar | Tim |
| D-05 | Verifikasi UMB lewat NIM (format + kode prodi), bukan email kampus (MVP) | Tim |
| D-06 | Event dimiliki **organisasi**, bukan user | Rekomendasi |
| D-07 | Kuota dihitung dari pending + revisi + confirmed; rejected/cancelled melepas slot | Rekomendasi |
| D-08 | Status `needs_revision` ditambahkan | Rekomendasi |
| D-09 | `rejected` final per event | Rekomendasi |
| D-10 | Link browse tanpa login; login diwajibkan saat daftar | Rekomendasi |
| D-11 | Laravel 13.x + Fortify (bukan Breeze, sudah tidak diperbarui) + Blade/Tailwind v4/Alpine; Livewire 4 hanya komponen terpilih | Rekomendasi |
| D-12 | Registrasi ulang di lokasi: daftar hadir cetak (MVP), check-in digital (v1.5) | Rekomendasi |
| D-13 | SKP/SKPI sebagai metadata & filter | Rekomendasi |
| D-14 | Kode unik nominal & hash bukti untuk mempercepat verifikasi | Rekomendasi |
| D-15 | Vibe coding di Antigravity dengan `AGENTS.md` + dokumen spesifikasi sebagai konteks | Tim |
| D-16 | Organisasi resmi (DPM, BEM, HIMA, UKM, UKK) di-seed dari CSV; pengajuan organisasi baru hanya untuk yang belum ada | Rekomendasi |
| D-17 | Mahasiswa Mercu Buana Yogyakarta (UMBY) diperlakukan sebagai peserta eksternal (cakupan UMB = kampus Jakarta) | Rekomendasi |
| D-18 | PHP 8.5 (≥ 8.5.12) dipakai tim | Tim |

---

## 14. Pemetaan ke tugas kuliah

| Tugas | Isi | Sumber di paket dokumen |
|---|---|---|
| P1 | Tema, tujuan, fungsi utama | PRD §1, §4, §7 |
| P2 | Diagram use case | ARCHITECTURE §9 |
| P3 | Diagram database | ARCHITECTURE §5 |
| P4 | Enam halaman Blade + layout utama | PRD §9, DESIGN, PLAN fase 3 |
| P5 | Migration + model | ARCHITECTURE §5, PLAN fase 2 |
| UAS (perkiraan) | Auth/role, alur penyelenggara, event, pendaftaran, verifikasi, moderasi | PLAN fase 4–11 |
