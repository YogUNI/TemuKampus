# ERD — Lembar Tanda Tangan (sub-step 1.3)

Tujuan: semua anggota membaca ERD yang sama, menandai kolom yang belum jelas, lalu **membekukan** skema dengan tag `erd-v1`. Setelah tag itu, migration yang sudah di-merge **tidak boleh diedit** — perubahan skema hanya lewat migration baru.

## 1. Berkas dan cara membuka

| Berkas | Isi |
|---|---|
| `docs/diagrams/erd.dbml` | Definisi lengkap 14 tabel domain + 6 tabel bawaan Laravel, relasi, aksi hapus, indeks |
| `docs/02-ARCHITECTURE.md` §5.1 | Diagram relasi (Mermaid) |
| `docs/02-ARCHITECTURE.md` §5.2 | Kamus data (sumber kebenaran tipe & nullability) |

Membuka diagram: <https://dbdiagram.io> → **New Diagram** → tempel isi `erd.dbml` → **Export PNG** dan simpan ke `docs/diagrams/png/erd.png` (sumber tetap `.dbml` di `docs/diagrams/`).

Validasi ulang DBML setiap kali diubah:

```powershell
npx -p @dbml/cli dbml2sql docs\diagrams\erd.dbml --mysql > $env:TEMP\erd.sql
# harus keluar tanpa error, menghasilkan 20 CREATE TABLE dan 26 FOREIGN KEY
```

## 2. Cara menandai (30 menit)

Buka `erd.dbml` di dbdiagram.io. Untuk **setiap tabel**, tulis di kolom nama Anda:
`ok` bila jelas, atau `?` + catatan singkat (mis. "`price` boleh 0 saat draf?").

| # | Tabel | Kolom | Yoga | Haikal | Lukman |
|---|---|---|---|---|---|
| 1 | `faculties` | 5 | | | |
| 2 | `study_programs` | 8 | | | |
| 3 | `users` | 19 | | | |
| 4 | `organizations` | 13 | | | |
| 5 | `organization_members` | 6 | | | |
| 6 | `organizer_applications` | 12 | | | |
| 7 | `categories` | 6 | | | |
| 8 | `events` | 40 | | | |
| 9 | `event_faculties` | 2 | | | |
| 10 | `event_study_programs` | 2 | | | |
| 11 | `event_form_fields` | 11 | | | |
| 12 | `registrations` | 20 | | | |
| 13 | `registration_status_logs` | 7 | | | |
| 14 | `moderation_logs` | 8 | | | |

## 3. Pertanyaan terbuka yang harus diputuskan di rapat

Ditandai saat menyusun DBML; dokumen belum menjawabnya secara eksplisit.

1. **`organizations.status`** hanya `varchar(20)` `active`/`suspended`, padahal enum lain bertipe. Buat enum `OrganizationStatus` atau tetap varchar?
2. **`organizer_applications.proposed_org_type`** `varchar(30)` — apakah memakai enum `OrganizationType` yang sudah ada?
3. **`registration_status_logs.from_status`/`to_status`** `varchar(30)` — pakai enum `RegistrationStatus` atau tetap varchar (log dianggap arsip)?
4. **Daftar ulang setelah `cancelled`**: `unique(event_id, user_id)` melarang baris baru, jadi daftar ulang harus **mengubah baris lama**. Konfirmasi ini yang diinginkan (riwayat tetap di `registration_status_logs`).
5. **`registrations.consent_at` NOT NULL** — wajib untuk semua pendaftaran, termasuk event gratis?
6. **`events.deleted_at` (soft delete) + `registrations.event_id` restrict** — event yang dihapus lunak tetap menyimpan pendaftaran. Setuju?
7. **Tabel pivot `event_faculties` / `event_study_programs`** tidak punya `created_at`/`updated_at`, padahal konvensi §5.2 "semua tabel punya timestamp kecuali dinyatakan lain". Tambah atau biarkan?
8. **`moderation_logs.target_type` + `target_id`** polimorfik tanpa foreign key. Cukup, atau perlu tabel relasi?
9. **`registrations.ticket_code` unik global** (bukan per event). Setuju? (Kode 16 karakter, tanpa 0/O/1/I.)
10. **`cache_locks`** ikut dibuat Laravel 13 tetapi tidak disebut di §5.1. Boleh tetap ada?
11. **`price` unsigned** — DBML tidak mendukung `unsigned`; di migration tetap `unsignedInteger`. Catat saja.

## 4. Setelah rapat

1. Perbarui `docs/02-ARCHITECTURE.md` §5.1/§5.2 untuk setiap keputusan di atas (dan `erd.dbml` mengikuti).
2. Commit: `docs: freeze ERD v1 after team review`.
3. Tag:

```powershell
git tag -a erd-v1 -m "ERD frozen"
git push origin erd-v1
```

4. Setelah tag: sub-step **2.2a–2.2d** (migration) boleh dikerjakan. Migration yang sudah di-merge tidak boleh diedit lagi.
5. Perbarui `docs/08-PROGRESS-TRACKER.md` baris 1.3.
