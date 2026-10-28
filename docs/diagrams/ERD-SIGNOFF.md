# ERD — Lembar Tanda Tangan (sub-step 1.3)

Tujuan: semua anggota membaca ERD yang sama, menandai kolom yang belum jelas, lalu **membekukan** skema dengan tag `erd-v1`. Setelah tag itu, migration yang sudah di-merge **tidak boleh diedit** — perubahan skema hanya lewat migration baru.

## 1. Berkas dan cara membuka

| Berkas | Isi |
|---|---|
| `docs/diagrams/erd.dbml` | Definisi lengkap 14 tabel domain + 7 tabel bawaan Laravel, relasi, aksi hapus, indeks |
| `docs/02-ARCHITECTURE.md` §5.1 | Diagram relasi (Mermaid) |
| `docs/02-ARCHITECTURE.md` §5.2 | Kamus data (sumber kebenaran tipe & nullability) |

Membuka diagram: <https://dbdiagram.io> → **New Diagram** → tempel isi `erd.dbml` → **Export PNG** dan simpan ke `docs/diagrams/png/erd.png` (sumber tetap `.dbml` di `docs/diagrams/`).

Validasi ulang DBML setiap kali diubah:

```powershell
npx -p @dbml/cli dbml2sql docs\diagrams\erd.dbml --mysql > $env:TEMP\erd.sql
# harus keluar tanpa error, menghasilkan 21 CREATE TABLE dan 26 FOREIGN KEY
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

## 3. Keputusan (disetujui 28 Okt 2026)

Sebelas pertanyaan yang muncul saat menyusun DBML sudah diputuskan dan **dokumen + DBML sudah diperbarui**. Tidak ada lagi yang menggantung.

| # | Keputusan | Diterapkan di |
|---|---|---|
| 1 | `organizations.status` memakai **enum `OrganizationStatus`** (`active`/`suspended`) | §3 daftar enum, §5.2, `app/Enums/OrganizationStatus.php`, MESSAGES §7 |
| 2 | `organizer_applications.proposed_org_type` memakai **enum `OrganizationType`** | §5.2 |
| 3 | `registration_status_logs.from_status`/`to_status` tetap **varchar** (arsip) | §5.2 (catatan eksplisit) |
| 4 | Daftar ulang setelah `cancelled` **mengubah baris `registrations` yang sama** | §5.2, §6.1 |
| 5 | `registrations.consent_at` **wajib untuk semua** pendaftaran, termasuk gratis | §5.2 |
| 6 | Event soft-delete **tidak** menghapus pendaftaran (FK `restrict`) | §5.2 |
| 7 | Pivot `event_faculties`/`event_study_programs` **tanpa** `created_at`/`updated_at` | §5.2 |
| 8 | `moderation_logs.target_type`/`target_id` tetap **polimorfik tanpa FK** | §5.2 |
| 9 | `registrations.ticket_code` unik **global** | §5.2 |
| 10 | `cache_locks` **tetap ada** (bawaan Laravel 13) | §5.1 |
| 11 | `price` tetap `unsignedInteger` (DBML tidak mendukung `unsigned`) | catatan di `erd.dbml` |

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
