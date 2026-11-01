# TemuKampus — Progress Tracker

Papan kerja tunggal dari **awal sampai akhir**. Setiap baris = satu sub-step di `03-IMPLEMENTATION-PLAN.md` (nomor sama) dan rujukan fitur di `05-FEATURE-SPECS-*.md` (F-xx).

**Cara pakai:** ganti `[ ]` menjadi `[~]` (sedang dikerjakan) atau `[x]` (selesai & ter-merge). Isi *Pemilik* (Y = Yoga, H = Haikal, L = Lukman), *Branch*, dan *PR*. Update tracker **di PR yang sama** dengan pekerjaannya. Yoga merapikan tracker saat merge.

**Kolom Branch:** `feat/<pemilik>/<nomor>-<slug>` (lihat `CONTRIBUTING.md`). Contoh: `feat/haikal/2-2c-events-migration`.

Legenda prioritas: **M** MVP · **S** v1.5 · **C** v2. Titik **UTS** ditandai 🏁.

---

## Fase 0 — Setup 🏁
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [ ] | 0.1 | Laragon, **PHP 8.5.12+ (build TS bila Apache)**, ekstensi, `php.ini`, DB `temukampus` + `temukampus_test`, PATH di semua laptop | Plan 0.1 | semua | – | – |
| [ ] | 0.2 | Buat proyek Laravel 13, `php artisan about` | Plan 0.2 | Y | `main` | – |
| [ ] | 0.3 | `.env`, DB, locale `id`, zona waktu | Arch §16 | Y | `main` | – |
| [ ] | 0.4 | Git init, GitHub, undang H & L, proteksi `main` (Ruleset/hook) | CONTRIBUTING §6 | Y | `main` | – |
| [x] | 0.5 | Paket dev (Boost, Larastan, Debugbar), Pest | Plan 0.5 | Y | `main` | – |
| [x] | 0.6 | Laravel Boost + MCP Antigravity (opsional) | Plan 0.6 | Y | `main` | – |
| [x] | 0.7 | Masukkan `AGENTS.md`, `docs/`, `CONTRIBUTING.md`, template PR, CODEOWNERS | Plan 0.7 | Y | `main` | – |
| [x] | 0.8 | Baseline frontend: Vite, Tailwind v4, Alpine, font | Plan 0.8 | Y | `main` | – |
| [x] | 0.9 | Pint, Larastan, Pest contoh, (opsional) GitHub Actions | Plan 0.9 | Y | `main` | – |
| [ ] | 0.10 | Semua anggota `git pull` & bisa menjalankan proyek | – | semua | – | – |
| [x] | 0.11 | Pasang `scripts/sync.ps1` & `fresh.ps1`; buat DB `temukampus_test`; atur `phpunit.xml`; `DB::prohibitDestructiveCommands` | DevWorkflow §4,6 | Y | `main` | – |

## Fase 1 — Dokumen UTS (P1–P3) 🏁
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [ ] | 1.1 | P1 Tema, tujuan, fungsi utama | PRD §1,4,7 | | `docs/<x>/p1-tema` | |
| [ ] | 1.2 | P2 Diagram use case | Arch §9 | | `docs/<x>/p2-usecase` | |
| [x] | 1.3 | P3 ERD final + **sign-off bertiga** + tag `erd-v1` | Arch §5, DB-Rules | Y | `main` | tag `erd-v1` |
| [ ] | 1.4 | Kerangka laporan | – | | `docs/<x>/laporan` | |

## Fase 2 — Fondasi data & UI (P5) 🏁
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 2.1 | Enum + `label()` + transisi status | Arch §3,6; Msg §7 | Y | `main` | – |
| [x] | 2.2a | Migration referensi (faculties, study_programs, categories) | Arch §5.2 | Y | `main` | – |
| [x] | 2.2b | Migration users (ubah), organizations, members, applications | Arch §5.2 | Y | `main` | – |
| [x] | 2.2c | Migration events + pivot + form fields | Arch §5.2 | Y | `main` | – |
| [x] | 2.2d | Migration registrations + status logs + moderation logs | Arch §5.2 | Y | `main` | – |
| [x] | 2.3 | Model: relasi, casts, fillable, scope | Arch §4 | Y | `main` | – |
| [x] | 2.4 | Factory + state | DB-Rules D | Y | `main` | – |
| [x] | 2.5 | Seeder referensi + superadmin + demo | DB-Rules D | Y | `main` | – |
| [x] | 2.6 | Konfigurasi aplikasi (strict, disk `proofs`, config temukampus) | Arch §16 | Y | `main` | – |
| [x] | 2.7 | Bahasa Indonesia (validasi, auth, domain) | Msg §1–3 | Y | `main` | – |
| [x] | 2.8 | Design token + komponen dasar + `/_dev/komponen` | Design §13,7 | Y | `main` | – |
| [x] | 2.9 | `migrate:fresh --seed` hijau + test relasi | – | Y | `main` | – |

## Fase 3 — Enam halaman UTS (P4) 🏁
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 3.1 | Layout app/panel/auth + navigasi + tab bar mobile | Design §5 | Y | `main` | – |
| [x] | 3.2 | Komponen halaman (event-card, ticket, stepper, table, tabs) | Design §7 | Y | `main` | – |
| [x] | 3.3a | Beranda | F-15, Design 6.1 | Y | `main` | – |
| [x] | 3.3b | Detail event | F-17, Design 6.2 | Y | `main` | – |
| [x] | 3.3c | Login & Registrasi (tampilan) | F-01, F-02 | Y | `main` | – |
| [x] | 3.3d | Tiket Saya | F-21 | Y | `main` | – |
| [x] | 3.3e | Form event panitia (wizard) **atau** daftar event | F-10 / F-24 | Y | `main` | – |
| [x] | 3.3f | Dashboard Superadmin | F-29, Design 6.7 | Y | `main` | – |
| [x] | 3.4 | QA responsif & aksesibilitas + screenshot laporan | Design §11 | Y | `main` | – |
| [x] | 3.5 | Checklist kumpul UTS + tag `v0.1-uts` + konfirmasi 6 halaman ke dosen | Plan 3.5 | Y | `main` | tag `v0.1-uts` |

## Fase 4 — Autentikasi & profil
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 4.1 | Fortify + hapus migration 2FA + `MustVerifyEmail` | Arch §4.4 | Y | `main` | – |
| [x] | 4.2 | Hubungkan view Blade ke Fortify | – | Y | `main` | – |
| [x] | 4.3a | `Nim` parser + unit test | Arch §7.1 | Y | `main` | – |
| [x] | 4.3b | `CreateNewUser` (NIM, prodi, angkatan, E.164 phone) | F-01 | Y | `main` | – |
| [x] | 4.3c | UI toggle jenis akun + pratinjau prodi | F-01 | Y | `main` | – |
| [x] | 4.3d | Test registrasi lengkap + E-01..E-06 | DB-Rules E | Y | `main` | – |
| [x] | 4.4 | Verifikasi email + banner + middleware | F-03 | Y | `main` | – |
| [x] | 4.5 | Suspended: login block + middleware `active` | F-02, F-06 | Y | `main` | – |
| [x] | 4.6 | Profil + kelengkapan profil | F-05 | Y | `main` | – |
| [x] | 4.7 | Middleware role/active/profile.complete | Arch §4.3 | Y | `main` | – |
| [x] | 4.8 | Rate limiter bernama | Arch §13 | Y | `main` | – |
| [x] | 4.9 | Redirect `intended` + reset password | F-04 | Y | `main` | – |
| [x] | 4.10 | Command `users:prune-unverified` | F-35, BR-29 | Y | `main` | – |

## Fase 5 — Alur penyelenggara
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 5.1 | Form pengajuan + kartu status | F-07 | Y | main | – |
| [x] | 5.2 | `SubmitOrganizerApplication` (lock, satu pending) | F-07 | Y | main | – |
| [x] | 5.3 | Review Superadmin + Approve/Reject | F-08, Arch §7.6 | Y | main | – |
| [x] | 5.4 | Organisasi publik + edit owner + logo | F-09 | Y | main | – |
| [x] | 5.5 | Org switcher | F-09 | Y | main | – |
| [x] | 5.6 | Email M10/M11 + test alur penuh | Msg §4 | Y | main | – |

## Fase 6 — Manajemen event
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 6.1 | `EventPolicy` + test IDOR | Arch §11 | Y | main | – |
| [x] | 6.2 | Wizard UI 4 langkah (Alpine) | F-10 | Y | main | – |
| [x] | 6.3 | `CreateEvent`/`UpdateEvent` + FormRequest | F-10, BR-14 | Y | main | – |
| [x] | 6.4 | Poster: validasi, proses, varian | F-11 | Y | main | – |
| [x] | 6.5 | Eligibility builder + `EligibilitySummary` | F-12 | Y | main | – |
| [x] | 6.6 | Pengaturan pembayaran + pratinjau | F-13 | Y | main | – |
| [x] | 6.7 | Pratinjau, publish, batal publikasi, batalkan, hapus | F-14 | Y | main | – |
| [x] | 6.8 | Dashboard & daftar event panitia | F-24 | Y | main | – |
| [x] | 6.9 | Test aturan event (BR-14, 19–21, 25, 26, 31) | – | Y | main | – |

## Fase 7 — Katalog & detail
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 7.1 | Scope query (`visible`, `upcoming`, `search`, `eligibleFor`) | Arch §4.2 | Y | main | – |
| [x] | 7.2 | Beranda (data nyata + cache) | F-15 | Y | main | – |
| [x] | 7.3 | `/acara` filter + URL state | F-16 | Y | main | – |
| [x] | 7.4 | `x-event-card` lengkap (badge, kuota) | Design §7 | Y | main | – |
| [x] | 7.5a | `RegistrationGate` service | F-17 | Y | main | – |
| [x] | 7.5b | Panel CTA | F-17 | H | feat/haikal/7-5b-cta-panel | #1 |
| [x] | 7.5c | 11 test state CTA | F-17 | L | feat/lukman/7-5c-cta-tests | #2 |
| [x] | 7.6 | Share, OG, JSON-LD, ICS | F-18 | L | feat/lukman/7-6-share-og-ics | #2 |
| [x] | 7.7 | Halaman organisasi (event & arsip) | F-09 | L | feat/lukman/7-7-organization-page | #2 |
| [x] | 7.8 | Livewire `CatalogFilters` (S, setelah restu dosen) | – | L | feat/lukman/7-8-livewire-catalog-filters | #2 |
| [x] | 7.9 | Cek performa (≤ query target) | DB-Rules G | L | feat/lukman/7-9-performance-query-checks | #2 |

## Fase 8 — Pendaftaran inti
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 8.1a | `EligibilityChecker` + test data-driven | Arch §7.2 | Y | main | – |
| [x] | 8.1b | `UniqueCodeGenerator` (reserve/claim/release) | Arch §7.3 | Y | main | – |
| [x] | 8.1c | `ProofStorage` + `TicketCode` | Arch §12 | Y | main | – |
| [x] | 8.2a | `RegisterToEvent`: transaksi + lock + guard | Arch §7.4 | Y | main | – |
| [x] | 8.2b | Eligibility + duplikat/daftar ulang | BR-07, 11 | Y | main | – |
| [x] | 8.2c | Kuota setelah lock | BR-06 | Y | main | – |
| [x] | 8.2d | Cabang berbayar/gratis + kode unik + log | BR-08, 09 | Y | main | – |
| [x] | 8.2e | Pembersihan file + notifikasi afterCommit | – | Y | main | – |
| [x] | 8.2f | Test konkurensi kuota terakhir | I2 | Y | main | – |
| [x] | 8.3 | Halaman pendaftaran (nominal, rekening/QRIS, dropzone) | F-19 | Y | main | – |
| [x] | 8.4 | Halaman tiket (stepper, stempel, WA) | F-20 | Y | main | – |
| [x] | 8.5 | Tiket Saya (data nyata) | F-21 | Y | main | – |
| [x] | 8.6 | `CancelRegistration` | F-22 | Y | main | – |
| [x] | 8.7 | `ResubmitProof` | F-23 | Y | main | – |
| [x] | 8.8 | Notifikasi M3, M4, M7 | Msg §4 | Y | main | – |
| [x] | 8.9 | Test lengkap area pendaftaran | Arch §14 | Y | main | – |

## Fase 9 — Verifikasi & daftar hadir
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 9.1 | Tabel peserta + filter | F-25 | Y | main | – |
| [x] | 9.2 | Route bukti terotorisasi | Arch §12 | Y | main | – |
| [x] | 9.3 | Antrean verifikasi (Blade) | F-26 | Y | main | – |
| [x] | 9.4 | Approve / Revisi / Tolak + log + email | Arch §7.5 | Y | main | – |
| [x] | 9.5 | Petunjuk duplikat & nominal | BR-22 | Y | main | – |
| [x] | 9.6 | Ekspor CSV aman | F-25 | Y | main | – |
| [x] | 9.7 | Daftar hadir PDF | F-27 | Y | main | – |
| [x] | 9.8 | (S) Check-in digital, bulk approve, Livewire queue | F-28 | Y | main | – |
| [x] | 9.9 | Test verifikasi & otorisasi lintas organisasi | – | Y | main | – |

## Fase 10 — Superadmin & moderasi
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [x] | 10.1 | Dashboard Superadmin (data nyata) | F-29 | Y | main | – |
| [x] | 10.2 | Moderasi event (hide/unhide) | F-30 | Y | main | – |
| [x] | 10.3 | Pengguna: suspend, koreksi/rilis NIM | F-31 | Y | main | – |
| [x] | 10.4 | Organisasi: suspend | – | Y | main | – |
| [x] | 10.5 | Master data CRUD + aturan hapus | F-32 | Y | main | – |
| [x] | 10.6 | Log moderasi | F-33 | Y | main | – |
| [x] | 10.7 | Test moderasi (BR-15, 16) | – | Y | main | – |

## Fase 11 — Notifikasi & email
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [ ] | 11.1 | Tema email + logo | Design §9 | | | |
| [ ] | 11.2 | Semua notifikasi M1–M13 | Msg §4 | | | |
| [ ] | 11.3 | Retry/failed jobs + `queue:prune-failed` | F-34 | | | |
| [ ] | 11.4 | Uji kirim ke SMTP nyata | – | | | |
| [ ] | 11.5 | (S) Notifikasi in-app + pengumuman massal (M14) | – | | | |

## Fase 12 — Hardening & kualitas
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [ ] | 12.1 | Audit keamanan + uji IDOR manual | Arch §13 | | | |
| [ ] | 12.2 | Audit aksesibilitas | Design §11 | | | |
| [ ] | 12.3 | Performa (Lighthouse ≥ 90 mobile) | Arch §15 | | | |
| [ ] | 12.4 | Halaman error, privasi, syarat, bantuan, robots/sitemap | F-36 | | | |
| [ ] | 12.5 | Demo seeder lengkap | DB-Rules D | | | |
| [ ] | 12.6 | `proofs:purge` + jadwal + test | F-35 | | | |
| [ ] | 12.7 | Uji beban pendaftaran paralel | I2 | | | |
| [ ] | 12.8 | README, panduan panitia & superadmin | – | | | |
| [ ] | 12.9 | Telusuri seluruh E-01..E-52 (centang yang teruji) | DB-Rules E | | | |

## Fase 13 — Deploy & pilot
| ✔ | ID | Sub-step | Rujukan | Pemilik | Branch | PR |
|---|---|---|---|---|---|---|
| [ ] | 13.1 | Hosting + domain + HTTPS | Arch §17 | | | |
| [ ] | 13.2 | `.env` production, SMTP, backup | – | | | |
| [ ] | 13.3 | Queue worker + cron scheduler | Arch §16.3 | | | |
| [ ] | 13.4 | Rilis (migrate --force, optimize, storage:link, seed ref) | Plan 13.4 | | | |
| [ ] | 13.5 | Uji asap J1–J5 | PRD §6 | | | |
| [ ] | 13.6 | Pilot 1 event nyata + Google Form cadangan | – | | | |
| [ ] | 13.7 | Izin kemahasiswaan + sosialisasi | PRD §12.3 | | | |

---

## Paralel — Data & kesiapan produksi (lihat `10-KESIAPAN-PRODUKSI-DAN-DATA.md`)
| ✔ | ID | Tugas | Rujukan | Pemilik | Target | Catatan |
|---|---|---|---|---|---|---|
| [~] | D-01 | Kumpulkan **kode prodi** (3 digit) semua prodi + jenjang (P0) | Doc10 §1 | Y | Sebelum 2.5 | **17 prodi S1 selesai.** Sisa: D3 (Akuntansi, Manajemen), S2, S3 |
| [x] | D-02 | Verifikasi daftar fakultas + singkatan (P0) | Doc10 §1 | Y | Sebelum 2.5 | 6 fakultas terisi |
| [~] | D-03 | Kumpulkan daftar ormawa resmi: DPM, BEM, HIMA, UKM, UKK (P1) | Doc10 §1 | Y | Sebelum pilot | 47 terisi; cek 6 baris `verified=no`, BEM/DPM universitas, Instagram resmi |
| [ ] | D-04 | Tanyakan aturan SKP/SKPI resmi (P1) | G-08 | | Sebelum Fase 6 | |
| [ ] | D-05 | Konfirmasi digit 6–11 NIM (P2) | Doc10 §1 | | Opsional | |
| [ ] | D-06 | Isi tanggal tenggat UTS/UAS dosen ke dokumen | G-32 | | Sekarang | |
| [ ] | D-07 | Kumpulkan angka beban: jumlah mahasiswa aktif, kuota event terbesar | G-29 | | Sebelum Fase 12 | |
| [ ] | D-08 | Draf Kebijakan Privasi + Syarat (Lampiran A) | G-01 | | Sebelum Gate 3 | |
| [ ] | D-09 | Tetapkan pengendali data + email resmi + kanal bantuan | G-02, G-11 | | Sebelum Gate 3 | |
| [ ] | D-10 | Pedoman Penyelenggara 1 halaman (Lampiran B) | G-03 | | Sebelum Gate 3 | |
| [ ] | D-11 | Audiensi kemahasiswaan + izin nama/logo + domain | G-06, G-07 | | Sebelum Gate 3 | |
| [ ] | D-12 | Libatkan 2–3 pengurus ormawa (wawancara 20 menit) | G-09 | | Sebelum Fase 6 | |
| [ ] | D-13 | UAT 5 mahasiswa + 3 panitia | Doc10 §5 | | Gate 3 | |
| [ ] | D-14 | Siapkan 3–5 event nyata untuk katalog awal | G-34 | | Gate 4 | |
| [ ] | D-15 | Superadmin kedua + dokumen serah terima | G-10 | | Gate 4 | |
| [ ] | D-16 | Fitur "Laporkan event/akun" (v1.5) | G-04 | | Gate 4 | |
| [ ] | D-17 | Logo final + favicon + OG default | G-33 | | Sebelum Fase 11 | |

## Daftar periksa "hal minor yang sering terlewat" (gunakan di setiap PR UI/fitur)
**Data & aturan**
- [ ] Validasi di **server** (bukan hanya klien); pesan dari `lang/id`.
- [ ] Policy/otorisasi untuk setiap aksi; test akses terlarang.
- [ ] Transaksi untuk aksi multi-tabel; log transisi dicatat.
- [ ] Input dinormalisasi (trim, lowercase email, NIM tanpa spasi, nomor WA E.164).
- [ ] Tidak ada magic string (enum/konstanta).
- [ ] Field sensitif tidak keluar ke HTML/JSON publik (NIM, WA, link grup, bukti).

**UI & UX**
- [ ] State: loading, kosong, galat, sukses, disabled; tombol dengan label loading.
- [ ] Cegah submit ganda; PRG (redirect setelah POST).
- [ ] Fokus keyboard terlihat; label form; `aria-describedby` galat; target ≥ 44 px.
- [ ] 360 px & 1440 px; teks panjang tidak merusak layout (clamp/wrap).
- [ ] Format: tanggal WIB, rupiah "Rp 25.000", angka tabular.
- [ ] Teks sesuai `07-MESSAGES-AND-EMAILS.md`; tidak ada teks baru tanpa masuk katalog.
- [ ] Daftar periksa anti-slop `04-DESIGN.md` §12.

**Operasional**
- [ ] Migration baru (bukan edit lama); `down()` benar; `migrate:fresh --seed` hijau.
- [ ] Tidak ada N+1 (Debugbar) pada halaman yang disentuh.
- [ ] File upload: mime asli, ukuran, nama acak, disk benar, file lama dibersihkan.
- [ ] Email lewat queue + `afterCommit`.
- [ ] `.env.example` diperbarui bila ada variabel baru.
- [ ] Dokumen & tracker diperbarui.

## Ritme tim (usulan)
- **Senin:** 15 menit sinkron — pilih sub-step minggu ini, bagi pemilik, cek konflik migration.
- **Harian:** tarik `main` sebelum mulai; push branch kecil; PR sebelum tidur.
- **Jumat:** Yoga merge PR yang siap, tag bila perlu, jalankan `migrate:fresh --seed` + test + build di `main`.
- **Sebelum kumpul UTS/UAS:** bekukan fitur 2 hari sebelumnya; hanya perbaikan bug.
