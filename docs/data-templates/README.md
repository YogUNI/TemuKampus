# Template Data Referensi TemuKampus

File CSV di folder ini adalah **bahan seeder**. Setelah diisi dan diverifikasi, salin ke `database/seeders/data/` di repo Laravel. `FacultySeeder`, `StudyProgramSeeder`, `OrganizationSeeder`, dan `CategorySeeder` membacanya (idempoten: `updateOrCreate`).

| File | Status | Siapa mengisi | Prioritas |
|---|---|---|---|
| `study_programs.csv` | **Terisi: 17 prodi S1** (data tim 27 Okt 2026). Belum ada kode D3, S2, S3 | Tim | **P0** — hampir selesai |
| `faculties.csv` | **Terisi: 6 fakultas** (kode internal `FASILKOM`, `FIKOM`, `FPSI`, `FEB`, `FDSK`, `FT`) | Tim | **P0** — selesai |
| `organizations.csv` | **Terisi: 47 organisasi** (5 BEM, 5 DPM, 18 HIMA, 17 UKM, 2 UKK). 6 baris `verified=no` | Tim + pengurus ormawa | **P1** — hampir selesai |
| `categories.csv` | Siap pakai (boleh diubah) | Tim | P2 |
| `nim_digit_map.csv` | Digit 6–11 belum diketahui | Tim | P2 |

## Cara mengisi `study_programs.csv`
Kolom: `code` (3 digit, string), `name`, `degree_level` (`D3`/`S1`/`S2`/`S3`), `faculty_code` (harus ada di `faculties.csv`), `verified` (`yes` bila kode dipastikan dari sumber resmi).

**Cara paling gampang dan menjaga privasi:** minta satu teman dari tiap prodi (dan jenjang D3/S2/S3 bila ada) menyebutkan **hanya 3 digit pertama NIM** mereka plus nama prodinya. **Jangan kumpulkan NIM lengkap.** Verifikasi silang ke minimal dua sumber (dua teman berbeda, atau bagian akademik/SIA).

Contoh: `415` = Teknik Informatika, `418` = Sistem Informasi (sudah dikonfirmasi).

## Cara mengisi `organizations.csv`
Kolom: `name` (resmi), `type` (`bem_universitas`, `dpm`, `bem_fakultas`, `hima`, `ukm`, `ukk`, `kampus`, `lainnya`), `faculty_code` (untuk BEM fakultas/HIMA), `study_program_code` (untuk HIMA), `instagram` (handle tanpa `@`, publik), `description` (1–2 kalimat), `contact_email` (opsional), `verified`.

Sumber: kemahasiswaan, akun Instagram resmi ormawa, pengurus yang kalian kenal. **Hanya data publik organisasi**, jangan nama/kontak pribadi pengurus. Organisasi yang di-seed **tidak punya anggota** sampai pengajuan penyelenggara disetujui Superadmin.

## Catatan cakupan
Data ini untuk **Universitas Mercu Buana (kampus Jakarta)**. Mercu Buana Yogyakarta (UMBY) adalah institusi terpisah dengan fakultas dan NIM sendiri; di TemuKampus mereka diperlakukan sebagai **peserta eksternal** kecuali tim memutuskan lain.
