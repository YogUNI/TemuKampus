# TemuKampus — Prompt Kickoff untuk Agent (Antigravity / Hermes)

Berisi: (A) persiapan manual sebelum membuka agent, (B) **Prompt A — Bootstrap Fase 0.1–0.4**, (C) **Prompt B — lanjutan Fase 0.5–0.10**, (D) **Prompt C — pembuka sesi tiap sub-step**, (E) prompt peninjau kode, (F) pengaturan keamanan agent, (G) hal yang diperiksa manusia setelah tiap langkah.

> Semua prompt ditulis dalam Bahasa Indonesia; `AGENTS.md` (Inggris) tetap menjadi aturan tetap. Agent yang didukung: Antigravity dan Hermes Agent (keduanya memuat `AGENTS.md` dari root proyek).

---

## A. Persiapan manual (±5 menit, lakukan sendiri)

1. Ekstrak `temukampus-docs.zip` ke **`C:\dev\temukampus-docs`** (di luar `C:\laragon\www` supaya Laragon tidak membuat virtual host untuk folder dokumen).
2. Buka **Laragon** → tutup popup *License Key* (Close) → **Start All** (Apache, MySQL, Mailpit).
3. Buka **Terminal** Laragon, cek: `php -v`, `composer -V`, `node -v`, `git --version`. Catat hasilnya (kalau PHP < 8.5.12, Prompt A akan menanganinya).
4. Buka agent (Antigravity atau Hermes) dengan **workspace/direktori kerja = `C:\dev\temukampus-docs`**. Pada tahap ini proyek Laravel belum ada, jadi folder dokumen dulu yang dibuka. Setelah proyek dibuat (Prompt A), kamu akan membuka ulang agent di `C:\laragon\www\temukampus`.
5. Atur izin agent (bagian F): **minta persetujuan sebelum menjalankan perintah terminal**.

---

## B. Prompt A — Bootstrap Fase 0.1 sampai 0.4 (tempel ke agent)

```text
PERAN
Kamu engineer Laravel senior sekaligus pemandu setup lingkungan lokal Windows + Laragon. Saya Yoga, maintainer proyek TemuKampus. Kita mulai FASE 0 (setup). Bekerja pelan: SATU sub-step per giliran, dan berhenti menunggu konfirmasi saya di akhir tiap sub-step.

KONTEKS
Paket dokumen proyek ada di C:\dev\temukampus-docs. Baca berurutan:
1) README.md  2) AGENTS.md  3) CONTRIBUTING.md
4) docs\03-IMPLEMENTATION-PLAN.md (bagian 0 dan Fase 0)
5) docs\09-DEV-WORKFLOW-DATABASE.md
6) docs\02-ARCHITECTURE.md (§1, §2, §16)
Setelah membaca, tulis ringkasan 10 baris tentang yang kamu pahami + daftar hal yang kamu ragukan. Jangan menjalankan perintah apa pun sebelum saya bilang lanjut.

LINGKUNGAN
Windows + Laragon (bukan XAMPP) di C:\laragon. Proyek akan berada di C:\laragon\www\temukampus → http://temukampus.test. Terminal: PowerShell. Web server Laragon: Apache (build PHP Thread Safe/TS). MySQL Laragon: root tanpa password (hanya dev).
Target teknologi: PHP 8.5.12 atau lebih baru (patch celah kritis 21 Okt 2026), Laravel 13.x, MySQL 8, Node LTS 22+.

ATURAN KERAS
- Verifikasi setiap perintah/versi/API dengan dokumentasi resmi (atau Laravel Boost bila sudah ada). Jangan menebak dari ingatan.
- Sebelum setiap perintah yang MENGUBAH sesuatu (instal, unduh, buat/hapus folder, ubah file di luar folder proyek, git), tampilkan perintahnya dan alasannya, lalu TUNGGU persetujuan saya. Perintah baca-saja (php -v, dir, git status, dsb.) boleh langsung.
- Unduh hanya dari sumber resmi lewat HTTPS dan verifikasi SHA256. Jangan menjalankan installer/skrip dari sumber lain. Jangan menonaktifkan antivirus/firewall. Jangan mengubah PATH, registry, atau file konfigurasi Laragon. Jangan memakai hak Administrator kecuali saya minta.
- Pemilihan versi PHP aktif di menu Laragon saya lakukan MANUAL.
- Jangan git push. Boleh commit lokal di main untuk Fase 0 (saya maintainer), dengan pesan konvensional (chore: ...).
- Jangan membuat fitur atau mengubah aturan bisnis. Fase ini hanya setup.
- Jika ada ketidaksesuaian antara dokumen dan kenyataan (versi, perintah, menu), hentikan dan laporkan; jangan mengubah dokumen diam-diam.

TUGAS (satu per satu, berhenti di tiap akhir)
0.1 Cek lingkungan (baca-saja): php -v (versi + build TS/NTS), php -m (ekstensi), composer -V, node -v, npm -v, git --version, mysql --version, apakah folder C:\laragon\bin\php berisi versi 8.5.x.
    Jika PHP < 8.5.12 atau ekstensi kurang: jelaskan, lalu usulkan menjalankan scripts\install-php-laragon.ps1 -Version <8.5.x terbaru> -Build TS -DryRun dari C:\dev\temukampus-docs. Setelah saya setuju, jalankan versi sebenarnya (hash SHA256 wajib cocok; jika sha256sum.txt tidak bisa diambil, cari hash resmi di windows.php.net/download dan tunjukkan ke saya sebelum memakai -ExpectedSha256). Lalu minta saya memilih PHP baru di Menu Laragon > PHP > Version dan me-reload Apache. Setelah saya konfirmasi, verifikasi php -v >= 8.5.12 dan php -m memuat curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip, sodium.
0.2 Buat proyek Laravel 13 di C:\laragon\www\temukampus dengan composer create-project laravel/laravel temukampus (tanpa starter kit). Pastikan php artisan about menunjukkan Laravel 13.x dan PHP 8.5.12+. Pasang Pest sesuai dokumentasi Pest terbaru bila belum ada.
0.3 Konfigurasi: buat database temukampus dan temukampus_test (utf8mb4_unicode_ci) lewat mysql CLI; atur .env (DB MySQL 127.0.0.1:3306 root kosong, APP_URL=http://temukampus.test, APP_LOCALE=id, APP_FALLBACK_LOCALE=en, APP_FAKER_LOCALE=id_ID, SESSION_DRIVER=database, QUEUE_CONNECTION=database, CACHE_STORE=database, MAIL_MAILER=smtp, MAIL_HOST=127.0.0.1, MAIL_PORT=1025); zona waktu Asia/Jakarta (config/app.php atau APP_TIMEZONE bila didukung - verifikasi); arahkan phpunit.xml ke DB temukampus_test; jalankan php artisan migrate; salin .env ke .env.example tanpa rahasia. Buka http://temukampus.test dan laporkan hasilnya.
0.4 Salin paket ke proyek TANPA menimpa file Laravel: AGENTS.md, CONTRIBUTING.md, scripts\, docs\, .github\, .githooks\ ke root proyek. GABUNGKAN (jangan timpa) .gitattributes milik Laravel dengan isi .gitattributes paket. README.md Laravel jangan ditimpa: salin README paket menjadi docs\PAKET-README.md. Lalu git init, commit awal, dan tampilkan git status. Saya sendiri yang menambah remote GitHub dan push.

FORMAT LAPORAN tiap sub-step
(1) Yang dilakukan  (2) Perintah + keluaran ringkas  (3) Cara saya memverifikasi manual  (4) Risiko/ketidakpastian  (5) Langkah berikutnya (tunggu "lanjut").
Mulai dengan membaca dokumen dan kirim ringkasan + daftar keraguanmu.
```

---

## C. Prompt B — Lanjutan Fase 0.5 sampai 0.10 (setelah proyek ada; buka agent di `C:\laragon\www\temukampus`)

```text
Kita lanjut FASE 0 untuk proyek TemuKampus (direktori kerja: C:\laragon\www\temukampus). Baca AGENTS.md lalu docs\03-IMPLEMENTATION-PLAN.md bagian Fase 0 dan docs\09-DEV-WORKFLOW-DATABASE.md. Aturan keras sama seperti sebelumnya: verifikasi API/versi dari dokumentasi resmi, minta persetujuan sebelum perintah yang mengubah sesuatu, jangan git push, satu sub-step per giliran, laporkan dalam format (1) yang dilakukan (2) perintah+keluaran (3) cara verifikasi manual (4) risiko (5) langkah berikutnya.

Kerjakan berurutan:
0.5 Paket dev: laravel/boost, larastan/larastan, barryvdh/laravel-debugbar (--dev). Pest sudah ada. Jangan menambah paket lain.
0.6 Laravel Boost: jalankan boost:install sesuai dokumentasi; jangan menimpa AGENTS.md yang ada (gabungkan; hasil akhir harus < 12.000 karakter - tunjukkan hitungan karakter). Integrasi MCP ke agent bersifat opsional; jika error, lewati dan laporkan.
0.8 Frontend baseline: npm install; pasang alpinejs dan font self-host (@fontsource-variable/bricolage-grotesque dan @fontsource-variable/plus-jakarta-sans; jika nama paket berbeda, cari padanan dan tanya saya); inisialisasi Alpine di resources/js/app.js; resources/css/app.css memakai @import "tailwindcss" + font (token desain diisi nanti di sub-step 2.8). Pastikan npm run build sukses.
0.9 Gerbang kualitas: pint.json (preset laravel), phpstan.neon (larastan, paths app, level 6), satu Pest feature test GET / = 200 dengan DB test. Jalankan vendor\bin\pint --test, vendor\bin\phpstan analyse, php artisan test. Tambahkan skrip composer sesuai dokumentasi bila perlu. Siapkan .github\workflows\ci.yml dari ci.yml.example (ganti nama) HANYA jika saya setuju.
0.11 Dev workflow: pastikan scripts\sync.ps1 dan scripts\fresh.ps1 ada dan berjalan; tambahkan DB::prohibitDestructiveCommands(app()->isProduction()) di AppServiceProvider setelah memverifikasi API-nya di dokumentasi Laravel 13; atur composer.json "require": {"php": "^8.5"} bila composer validate mengizinkan.
Akhiri dengan daftar centang 0.1-0.11 mana yang selesai dan apa yang masih perlu tindakan saya.
```

---

## D. Prompt C — Pembuka sesi untuk SETIAP sub-step berikutnya

(Fase 1 dst. Buka agent di root proyek, **di branch sub-step**: `git switch -c feat/<nama>/<nomor>-<slug>`.)

```text
Kamu engineer Laravel senior di proyek TemuKampus. Baca AGENTS.md, lalu bagian relevan dari docs\01-PRD.md, docs\02-ARCHITECTURE.md, docs\05-FEATURE-SPECS-*.md (fitur F-xx terkait), docs\06-DB-RULES-AND-EDGE-CASES.md, docs\07-MESSAGES-AND-EMAILS.md, dan docs\04-DESIGN.md bila menyangkut UI. Hari ini kita mengerjakan SUB-STEP <NOMOR> dari docs\03-IMPLEMENTATION-PLAN.md saja.

Mulai dengan RENCANA singkat: file yang akan dibuat/diubah, aturan bisnis (BR-xx) dan kasus tepi (E-xx) yang tersentuh, risiko, dan pertanyaanmu. TUNGGU persetujuanku bila rencana menyentuh skema database, otorisasi/policy, pembayaran, atau upload.

Setelah disetujui: implementasikan hanya sub-step ini (tanpa refactor lain, tanpa paket baru), tulis/ubah Pest test untuk tiap aturan bisnis yang tersentuh, jalankan vendor\bin\pint, vendor\bin\phpstan analyse, php artisan test (dan npm run build bila ada frontend). Commit lokal di branch ini dengan pesan konvensional; JANGAN git push. Perbarui docs\08-PROGRESS-TRACKER.md untuk baris sub-step ini.

Laporan akhir: apa yang berubah, URL + langkah verifikasi manual, hasil pint/phpstan/test, hal yang kamu ragukan, dan saran sub-step berikutnya.
```

---

## E. Prompt C2 — Peninjau kode (agent kedua / sesi baru)

```text
Review diff branch ini terhadap docs\01-PRD.md (BR-xx relevan), docs\02-ARCHITECTURE.md, docs\05-FEATURE-SPECS-*.md, dan docs\06-DB-RULES-AND-EDGE-CASES.md. Jangan mengubah kode. Cari: pelanggaran aturan bisnis, celah otorisasi/IDOR, race condition (kuota), N+1, kebocoran data (NIM, WA, bukti bayar, link grup/meeting), input yang dipercaya tanpa validasi, upload yang tidak aman, test yang kurang, teks yang tidak ada di docs\07. Urutkan temuan berdasarkan tingkat keparahan, sertakan file:baris dan saran perbaikan.
```

---

## F. Pengaturan keamanan agent (penting)

- **Antigravity:** atur kebijakan eksekusi terminal ke mode yang **meminta tinjauan/persetujuan** sebelum menjalankan perintah (jangan "selalu lanjut" untuk Fase 0). Mode perencanaan (planning) disarankan untuk pekerjaan besar. Nama opsi menu bisa berbeda antar versi; cek di Settings agent.
- **Hermes Agent:** aktifkan mode yang meminta persetujuan untuk perintah terminal; mulai dari **direktori kerja yang benar** (Hermes memuat konteks proyek dari direktori kerja saat mulai). Jangan membuat `.hermes.md` yang menimpa `AGENTS.md`.
- Dua agent sekaligus hanya bila di **branch berbeda** dan file berbeda.
- Agent **tidak** memegang kredensial GitHub/hosting; `git push` selalu manusia.
- Setiap perintah unduh/instal harus dibaca manusia sebelum disetujui: pastikan domainnya `windows.php.net` / `getcomposer.org` / `nodejs.org` / `npmjs.com` / `packagist.org` / `github.com` resmi.
- Hentikan agent bila ia mulai mengubah banyak file di luar sub-step, mencoba "memperbaiki" dokumen tanpa diminta, atau meminta hak Administrator tanpa alasan jelas.

## G. Yang diperiksa manusia setelah tiap langkah Fase 0

| Setelah | Cek |
|---|---|
| 0.1 | `php -v` ≥ 8.5.12 di Terminal Laragon; Laragon memakai PHP itu (judul jendela Laragon menampilkan versinya) |
| 0.2 | `http://temukampus.test` menampilkan halaman Laravel; `php artisan about` → Laravel 13.x |
| 0.3 | `.env` memakai MySQL; `php artisan migrate` sukses; DB `temukampus` dan `temukampus_test` ada di HeidiSQL; Mailpit di `http://localhost:8025` terbuka |
| 0.4 | Struktur folder proyek memuat `AGENTS.md`, `docs/`, `scripts/`, `.github/`, `.githooks/`; README Laravel tidak tertimpa; `git log` ada commit awal; `.env` **tidak** ikut ter-commit |
| 0.5–0.9 | `vendor\bin\pint --test`, `vendor\bin\phpstan analyse`, `php artisan test`, `npm run build` semuanya hijau |
| 0.11 | `scripts\sync.ps1` berjalan; `scripts\fresh.ps1` menolak jika `APP_ENV` bukan `local` |

Setelah Fase 0 selesai: push ke GitHub (Yoga), atur proteksi branch (CONTRIBUTING §6), bagikan repo ke Haikal dan Lukman, lalu mulai Fase 1 dengan Prompt C.
