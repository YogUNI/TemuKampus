# Paket Dokumen TemuKampus

Paket ini berisi seluruh spesifikasi untuk membangun **TemuKampus** (platform info & pendaftaran event kampus UMB) dengan Laravel 13, di Laragon, memakai Antigravity.

## Struktur folder
```
temukampus-docs/
├─ README.md                       ← file ini
├─ AGENTS.md                       ← aturan kerja agent (taruh di ROOT repo)
├─ CONTRIBUTING.md                 ← aturan Git: Yoga main, Haikal & Lukman branch + PR
├─ .gitattributes                  ← normalisasi akhir baris (penting untuk hook di Windows)
├─ .github/
│  ├─ pull_request_template.md
│  ├─ CODEOWNERS                   ← ganti @username-yoga
│  └─ workflows/ci.yml.example     ← ubah jadi ci.yml setelah proyek Laravel ada
├─ scripts/
│  ├─ sync.ps1                     ← jalankan setelah git pull (cek PHP, composer, npm, migrate)
│  ├─ fresh.ps1                    ← bangun ulang DB lokal (hanya APP_ENV=local)
│  └─ install-php-laragon.ps1      ← unduh+verifikasi+pasang PHP 8.5.12+ ke Laragon (belum mengganti versi aktif)
├─ .githooks/
│  ├─ pre-push                     ← pagar lokal (opsi repo privat Free)
│  └─ main-pushers.txt             ← email yang boleh push ke main
└─ docs/
   ├─ 00-KONSEP-LENGKAP.md         ← DOKUMEN INDUK (non-teknis → teknis, 33 diagram)
   ├─ 00-KONSEP-LENGKAP.pdf        ← versi PDF untuk dibaca/dibagikan
   ├─ 01-PRD.md
   ├─ 02-ARCHITECTURE.md
   ├─ 03-IMPLEMENTATION-PLAN.md
   ├─ 04-DESIGN.md
   ├─ 05-FEATURE-SPECS-A.md / -B.md
   ├─ 06-DB-RULES-AND-EDGE-CASES.md
   ├─ 07-MESSAGES-AND-EMAILS.md
   ├─ 08-PROGRESS-TRACKER.md
   ├─ 09-DEV-WORKFLOW-DATABASE.md   ← DB lokal per laptop, sinkronisasi, staging, keamanan PHP
   ├─ 11-PROMPT-KICKOFF.md          ← PROMPT siap tempel untuk Antigravity/Hermes (mulai dari sini saat ngoding)
   ├─ 10-KESIAPAN-PRODUKSI-DAN-DATA.md ← data yang harus dikumpulkan, celah, gerbang rilis, pilot
   ├─ data-templates/               ← CSV prodi, fakultas, organisasi, kategori (isi lalu salin ke seeders/data)
   └─ diagrams/
      ├─ src/   (.mmd Mermaid dan .dot Graphviz — sumber, bisa diedit)
      ├─ png/   (gambar resolusi tinggi)
      └─ svg/   (vektor, untuk laporan)
```
Seluruh isi folder ini dapat **disalin ke root repo** proyek Laravel (folder `.github`, `.githooks`, `docs` ikut disalin).

| File | Isi | Untuk siapa |
|---|---|---|
| `docs/00-KONSEP-LENGKAP.md` (+ `.pdf`) | **Mulai dari sini.** Penjelasan lengkap TemuKampus: apa itu, cara kerja, aturan main, use case, alur, status, arsitektur, ERD, keamanan, proses pengembangan, glosarium, 33 diagram | Semua orang |
| `AGENTS.md` | Aturan kerja untuk agent AI (±6.4 rb karakter, di bawah batas 12.000 Antigravity) | Agent |
| `docs/01-PRD.md` | Visi, persona, kebutuhan fungsional (FR), aturan bisnis (BR), NFR, halaman, keputusan | Tim + agent |
| `docs/02-ARCHITECTURE.md` | Stack, ERD (Mermaid) + kamus data, state machine, algoritma, sequence, use case, route, policy, keamanan, test | Tim + agent |
| `docs/03-IMPLEMENTATION-PLAN.md` | Fase 0–13 dengan sub-step, kriteria selesai, prompt Antigravity, troubleshooting Laragon | Tim |
| `docs/04-DESIGN.md` | Design system: warna, tipografi, motif tiket, komponen, wireframe, copy, a11y, token CSS | Frontend + agent |
| `docs/05-FEATURE-SPECS-A.md`, `-B.md` | Spesifikasi **37 fitur** (F-01…F-37): field, validasi, efek database, alur, detail minor, test; berisi **errata PRD** | Semua + agent |
| `docs/06-DB-RULES-AND-EDGE-CASES.md` | Aturan migration, ketentuan tiap tabel, invarian, spesifikasi seeder, **52 kasus tepi**, retensi data, rencana indeks | Backend + QA |
| `docs/07-MESSAGES-AND-EMAILS.md` | Semua teks yang dilihat pengguna: galat, toast, dialog, empty state, 14 email, label enum | Frontend + agent |
| `docs/08-PROGRESS-TRACKER.md` | Papan kerja semua sub-step (fase 0–13) + checklist "hal minor" | Tim |
| `docs/09-DEV-WORKFLOW-DATABASE.md` + `scripts/` | Cara menyamakan database antar laptop (migration + seeder), aturan emas DB, kapan pakai DB cloud, catatan keamanan PHP | Tim + agent |
| `docs/11-PROMPT-KICKOFF.md` | **Prompt siap tempel** untuk memulai dengan Antigravity/Hermes (Fase 0), prompt per sub-step, prompt reviewer, pengaturan keamanan agent | Yoga + agent |
| `docs/10-KESIAPAN-PRODUKSI-DAN-DATA.md` + `docs/data-templates/` | **Apa yang masih perlu dikumpulkan dan diputuskan** sebelum dipakai mahasiswa lain: kode prodi, daftar ormawa, legal/privasi, izin kampus, operasional, UAT, pilot, serah terima | Yoga + tim |
| `CONTRIBUTING.md` | Alur Git: Yoga boleh push ke `main`; Haikal & Lukman branch per jobdesk + PR; proteksi branch; template PR; CODEOWNERS | Tim + agent |

## Cara memakai (ringkas)
1. Ikuti **Fase 0** di `03-IMPLEMENTATION-PLAN.md` untuk menyiapkan Laragon + proyek Laravel 13.
1b. **Agent yang didukung:** `AGENTS.md` di root repo dibaca otomatis oleh **Antigravity** dan oleh **Hermes Agent** (Hermes memuat satu file konteks per sesi dengan urutan `.hermes.md`, `AGENTS.md`, `CLAUDE.md`, `.cursorrules`; jadi **jangan** membuat `.hermes.md` yang menimpa `AGENTS.md`). Jalankan agent dari **root repo**. Dokumen di `docs/` dibaca agent sesuai instruksi di `AGENTS.md` dan prompt sesi.
2. Salin `AGENTS.md`, `CONTRIBUTING.md`, dan folder `docs/` ke repo; buat `.github/pull_request_template.md` dan `.github/CODEOWNERS` (isi ada di `CONTRIBUTING.md`); commit; atur proteksi `main`.
3. Kerjakan **Fase 1** (dokumen UTS: P1 tema, P2 use case, P3 ERD) dan **bekukan ERD** bertiga.
4. Untuk setiap sub-step, buka sesi Antigravity dan tempel **Prompt pembuka sesi** (Lampiran A di plan) dengan nomor sub-step.
5. Review diff, jalankan fitur di browser, pastikan `pint`, `phpstan`, `php artisan test` hijau, lalu merge lewat PR.

## Yang perlu dikonfirmasi sebelum/saat jalan
- Dosen: boleh Fortify (headless) dan Livewire untuk komponen interaktif? (Halaman UTS tetap Blade.) Enam halaman P4 yang dipilih?
- Daftar kode program studi UMB selain `415` dan `418` (untuk `StudyProgramSeeder`).
- Izin/dukungan kemahasiswaan sebelum rilis publik; kebijakan SKP/SKPI.
- Logo final → sesuaikan token warna di `04-DESIGN.md` §13 bila berubah.

## Catatan versi
Versi teknologi dicek pada 25 Oktober 2026: Laravel 13 (rilis 17 Maret 2026, PHP 8.3–8.5; **tim memakai PHP 8.5.12+** karena patch celah kritis 21 Okt 2026), Tailwind CSS v4, Livewire 4, **Pest 5** (diverifikasi ulang 28 Okt 2026: stabil 5.3.4, butuh PHP 8.4+; skeleton Laravel 13 belum membawanya). Selalu verifikasi API di dokumentasi resmi (atau lewat Laravel Boost) sebelum dipakai; jangan mengandalkan ingatan agent.
