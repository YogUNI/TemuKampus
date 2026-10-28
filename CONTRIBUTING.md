# CONTRIBUTING — Alur Git & Kerja Tim TemuKampus

Dokumen ini mengatur **siapa boleh push ke mana**, cara membuat branch per bagian jobdesk, cara review, dan cara menjaga `main` selalu bisa dijalankan. Berlaku untuk manusia **dan** agent Antigravity.

## 1. Peran

| Orang | Peran | Hak |
|---|---|---|
| **Yoga** | **Maintainer / Integrator** | Boleh push **langsung ke `main`**, me-review dan me-merge semua PR, membuat tag rilis, memegang urutan migration |
| **Haikal** | Kontributor | **Tidak** push ke `main`. Selalu buat **branch baru** per bagian jobdesk, lalu buka Pull Request (PR) |
| **Lukman** | Kontributor | Sama seperti Haikal |

Pembagian jobdesk (siapa memegang fase mana) diisi tim di `docs/08-PROGRESS-TRACKER.md` kolom *Pemilik*. Usulan awal ada di `03-IMPLEMENTATION-PLAN.md` §0.2 (A Backend & Data, B Frontend & UX, C Analisis/QA/Superadmin). **[Terbuka]** — tentukan bertiga siapa A/B/C.

## 2. Aturan emas
1. `main` **selalu** bisa `migrate:fresh --seed`, `npm run build`, dan `php artisan test` hijau.
2. Haikal & Lukman **tidak pernah** commit/push ke `main`. Satu bagian pekerjaan = satu branch = satu PR.
3. Yoga boleh commit **dan push langsung ke `main`** untuk setiap sub-step selama ia satu-satunya pengembang aktif (termasuk seluruh Fase 0). Branch fitur untuk Yoga bersifat opsional, bukan wajib. Agent yang bekerja atas nama Yoga menjalankan `git commit` + `git push` ke `main`; atas nama Haikal/Lukman agent **tidak** boleh push.
4. Tidak ada `git push --force` ke `main` (siapa pun). Salah commit? Pakai `git revert`.
5. Migration yang sudah di `main` **tidak diedit** setelah ERD dibekukan (tag `erd-v1`); buat migration baru.
6. Tidak ada rahasia/data asli di Git (`.env`, backup DB, foto bukti bayar, data mahasiswa asli).
7. Agent AI atas nama **Yoga** boleh `git commit` **dan** `git push` ke `main` (lihat aturan 3). Agent atas nama **Haikal/Lukman** hanya bekerja di branch mereka dan **tidak** push; PR dibuka manusia.

## 3. Model branch

Trunk-based dengan branch pendek. Tidak ada branch `develop`.

```
main  ────●────────●──────────────●────────────────●──▶   (stabil, selalu hijau)
           \      / \            / \              /
            feat/haikal/2-2c-events-migration    feat/lukman/3-3-beranda
```

**Penamaan:** `<jenis>/<pemilik>/<nomor-sub-step>-<slug-singkat>`

| Jenis | Dipakai untuk | Contoh |
|---|---|---|
| `feat` | Fitur baru (sub-step di plan) | `feat/haikal/8-2a-register-transaction-skeleton` |
| `fix` | Perbaikan bug | `fix/lukman/7-5-cta-full-quota-state` |
| `docs` | Dokumen | `docs/yoga/prd-errata-poster-required` |
| `test` | Menambah test | `test/lukman/8-9-concurrency` |
| `refactor` / `chore` | Perapian / konfigurasi | `chore/yoga/phpstan-level-6` |

`<pemilik>` = nama pendek (`yoga`, `haikal`, `lukman`). Jika dikerjakan agent atas nama seseorang, tetap pakai nama orang tersebut.

**Umur branch:** idealnya ≤ 2 hari kerja. Branch yang berumur lebih lama dipecah menjadi sub-step lebih kecil.

## 4. Alur kerja harian (Haikal & Lukman)

```powershell
# 1. Mulai dari main terbaru
git switch main
git pull origin main

# 2. Buat branch untuk bagian jobdesk-mu (SATU sub-step)
git switch -c feat/haikal/2-2c-events-migration

# 3. Kerjakan (manual atau dengan agent). Commit kecil & sering
git add -A
git commit -m "feat(db): add events and eligibility pivot migrations"

# 4. Sebelum push: sinkronkan dengan main
git fetch origin
git rebase origin/main            # selesaikan konflik bila ada
scripts\sync.ps1                   # samakan paket & database lokal (lihat docs/09)

# 5. Kualitas (wajib hijau)
vendor\bin\pint --test ; vendor\bin\phpstan analyse ; php artisan test ; npm run build

# 6. Push branch (BUKAN main) lalu buka PR di GitHub
git push -u origin feat/haikal/2-2c-events-migration
```
Buka PR → isi template (§7) → minta review Yoga → perbaiki komentar → Yoga **squash & merge** → hapus branch → `git switch main && git pull`.

## 5. Alur Yoga (Maintainer)

- **Menerima PR:** baca diff, jalankan branch-nya secara lokal (`gh pr checkout <no>` atau `git fetch origin <branch>; git switch <branch>`), uji fitur di browser, cek checklist PR, lalu *squash & merge*.
- **Push langsung ke `main`** (hotfix/dokumen): `git switch main; git pull; ...; vendor\bin\pint --test; php artisan test; git push origin main`.
- **Urutan migration:** Yoga memutuskan PR migration mana yang di-merge dulu. Kontributor yang migration-nya tertinggal **rebase** lalu **ganti nama/timestamp** file migration agar urutannya benar (`php artisan make:migration` ulang bila perlu).
- **Tag:** `erd-v1` (setelah sign-off ERD), `v0.1-uts` (saat kumpul UTS), `v0.2-uas`, `v1.0-pilot`. Contoh: `git tag -a erd-v1 -m "ERD frozen" ; git push origin erd-v1`.

## 6. Menegakkan aturan di GitHub

### Opsi A (disarankan): Ruleset dengan bypass untuk Yoga
Rulesets tersedia untuk **repo publik** di GitHub Free, dan untuk repo publik **maupun privat** di GitHub Pro/Team/Enterprise (dicek 25 Okt 2026 di dokumentasi GitHub). Jika repo kalian publik, atau akun Yoga punya GitHub Pro (mis. lewat paket pelajar, cek ketersediaan), lakukan:

1. Yoga = **owner** repo. Undang Haikal & Lukman sebagai *collaborator* dengan role **Write**.
2. Repo → **Settings → Rules → Rulesets → New ruleset → New branch ruleset**.
3. *Ruleset name*: `protect-main`; *Enforcement*: **Active**; *Target branches*: **Default branch** (`main`).
4. Aktifkan rule:
   - **Restrict deletions**
   - **Block force pushes**
   - **Require a pull request before merging** (approvals: 1; *Require review from Code Owners*; *Dismiss stale approvals*)
   - **Require status checks to pass** (pilih job CI `tests` setelah workflow dibuat)
5. **Bypass list → Add bypass → Repository admin** (atau akun Yoga) → *Always allow*. Hasilnya: **Yoga boleh push langsung**, Haikal & Lukman **wajib PR**.
6. Tambahkan file `CODEOWNERS` (isi di §8) agar PR selalu meminta review Yoga.

> Catatan: karena Yoga satu-satunya pemilik yang bisa bypass, Yoga yang menjadi satu-satunya orang yang bisa merge tanpa approval; Haikal & Lukman tetap bisa saling memberi review/approval di PR masing-masing.

### Opsi B: repo privat di GitHub Free (proteksi branch tidak tersedia)
GitHub Free tidak menyediakan proteksi branch/rulesets untuk repo privat. Pakai **kesepakatan + hook lokal**:
1. Salin hook di §9 ke `.githooks/pre-push` dan daftar email di `.githooks/main-pushers.txt` (isi email Git milik Yoga).
2. Tiap anggota menjalankan sekali: `git config core.hooksPath .githooks`.
3. Aturan "tidak push ke main" tetap kesepakatan; hook hanya mencegah kecelakaan (bisa dilewati dengan `--no-verify`, jadi bukan jaminan keamanan).
4. Alternatif: jadikan repo **publik** (aman selama tidak ada rahasia/data asli di Git) agar Opsi A bisa dipakai.

## 7. Template Pull Request

Simpan sebagai `.github/pull_request_template.md`:

```markdown
## Sub-step
<!-- contoh: 8.2c — Kuota di RegisterToEvent -->

## Apa yang berubah
-

## Aturan bisnis / fitur terkait
<!-- BR-xx, FR-xx, F-xx -->

## Cara verifikasi manual
1. Buka ...
2. Lakukan ...
3. Harusnya ...

## Checklist
- [ ] `vendor\bin\pint --test` hijau
- [ ] `vendor\bin\phpstan analyse` hijau
- [ ] `php artisan test` hijau (test baru untuk setiap aturan bisnis yang disentuh)
- [ ] Tidak ada N+1 pada halaman yang disentuh
- [ ] Policy/otorisasi dicek (tidak hanya menyembunyikan tombol)
- [ ] Migration baru (bukan edit migration lama) bila skema berubah
- [ ] UI dicek di 360 px dan 1440 px; state loading/kosong/galat ada
- [ ] Dokumen (`docs/`) diperbarui bila perilaku berubah
- [ ] `docs/08-PROGRESS-TRACKER.md` diperbarui

## Screenshot (mobile + desktop)

## Risiko / hal yang ragu
```

## 8. CODEOWNERS

Simpan sebagai `.github/CODEOWNERS` (ganti `@username-yoga` dengan username GitHub Yoga):
```
# Semua perubahan butuh review maintainer
*                       @username-yoga
# Area sensitif: tidak boleh lolos tanpa Yoga
/database/migrations/   @username-yoga
/app/Policies/          @username-yoga
/app/Actions/Registrations/  @username-yoga
/docs/                  @username-yoga
/AGENTS.md              @username-yoga
```

## 9. Hook pre-push (Opsi B)

`.githooks/pre-push` (jalan di Git Bash bawaan Git for Windows):
```sh
#!/bin/sh
# Mencegah push langsung ke main kecuali oleh maintainer.
ROOT="$(git rev-parse --show-toplevel)"
ALLOWED="$ROOT/.githooks/main-pushers.txt"
EMAIL="$(git config user.email)"

while read local_ref local_sha remote_ref remote_sha; do
  if [ "$remote_ref" = "refs/heads/main" ]; then
    if ! grep -qx "$EMAIL" "$ALLOWED" 2>/dev/null; then
      echo ""
      echo "Push langsung ke main dibatalkan."
      echo "Buat branch baru (git switch -c feat/<nama>/<sub-step>-<slug>) lalu buka Pull Request."
      echo ""
      exit 1
    fi
  fi
done
exit 0
```
`.githooks/main-pushers.txt`: satu email per baris (hanya Yoga). Pastikan tiap anggota mengatur `git config user.name` dan `git config user.email` yang benar.

## 10. Aturan commit

Format: `jenis(area): kalimat perintah singkat` — contoh:
- `feat(registration): lock event row before counting quota`
- `fix(catalog): hide hidden events from /acara`
- `test(eligibility): cover restricted audience with cohort range`
- `docs(prd): add BR-31 poster required to publish`
- `chore(ci): run pint in github actions`

Satu commit = satu perubahan logis. Jangan commit file hasil build (`public/build`), `vendor/`, `node_modules/`, `storage/*`, `.env`.

## 11. Konflik dan koordinasi

| Situasi | Tindakan |
|---|---|
| Dua orang mengedit file yang sama | Pecah tugas agar file tidak tumpang tindih; yang merge belakangan **rebase** dan selesaikan konflik |
| Dua migration baru berbarengan | Hanya satu yang di-merge dulu; yang lain rebase + ganti timestamp. **Kabari di grup sebelum membuat migration** |
| `composer.lock` / `package-lock.json` konflik | Ambil versi `main`, jalankan ulang `composer install` / `npm install`, commit hasilnya |
| Perubahan menyentuh aturan bisnis | Ubah PRD dulu (PR `docs:`) dan minta persetujuan Yoga, baru kode |
| Agent mengubah hal di luar sub-step | Batalkan perubahan itu (`git restore`), minta agent mengulang dengan lingkup sempit |

## 12. Bekerja dengan agent Antigravity

- Satu agent = satu branch = satu sub-step. Jangan biarkan dua agent mengedit file yang sama.
- Instruksikan agent: *commit + push ke `main` hanya bila bekerja atas nama Yoga; atas nama Haikal/Lukman: commit di branch sendiri, jangan `git push`, jangan `--force`, jangan sentuh `main`*. Jangan pernah `git push --force`.
- Setiap sesi dimulai dengan **Prompt pembuka sesi** (plan Lampiran A) memuat nomor sub-step.
- Setelah agent selesai: baca diff **sendiri**, jalankan di browser, jalankan perintah kualitas, baru buka PR.
- Agent kedua boleh dipakai sebagai peninjau (plan Lampiran B) tetapi keputusan akhir tetap manusia (Yoga).

## 13. Rollback cepat
```powershell
git revert <sha-commit-buruk>            # aman untuk riwayat bersama
git revert -m 1 <sha-merge-commit>       # membatalkan merge PR
git switch -c hotfix/yoga/<slug> <tag-terakhir-stabil>   # kembali ke titik aman
```
Data DB lokal tidak ikut Git: gunakan `php artisan migrate:fresh --seed` untuk menyamakan.
