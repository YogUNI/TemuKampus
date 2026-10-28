# TemuKampus — Konsep Lengkap

**Dokumen induk** yang menjelaskan TemuKampus dari nol: apa itu, untuk siapa, bagaimana cara kerjanya, sampai bagaimana ia dibangun. Ditulis agar bisa dibaca oleh teman sekelas, dosen, pengurus ormawa, maupun sesama developer.

| | |
|---|---|
| Nama produk | **TemuKampus** (sebelumnya "EventMate") |
| Tagline kerja | *Semua event kampus UMB, satu tempat.* |
| Tim | Yoga, Haikal, Lukman |
| Mata kuliah | Pemrograman Web Enterprise (Laravel wajib) |
| Versi dokumen | 1.0 — 26 Oktober 2026 |
| Posisi dokumen | Pintu masuk. Detail rinci ada di dokumen 01–08 (lihat Lampiran C) |

## Peta pembaca (mulai dari mana?)

| Kamu adalah… | Baca | Waktu |
|---|---|---|
| Teman/dosen yang ingin paham ide dasarnya | **Bagian I** (bab 1–11) | ±20 menit |
| Pengurus ormawa/calon pengguna | Bab 1, 2, 4, 5, 7, 8, 11 | ±15 menit |
| Anggota tim yang menggambar P2/P3 atau menulis laporan | **Bagian II** (bab 12–18) + bab 21 | ±40 menit |
| Developer / agent AI yang akan membangun | **Bagian III** (bab 19–28), lalu dokumen 01–08 | ±60 menit |

## Daftar isi
**Bagian I — Memahami TemuKampus (non-teknis):** 1 Satu halaman · 2 Masalah · 3 Visi dan prinsip · 4 Siapa yang terlibat · 5 Cara kerja · 6 Fitur · 7 Aturan main · 8 Kepercayaan dan privasi · 9 Dibanding cara lama · 10 Dampak dan risiko · 11 FAQ
**Bagian II — Bagaimana sistem bekerja (semi-teknis):** 12 Gambaran sistem · 13 Use case · 14 Alur bisnis · 15 Siklus status · 16 Struktur ormawa dan syarat peserta · 17 Peta halaman · 18 Notifikasi
**Bagian III — Teknis:** 19 Arsitektur · 20 Teknologi · 21 Model data · 22 Algoritma kunci · 23 Sequence · 24 Keamanan · 25 Kualitas dan testing · 26 Lingkungan dan operasional · 27 Proses pengembangan · 28 Keputusan dan pertanyaan terbuka
**Lampiran:** A Glosarium · B Indeks diagram · C Peta dokumen · D Ringkasan aturan bisnis

---
---

# BAGIAN I — MEMAHAMI TEMUKAMPUS

## 1. TemuKampus dalam satu halaman

**TemuKampus adalah website tempat mahasiswa Universitas Mercu Buana (UMB) menemukan event kampus dan mendaftar di satu tempat yang sama, dan tempat organisasi mahasiswa (BEM, himpunan, UKM, UKK) mempublikasikan event, menerima pendaftaran, mengecek bukti bayar, dan mencetak daftar hadir.**

Bayangkan tiga hal yang sekarang terpisah-pisah disatukan:

- **Papan pengumuman** → katalog event dengan poster, tanggal, harga, poin SKP, dan syarat peserta yang jelas.
- **Loket tiket** → pendaftaran dan tiket digital dengan status yang bisa dilacak.
- **Meja registrasi** → daftar hadir siap cetak yang hanya berisi peserta yang sudah terkonfirmasi.

| Pertanyaan | Jawaban singkat |
|---|---|
| Untuk siapa? | Mahasiswa UMB (utama), peserta eksternal untuk event publik, dan pengurus ormawa/UKM/UKK UMB |
| Masalahnya? | Info event tercecer di grup WhatsApp; daftar lewat Google Form berbeda-beda; cek bukti bayar manual; syarat peserta sulit ditegakkan |
| Solusinya? | Satu katalog + satu akun + satu alur pendaftaran + satu antrean verifikasi + satu daftar hadir |
| Uang lewat mana? | **Tidak lewat TemuKampus.** Peserta transfer/QRIS langsung ke rekening panitia; TemuKampus hanya membantu mencocokkan dan memverifikasi |
| Siapa yang boleh jadi penyelenggara? | Pengurus organisasi UMB yang pengajuannya disetujui Superadmin |
| Siapa yang boleh daftar? | Ditentukan penyelenggara: publik, khusus mahasiswa UMB, atau terbatas fakultas/prodi/angkatan |
| Dibangun dengan? | Laravel 13, MySQL, Blade + Tailwind CSS v4 + Alpine.js, dikembangkan di Laragon |

## 2. Masalah yang diselesaikan

### 2.1 Dua cerita nyata

**Cerita Raka (peserta).** Raka, mahasiswa TI angkatan 2024, melihat poster seminar di satu grup WhatsApp — tapi grup itu sudah ramai sejak pagi dan posternya tenggelam. Sorenya ia menemukannya lagi, tapi pendaftarannya lewat Google Form yang meminta nama, NIM, prodi, dan fakultas (lagi!). Karena acaranya berbayar, ia transfer, lalu mengunggah bukti. Setelah itu… ia tidak tahu apakah buktinya sudah dicek. Seminggu kemudian baru ketahuan: ia belum masuk grup peserta karena formnya belum diproses.

**Cerita Kak Bima (panitia).** Kak Bima, sekretaris sebuah himpunan, membuat Google Form, menyebarkan poster ke grup dan Instagram, lalu menerima ratusan respons. Ia mencocokkan satu per satu foto bukti transfer dengan mutasi rekening, menghapus pendaftar yang bukan dari prodinya (padahal event khusus prodi), mencatat siapa saja yang valid, mengirim link grup WhatsApp ke satu-satu, lalu mencetak daftar hadir dari spreadsheet. Di hari H, orang yang tidak terdaftar tetap datang dan berdebat di meja registrasi.

Keduanya bukan malas; **alatnya yang tidak dibuat untuk pekerjaan ini.** Google Form itu formulir serbaguna, WhatsApp itu alat obrolan — keduanya dipaksa menjadi sistem event.

### 2.2 Peta masalah

| Pihak | Masalah hari ini | Akibat |
|---|---|---|
| Peserta | Info tersebar; isi form berulang; tidak ada kepastian status; link grup bocor | Ketinggalan event, frustrasi, salah info |
| Panitia | Bikin form sendiri; rekap manual; cocokkan bukti satu per satu; cek syarat peserta manual; cetak daftar hadir dari spreadsheet | Pekerjaan administrasi menggerus waktu menyiapkan acara |
| Pengelola (kemahasiswaan/tim) | Tidak ada gambaran event yang beredar; sulit menindak konten bermasalah | Kualitas dan keamanan tak terpantau |

### 2.3 Apa yang diubah TemuKampus

| Dulu | Dengan TemuKampus |
|---|---|
| Poster di banyak grup | Satu katalog yang bisa dicari dan difilter; link event bisa dibagikan ke WhatsApp dengan pratinjau poster |
| Isi identitas di setiap form | Isi profil **sekali** (NIM → prodi & angkatan otomatis); form berikutnya otomatis terisi |
| Syarat peserta dicek manual | Syarat (publik / UMB / fakultas / prodi / angkatan) ditegakkan **otomatis** oleh sistem |
| Bukti bayar tercecer | Bukti diunggah **bersama** pendaftaran dan masuk antrean verifikasi dengan pencocokan nominal dan deteksi bukti ganda |
| Link grup WhatsApp dibagikan manual | Link hanya muncul setelah pendaftaran **terkonfirmasi** |
| Daftar hadir dari spreadsheet | Daftar hadir PDF otomatis, hanya peserta terkonfirmasi |
| Tidak ada kontrol | Superadmin bisa menyetujui penyelenggara, menyembunyikan event, dan menangguhkan akun |

## 3. Visi, prinsip, dan nilai

**Visi.** Setiap mahasiswa UMB tahu event apa yang sedang terjadi dan bisa ikut dalam hitungan detik; setiap penyelenggara bisa fokus pada acara, bukan administrasi.

**Prinsip produk**

1. **Poster-first.** Poster adalah bintangnya; antarmuka mendukungnya.
2. **Jujur soal syarat.** Harga, SKP, kuota, dan siapa yang boleh ikut terlihat sebelum orang mengeluarkan tenaga untuk mendaftar.
3. **Mobile-first.** Link event dibuka dari WhatsApp di ponsel; desktop adalah pelebaran, bukan sebaliknya.
4. **Manusia di dalam lingkaran.** Pembayaran diverifikasi orang, bukan ditebak sistem. Sistem mempercepat, manusia memutuskan.
5. **Privasi secukupnya.** Data dikumpulkan seperlunya, dilihat hanya oleh yang berkepentingan, dan dihapus bila sudah tidak perlu.
6. **Sederhana dulu, lengkap bertahap.** MVP kecil yang benar lebih baik daripada fitur banyak yang rapuh.

## 4. Siapa saja yang terlibat

| Aktor | Siapa | Bisa apa | Tidak bisa apa |
|---|---|---|---|
| **Pengunjung (Guest)** | Siapa saja yang membuka link | Melihat katalog, detail event, profil organisasi; registrasi/login | Mendaftar event |
| **Peserta (User)** | Pemilik akun: mahasiswa UMB (punya NIM) atau peserta eksternal | Semua milik Guest + mendaftar, melihat tiket, membatalkan, mengunggah ulang bukti, mengajukan jadi penyelenggara | Mengelola event |
| **Panitia (Admin)** | Peserta yang pengajuannya disetujui; anggota satu atau lebih organisasi | Semua milik Peserta + mengelola event organisasinya, memverifikasi bukti, mencetak daftar hadir | Melihat/mengubah event organisasi lain; menyetujui penyelenggara |
| **Superadmin** | Pengelola platform | Menyetujui penyelenggara, menyembunyikan event, menangguhkan akun/organisasi, mengelola master data, melihat log | (Tidak dibuat dari UI; hanya lewat seeder) |

Dua perbedaan yang sering tertukar:
- **Role** (Peserta/Panitia/Superadmin) = *apa yang boleh dilakukan*.
- **Jenis akun** (Mahasiswa UMB/Peserta luar UMB) = *siapa orangnya*; menentukan boleh atau tidak ikut event tertentu.

Peta perubahan peran:

![Perpindahan hak akses](diagrams/png/33-hak-akses.png)

## 5. Cara kerja TemuKampus

### 5.1 Lima langkah dari sisi peserta
1. **Temukan** — buka link dari WhatsApp atau cari di katalog. Tidak perlu login.
2. **Cek** — lihat harga, poin SKP, syarat peserta, sisa kuota, dan jadwal.
3. **Daftar** — login sekali (NIM menghasilkan prodi dan angkatan otomatis), lalu kirim pendaftaran. Event berbayar: transfer lalu unggah bukti.
4. **Pantau** — halaman tiket menunjukkan status: *Menunggu verifikasi → Terkonfirmasi*. Ada email untuk setiap perubahan.
5. **Hadir** — setelah terkonfirmasi, link grup WhatsApp muncul; di hari H, panitia mencocokkan nama di daftar hadir dan peserta tanda tangan.

### 5.2 Perjalanan satu peserta

![Perjalanan Raka](diagrams/png/24-journey-raka.png)

### 5.3 Tiga skenario

**Skenario A — Event gratis untuk semua mahasiswa UMB** (mis. seminar umum UKK).
Raka membuka link, menekan "Daftar", dan langsung berstatus *Terkonfirmasi*. Tidak ada bukti bayar, tidak ada menunggu. Link grup WA muncul seketika.

**Skenario B — Event berbayar** (mis. workshop Rp 25.000).
Raka melihat nominal tepat (Rp 25.137 — harga ditambah kode unik 137 agar mudah dicocokkan), transfer, mengunggah bukti, lalu menunggu. Panitia mencocokkan dengan mutasi rekening dan menyetujui. Jika buktinya buram, panitia memilih *Minta revisi* dan Raka mengunggah ulang tanpa mendaftar dari nol.

**Skenario C — Event khusus prodi dan angkatan** (mis. Pelatihan HIMA TI angkatan 2023–2024).
Mahasiswa Sistem Informasi yang mencoba mendaftar melihat pesan jelas: *"Event ini khusus mahasiswa Teknik Informatika."* Tidak ada tombol daftar yang menyesatkan, tidak ada pendaftar "nyasar" yang harus dihapus panitia.

### 5.4 Satu event dari sisi panitia
Panitia login → membuat event lewat wizard empat langkah (*Info → Waktu & tempat → Peserta & kuota → Pembayaran*) → pratinjau → **publikasi** (langsung tampil, tanpa persetujuan per event) → bagikan link → memverifikasi bukti di antrean → H-1 mencetak daftar hadir → hari H mencocokkan peserta di pintu.

## 6. Fitur lengkap

![Peta fitur](diagrams/png/25-mindmap-fitur.png)

| Modul | MVP (wajib) | v1.5 | v2 |
|---|---|---|---|
| Akun & profil | Registrasi NIM, login, verifikasi email, reset password, profil | Login Google | |
| Organisasi | Pengajuan penyelenggara, persetujuan, profil publik organisasi, ganti organisasi aktif | Undang staf | |
| Event | Wizard, poster, eligibility, pembayaran manual, SKP, publikasi, batal | Gandakan event, form kustom | OG image otomatis |
| Katalog | Pencarian, filter (kategori, waktu, gratis/berbayar, SKP, format, organisasi, "cocok untukmu"), detail, bagikan, kalender | Bookmark | Rekomendasi |
| Pendaftaran | Form, nominal + kode unik, tiket, riwayat, batal, unggah ulang | Jawaban kustom | QR tiket |
| Verifikasi | Antrean, setujui/revisi/tolak, deteksi bukti ganda | Bulk approve, pintasan keyboard | Impor mutasi rekening |
| Kehadiran | Daftar hadir PDF, ekspor CSV | Check-in digital | QR scan |
| Superadmin | Dashboard, persetujuan, moderasi, suspend, master data, log | Statistik lanjutan | Ekspor laporan |
| Notifikasi | 13 jenis email | In-app, pengumuman massal | WhatsApp gateway (opsional) |

**Yang sengaja tidak dikerjakan:** payment gateway, refund otomatis, aplikasi mobile native, chat, integrasi SIA UMB, sertifikat otomatis (v2). Alasannya sederhana: lingkup dijaga realistis untuk tiga orang, dan pembayaran manual sudah cocok dengan kebiasaan penyelenggara yang ada.

## 7. Aturan main (kebijakan platform, versi non-teknis)

**Siapa boleh daftar?**
- Penyelenggara memilih salah satu: **Publik** (siapa saja, termasuk peserta luar UMB), **Khusus mahasiswa UMB**, atau **Terbatas** (fakultas dan/atau prodi tertentu, dengan rentang angkatan).
- Untuk "Terbatas": bila daftar fakultas/prodi diisi, peserta lolos jika **fakultasnya ATAU prodinya** ada di daftar; lalu **angkatannya** harus berada dalam rentang (bila ditentukan).

**Kuota.** Pendaftaran yang *menunggu verifikasi*, *perlu revisi*, dan *terkonfirmasi* sama-sama memakai kuota. Yang *ditolak* atau *dibatalkan* melepas kuota. Dua orang yang mendaftar di detik yang sama untuk kursi terakhir: **tepat satu** yang berhasil.

**Pembayaran.**
- Dilakukan di luar TemuKampus (transfer/QRIS ke panitia). TemuKampus tidak memegang uang.
- Bukti diunggah **bersama** pendaftaran. Kode unik tiga digit membantu panitia mencocokkan mutasi; **ini alat bantu, bukan syarat**.
- Tidak ada pengembalian dana otomatis. Pembatalan oleh peserta tidak mengembalikan uang; pengembalian diurus panitia di luar sistem. Jika event dibatalkan penyelenggara, peserta dikabari lewat email.

**Keputusan panitia atas bukti bayar.**
- **Setujui** → terkonfirmasi.
- **Minta revisi** → untuk bukti kabur/salah nominal; peserta boleh kirim ulang (maksimal 5 kali).
- **Tolak** → untuk bukti palsu/tidak ada pembayaran; **bersifat final** untuk event tersebut (mencegah spam bukti palsu).

**Link grup WhatsApp dan link meeting online** hanya terlihat oleh peserta yang sudah terkonfirmasi.

**Penyelenggara.** Siapa pun bisa mengajukan; Superadmin menilai. Setelah disetujui, panitia bisa mempublikasikan event **langsung** tanpa persetujuan per event — tetapi Superadmin tetap bisa menyembunyikan event atau menangguhkan akun yang melanggar.

**SKP/SKPI.** Poin dicantumkan penyelenggara sebagai informasi (badge dan filter). TemuKampus tidak menerbitkan atau mengesahkan SKP.

**Pembatalan.** Peserta boleh membatalkan sebelum acara dimulai. Setelah acara selesai, tidak ada aksi peserta.

## 8. Kepercayaan, privasi, dan keamanan (non-teknis)

**Data apa yang disimpan?** Nama, email, NIM (untuk mahasiswa UMB), nomor WhatsApp, asal institusi (peserta eksternal), dan bukti pembayaran. Tidak ada data kartu atau password dalam bentuk asli (password disimpan terenkripsi satu arah).

**Siapa yang melihat?**

| Data | Peserta sendiri | Peserta lain | Panitia event itu | Superadmin | Publik |
|---|---|---|---|---|---|
| Nama, email, NIM, WA | ✔ | – | ✔ (hanya peserta eventnya) | ✔ | – |
| Bukti bayar | ✔ | – | ✔ | ✔ | – |
| Link grup WA / meeting | ✔ bila terkonfirmasi | – | ✔ | ✔ | – |

**Berapa lama?** Berkas bukti bayar dihapus otomatis 90 hari setelah event berakhir. Akun yang tidak memverifikasi email dalam 7 hari dibersihkan. Pengguna dapat meminta akun dihapus lewat admin (data dianonimkan).

**Bagaimana mencegah penipuan?**
- *Kode unik + verifikasi manual* → mudah mencocokkan transfer.
- *Deteksi bukti ganda* → satu tangkapan layar yang dipakai dua orang akan diberi tanda.
- *Penolakan final* → tidak bisa terus mencoba dengan bukti palsu.
- *Cek di pintu* → verifikasi NIM di sistem bersifat "lunak" (mengecek format dan kode prodi); verifikasi "keras" tetap pengecekan KTM dan tanda tangan di daftar hadir oleh panitia.

**Kejujuran soal batas.** NIM yang diketik bisa saja dipalsukan oleh orang yang tahu polanya. Itu sebabnya TemuKampus tidak mengklaim "100% terverifikasi"; ia memperkecil risiko dan menyisakan kontrol akhir di tangan panitia.

## 9. Dibanding cara lama

| Aspek | WhatsApp + Google Form | TemuKampus |
|---|---|---|
| Menemukan event | Bergantung grup yang diikuti | Katalog terpusat + pencarian + filter |
| Isi data | Berulang tiap event | Sekali di profil |
| Syarat peserta | Manual, mudah lolos | Otomatis di server |
| Status pendaftaran | Tidak jelas | Tiket dengan status dan email |
| Verifikasi bayar | Spreadsheet + foto terpisah | Antrean dua panel + hash + nominal |
| Link grup | Dibagi manual, bocor | Muncul hanya untuk yang terkonfirmasi |
| Daftar hadir | Ketik ulang dari spreadsheet | PDF otomatis, hanya terkonfirmasi |
| Kontrol kualitas | Tidak ada | Persetujuan penyelenggara + moderasi |
| Jejak audit | Tidak ada | Log status dan moderasi |

## 10. Dampak, metrik, dan risiko

**Target awal (bisa disesuaikan):**

| Metrik | Target |
|---|---|
| Dari buka link sampai pendaftaran terkirim (user sudah login) | < 60 detik |
| Waktu verifikasi satu bukti | < 15 detik |
| Organisasi yang mengganti Google Form dengan TemuKampus (pilot 1 semester) | ≥ 5 |
| Pendaftaran ganda atau melebihi kuota | 0 |
| LCP halaman event di 4G | < 2,5 detik |

**Risiko utama dan penanganannya**

| Risiko | Penanganan |
|---|---|
| Lingkup membengkak untuk tiga orang | Rilis bertahap MVP → v1.5 → v2; tolak fitur di luar dokumen |
| Skema database berubah di tengah jalan | ERD ditandatangani bertiga sebelum migration; tag `erd-v1` |
| Gaya kode berbeda-beda karena banyak agent AI | `AGENTS.md`, branch per tugas, review, Pint/Larastan |
| Data pribadi bocor | Policy per aksi, disk privat, retensi, test otorisasi |
| Penyelenggara enggan pindah | Pilot dengan satu-dua organisasi; Google Form tetap sebagai cadangan di awal |
| Belum ada izin resmi kampus | Konsultasi kemahasiswaan sebelum rilis publik |

## 11. FAQ

1. **Apakah ini resmi milik UMB?** Belum. Ini proyek mahasiswa; penggunaan resmi memerlukan izin pihak kampus.
2. **Apakah saya harus login untuk melihat event?** Tidak. Login diminta hanya saat mendaftar.
3. **Apakah TemuKampus memotong atau menahan uang?** Tidak. Uang langsung ke rekening panitia.
4. **Kenapa harus verifikasi email?** Mengurangi akun palsu dan memastikan notifikasi sampai.
5. **NIM saya sudah dipakai orang lain, bagaimana?** Hubungi admin; Superadmin bisa merilis NIM dari akun yang tidak sah.
6. **Prodi saya tidak dikenali sistem.** Akun tetap dibuat; admin akan meninjau. Kamu tetap bisa ikut event publik dan khusus UMB, tetapi belum event terbatas prodi.
7. **Bukti bayar saya buram.** Panitia akan meminta revisi; kirim bukti baru dari halaman tiket.
8. **Kenapa saya ditolak dan tidak bisa daftar lagi?** Penolakan bersifat final per event. Hubungi organisasi penyelenggara bila itu keliru.
9. **Bisa batal setelah terkonfirmasi?** Bisa, sebelum acara dimulai. Pengembalian dana diurus panitia.
10. **Siapa yang bisa melihat bukti bayarku?** Kamu, panitia event itu, dan Superadmin.
11. **Event berbayar tapi saya sudah transfer tanpa kode unik?** Tidak apa-apa; panitia bisa tetap menyetujui bila nominal dasarnya sesuai.
12. **Bagaimana menjadi panitia?** Menu "Ajukan jadi penyelenggara" di akunmu; tunggu persetujuan Superadmin.
13. **Bisa mengatur event khusus angkatan tertentu?** Ya, lewat pengaturan peserta (eligibility).
14. **Apakah ada aplikasi mobile?** Tidak; website yang dirancang mobile-first.
15. **Apakah SKP otomatis masuk akunku?** Tidak. TemuKampus hanya menampilkan info SKP dari penyelenggara.

---
---

# BAGIAN II — BAGAIMANA SISTEM BEKERJA

## 12. Gambaran sistem

### 12.1 Diagram konteks (siapa berinteraksi dengan sistem)
![Diagram konteks](diagrams/png/01-konteks-sistem.png)

### 12.2 Data Flow Diagram level 0
![DFD level 0](diagrams/png/20-dfd-level0.png)

### 12.3 Data Flow Diagram level 1
Delapan proses utama dan enam penyimpanan data:

| Proses | Fungsi | Penyimpanan utama |
|---|---|---|
| 1 Kelola akun dan profil | Registrasi, login, verifikasi, profil | D1 users, D6 master |
| 2 Kelola organisasi dan pengajuan | Pengajuan, persetujuan, keanggotaan | D2 organisasi & anggota |
| 3 Kelola event | Wizard, poster, eligibility, pembayaran, publikasi | D3 event, D5 file |
| 4 Katalog dan pencarian | Daftar, filter, detail | D3, D1 |
| 5 Pendaftaran event | Cek aturan, simpan, tiket | D4 registrasi, D5 bukti |
| 6 Verifikasi dan kehadiran | Antrean, keputusan, daftar hadir | D4, D5 |
| 7 Moderasi dan master data | Hide, suspend, fakultas/prodi/kategori | D3, D1, D6 |
| 8 Notifikasi | Email via antrean | – |

![DFD level 1](diagrams/png/21-dfd-level1.png)

## 13. Use case

### 13.1 Diagram use case keseluruhan (untuk P2)
Empat aktor dengan pewarisan (Peserta mewarisi Pengunjung, Panitia mewarisi Peserta, Superadmin mewarisi Panitia — kecuali pengajuan penyelenggara hanya untuk Peserta dan Panitia dengan batasan).

![Use case keseluruhan](diagrams/png/02-usecase-umum.png)

### 13.2 Use case per aktor

**Peserta**
![Use case Peserta](diagrams/png/03-usecase-peserta.png)

**Panitia**
![Use case Panitia](diagrams/png/04-usecase-panitia.png)

**Superadmin**
![Use case Superadmin](diagrams/png/05-usecase-superadmin.png)

### 13.3 Daftar use case

| ID | Use case | Aktor | Hubungan |
|---|---|---|---|
| UC-01 | Registrasi akun dengan NIM | Guest | include Validasi NIM |
| UC-02 | Login/logout | Guest, User | |
| UC-03 | Verifikasi email dan reset password | Guest, User | |
| UC-04 | Lihat katalog, cari, filter | Guest, User | |
| UC-05 | Lihat detail, bagikan, tambah kalender | Guest, User | |
| UC-06 | Lihat profil organisasi | Guest, User | |
| UC-07 | Kelola profil | User | |
| UC-08 | Daftar event | User | include UC-02, UC-03, Cek eligibility/kuota/duplikat; extend Unggah bukti & Pesan kode unik |
| UC-09 | Lihat tiket dan riwayat | User | |
| UC-10 | Batalkan pendaftaran | User | |
| UC-11 | Unggah ulang bukti bayar | User | extend UC-09 |
| UC-12 | Ajukan jadi penyelenggara | User, Admin | |
| UC-13 | Kelola event organisasi | Admin | include Atur eligibility, Atur pembayaran, Unggah poster |
| UC-14 | Lihat daftar peserta | Admin | |
| UC-15 | Verifikasi pembayaran | Admin | include UC-14; extend Setujui/Revisi/Tolak |
| UC-16 | Cetak daftar hadir / ekspor CSV | Admin | |
| UC-17 | Check-in digital (v1.5) | Admin | |
| UC-18 | Tinjau pengajuan penyelenggara | Superadmin | extend Setujui/Tolak |
| UC-19 | Sembunyikan/tampilkan event | Superadmin | include Catat log |
| UC-20 | Suspend/aktifkan akun & organisasi | Superadmin | include Catat log |
| UC-21 | Kelola master data | Superadmin | |
| UC-22 | Dashboard dan log moderasi | Superadmin | |

### 13.4 Spesifikasi use case (naratif) — use case kunci

**UC-01 Registrasi akun dengan NIM**
- *Aktor:* Guest. *Prakondisi:* belum punya akun.
- *Alur utama:* (1) Pilih jenis akun. (2) Isi nama, email, NIM (atau institusi), password, setujui syarat. (3) Sistem menurunkan prodi dan angkatan dari NIM dan menampilkannya sebagai pratinjau. (4) Sistem membuat akun, login otomatis, mengirim email verifikasi. (5) Pengguna diarahkan ke halaman verifikasi atau tujuan semula.
- *Alur alternatif:* NIM bukan 11 digit → galat; NIM sudah dipakai → pesan netral + jalur klaim; kode prodi tak dikenal → akun dibuat dan ditandai "perlu ditinjau"; email terpakai → galat.
- *Pascakondisi:* akun `user` dengan `account_type`, NIM, `study_program_id`, `cohort_year`.

**UC-08 Daftar event**
- *Aktor:* User. *Prakondisi:* login, email terverifikasi, profil lengkap (WA terisi).
- *Alur utama:* (1) Buka detail event; tombol sesuai state. (2) Buka form: lihat ringkasan, nominal (harga + kode unik yang dipesan), rekening/QRIS. (3) Transfer, unggah bukti, centang persetujuan, kirim. (4) Sistem (satu transaksi, event dikunci) mengecek jendela waktu, eligibility, duplikat, kuota, bukti. (5) Simpan pendaftaran (`pending_verification`, atau `confirmed` jika gratis) dan catat log. (6) Kirim email. (7) Tampilkan tiket.
- *Alternatif:* kuota habis, tidak eligible, sudah terdaftar, ditolak sebelumnya (final), jendela tutup, bukti tidak valid → pesan spesifik dan tidak ada data tersimpan.
- *Pascakondisi:* satu baris `registrations` (unik per event+user), satu log transisi, file bukti tersimpan di disk privat.

**UC-12 Ajukan jadi penyelenggara**
- *Aktor:* User/Admin. *Prakondisi:* email terverifikasi, tidak ada pengajuan pending.
- *Alur:* (1) Pilih organisasi yang ada atau usulkan baru. (2) Isi alasan. (3) Kirim → status `pending`.
- *Alternatif:* sudah ada pending → tampil status; nama organisasi bentrok → arahkan memilih yang ada.

**UC-13 Kelola event organisasi**
- *Aktor:* Admin. *Prakondisi:* anggota organisasi aktif.
- *Alur:* (1) Wizard empat langkah; draf bisa disimpan kapan saja. (2) Pratinjau. (3) Publikasikan: validasi ketat (poster, jadwal, lokasi/URL, kuota, eligibility, pembayaran). (4) Event tampil di katalog.
- *Alternatif:* edit setelah ada pendaftar dibatasi (kuota ≥ pendaftar aktif; harga & status berbayar terkunci); batal publikasi hanya bila 0 pendaftar aktif; pembatalan event mengirim email ke semua peserta.

**UC-15 Verifikasi pembayaran**
- *Aktor:* Admin. *Prakondisi:* ada pendaftaran `pending_verification`/`needs_revision` di event organisasinya.
- *Alur:* (1) Buka antrean; item terlama terpilih. (2) Lihat data, nominal seharusnya, bukti, peringatan duplikat. (3) Pilih Setujui / Minta revisi (alasan wajib) / Tolak (alasan wajib, final). (4) Sistem memvalidasi transisi, mencatat verifikator dan waktu, mengirim email. (5) Lompat ke item berikutnya.
- *Alternatif:* item sudah diproses panitia lain → pesan dan daftar disegarkan.

**UC-18 Tinjau pengajuan penyelenggara**
- *Aktor:* Superadmin. *Alur:* (1) Buka daftar menunggu. (2) Baca data pengaju dan alasan. (3) Setujui (transaksi atomik: buat organisasi bila baru → tambah anggota → role `admin` → log → email) atau Tolak (catatan wajib).

**UC-19 Sembunyikan event**
- *Aktor:* Superadmin. *Alur:* pilih event → alasan wajib → event hilang dari katalog, pendaftaran baru ditolak, pendaftar lama tetap tercatat → email ke owner organisasi → tercatat di log.

## 14. Alur bisnis dan aktivitas

### 14.1 Alur end-to-end lintas aktor (swimlane)
![Swimlane alur bisnis](diagrams/png/06-alur-bisnis-swimlane.png)

### 14.2 Aktivitas: peserta mendaftar
Urutan pemeriksaan **tidak boleh ditukar** karena menentukan pesan galat yang paling berguna bagi peserta.

![Aktivitas pendaftaran](diagrams/png/07-aktivitas-pendaftaran.png)

### 14.3 Aktivitas: panitia memverifikasi
![Aktivitas verifikasi](diagrams/png/08-aktivitas-verifikasi.png)

### 14.4 Aktivitas: menjadi penyelenggara
![Onboarding penyelenggara](diagrams/png/09-onboarding-penyelenggara.png)

### 14.5 Keputusan tombol pada halaman event
![Keputusan CTA](diagrams/png/28-cta-keputusan.png)

## 15. Siklus status

### 15.1 Pendaftaran
![State pendaftaran](diagrams/png/10-state-pendaftaran.png)

| Dari \ Ke | menunggu verifikasi | perlu revisi | terkonfirmasi | ditolak | dibatalkan |
|---|---|---|---|---|---|
| (baru) | ✔ berbayar | – | ✔ gratis | – | – |
| menunggu verifikasi | – | ✔ | ✔ | ✔ | ✔ |
| perlu revisi | ✔ | – | – | ✔ | ✔ |
| terkonfirmasi | – | – | – | – | ✔ |
| dibatalkan | ✔ (daftar ulang berbayar) | – | ✔ (daftar ulang gratis) | – | – |
| ditolak | – | – | – | – | – |

### 15.2 Event
![State event](diagrams/png/11-state-event.png)

Lapisan **moderasi** (`hidden_at`) bisa menumpang pada status apa pun: event tersembunyi hilang dari katalog dan menolak pendaftaran baru, tanpa mengubah status bisnisnya.

### 15.3 Pengajuan penyelenggara
![State pengajuan](diagrams/png/12-state-pengajuan.png)

## 16. Struktur ormawa UMB dan syarat peserta

Struktur ini yang membuat syarat peserta tidak sesederhana "UMB atau bukan":

![Struktur ormawa UMB](diagrams/png/31-struktur-ormawa-umb.png)

- **Tingkat universitas** (BEM Universitas, DPM, UKM, UKK): biasanya event untuk semua prodi.
- **Tingkat fakultas** (BEM Fakultas): event untuk satu fakultas.
- **Tingkat prodi** (Himpunan): event untuk satu prodi, kadang satu angkatan.

### 16.1 NIM → identitas akademik
NIM mahasiswa UMB berjumlah **11 digit**. Tiga digit pertama adalah **kode program studi**, digit ke-4 dan ke-5 adalah **angkatan**. Contoh `41524010001` → kode `415` = Teknik Informatika, angkatan `24` = 2024. Kode `418` = Sistem Informasi. Pemetaan awal yang sudah dikumpulkan tim (17 program studi S1, 6 fakultas):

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


### 16.2 Cara sistem menilai kelayakan peserta
![Eligibility](diagrams/png/27-eligibility.png)

## 17. Peta halaman

![Peta halaman](diagrams/png/23-sitemap.png)

Enam halaman yang diusulkan untuk tugas P4 (mencakup tiga role): **Beranda, Detail event, Login/Registrasi, Tiket Saya, Form event panitia (atau daftar event), Dashboard Superadmin.** Konfirmasi ke dosen.

## 18. Notifikasi

Semua email dikirim lewat antrean (queue) setelah data tersimpan, sehingga kegagalan email **tidak** merusak data bisnis; status di halaman tiket tetap menjadi sumber kebenaran.

![Alur notifikasi](diagrams/png/30-notifikasi.png)

| Kode | Pemicu | Penerima |
|---|---|---|
| M1 | Registrasi | Pengguna (verifikasi email) |
| M2 | Lupa password | Pengguna |
| M3 | Pendaftaran terkirim (berbayar) | Peserta |
| M4 | Terkonfirmasi (memuat link WA / meeting) | Peserta |
| M5 | Diminta revisi | Peserta |
| M6 | Ditolak | Peserta |
| M7 | Peserta membatalkan | Peserta |
| M8 | Event dibatalkan | Peserta aktif |
| M9 | Jadwal berubah | Peserta aktif |
| M10 / M11 | Pengajuan disetujui / ditolak | Pengaju |
| M12 | Event disembunyikan | Owner organisasi |
| M13 | Akun ditangguhkan | Pengguna |
| M14 (v1.5) | Pengumuman massal | Peserta terkonfirmasi |

---
---

# BAGIAN III — TEKNIS

## 19. Arsitektur

### 19.1 Komponen
![Arsitektur komponen](diagrams/png/17-arsitektur-komponen.png)

### 19.2 Lapisan permintaan (request lifecycle)
![Lapisan](diagrams/png/18-arsitektur-layer.png)

Aturan yang dijaga: controller tipis → FormRequest memvalidasi → Policy mengotorisasi → **Action** (satu kelas satu tujuan) memegang logika dan transaksi → Model/Scope/Enum menyimpan aturan data → Notification mengirim lewat antrean.

### 19.3 Penempatan (deployment)
![Deployment](diagrams/png/19-deployment.png)

## 20. Teknologi dan alasannya

> Dicek 25 Oktober 2026. Laravel 13 dirilis 17 Maret 2026, membutuhkan PHP 8.3–8.5. Laravel 12 hanya menerima patch keamanan; proyek baru memakai 13.

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Bahasa | PHP 8.5 (wajib ≥ 8.5.12) | Didukung Laravel 13; seri terbaru; memuat patch celah kritis 21 Okt 2026 (CVE-2026-109618/-109619) |
| Framework | Laravel 13.x | Wajib dari dosen; versi mayor terbaru |
| Auth | Laravel Fortify (headless) + view Blade sendiri | Breeze/Jetstream sudah tidak diperbarui; tampilan 100% milik kita; logika auth teruji |
| Database | MySQL 8 | Relasional, transaksi dan `lockForUpdate` untuk kuota |
| Build | Vite + Tailwind CSS v4 | Token desain lewat CSS `@theme` |
| Interaktivitas | Alpine.js; Livewire 4 hanya untuk 3 komponen setelah UTS | Ringan; Livewire menunggu restu dosen |
| Testing | Pest 5 | Ringkas untuk feature test aturan bisnis |
| Kualitas | Pint, Larastan (level ≥ 6) | Konsistensi dan deteksi bug dini |
| Tooling dev | Laravel Boost, Pail, Debugbar | Boost memberi dokumentasi dan konteks ke agent |
| PDF | dompdf | Tanpa Chromium; cukup untuk daftar hadir |
| Queue/Cache | Database driver | Tanpa Redis; cukup untuk skala awal |
| Dev env | Windows + **Laragon** | Pilihan tim (bukan XAMPP) |
| Alat bantu AI | Antigravity + `AGENTS.md` | Vibe coding dengan konteks terstruktur |

**Sengaja tidak dipakai:** Filament, Inertia/React/Vue, Flux UI, Spatie Permission (tiga role cukup dengan enum + policy), Breeze/Jetstream.

## 21. Model data

### 21.1 ERD
![ERD](diagrams/png/16-erd.png)

### 21.2 Penjelasan entitas (bahasa manusia)

| Tabel | Isinya | Poin penting |
|---|---|---|
| `users` | Akun: nama, email, role, jenis akun, NIM, prodi, angkatan, WA, status | NIM unik; `role/status` tak bisa diisi dari form |
| `faculties`, `study_programs` | Master fakultas dan prodi (kode 3 digit) | Dasar penurunan prodi dari NIM |
| `organizations` | Ormawa/UKM/UKK/kampus | Pemilik event; punya slug publik |
| `organization_members` | Siapa anggota organisasi mana (owner/staff) | Penentu hak panitia |
| `organizer_applications` | Pengajuan menjadi penyelenggara | Satu pending per user |
| `categories` | Kategori event | Dipakai filter |
| `events` | Info event, jadwal, kuota, harga, pembayaran, SKP, audience, status, moderasi | Dimiliki organisasi; link WA/meeting terenkripsi |
| `event_faculties`, `event_study_programs` | Daftar fakultas/prodi yang diizinkan | Untuk audience terbatas |
| `event_form_fields` | Pertanyaan kustom (v1.5) | |
| `registrations` | Pendaftaran peserta ke event | **Unik per (event, user)**; status, nominal, kode unik, bukti, hash |
| `registration_status_logs` | Riwayat tiap perubahan status | Append-only |
| `moderation_logs` | Jejak tindakan superadmin dan persetujuan | Append-only |

### 21.3 Model domain (kelas)
![Class diagram domain](diagrams/png/22-class-domain.png)

### 21.4 Invarian (hal yang harus selalu benar)
Satu user ≤ 1 pendaftaran per event · pendaftaran aktif ≤ kuota · event terbit pasti punya poster dan jadwal valid · event berbayar terbit pasti punya rekening atau QRIS · status `confirmed` pada event berbayar pasti punya verifikator dan waktu · tiap perubahan status punya satu baris log · tidak ada dua kode unik sama pada pendaftaran aktif di event yang sama · superadmin tidak pernah dibuat dari UI. Daftar lengkap (13 invarian) dan penegaknya ada di `06-DB-RULES-AND-EDGE-CASES.md`.

## 22. Algoritma kunci

**22.1 Parser NIM.** Regex `^\d{11}$` → ambil `substr(0,3)` sebagai kode prodi dan `2000 + substr(3,2)` sebagai angkatan; tolak angkatan masa depan; cari prodi; bila tidak ada → `study_program_id = null` (akun tetap dibuat, ditandai tinjau).

**22.2 Eligibility.** Lihat diagram di bab 16.2. Implementasi tunggal `EligibilityChecker` + scope SQL `eligibleFor` yang **harus lolos test data-driven yang sama**.

**22.3 Kode unik.** `reserve()` saat form dibuka: pilih angka 1–999 yang belum dipakai pendaftaran aktif dan belum dipesan, simpan di cache (TTL 120 menit, per user-per event, idempoten). `claim()` di dalam transaksi pendaftaran. `release()` saat dibatalkan/ditolak. Bukan penahan slot.

**22.4 Pendaftaran (inti sistem).** Satu transaksi dengan penguncian baris event:
1. Simpan file bukti **di luar** transaksi (hitung SHA-256); hapus bila gagal.
2. `BEGIN` → `SELECT … FOR UPDATE` pada event.
3. Cek profil/email, status event, jendela waktu.
4. Eligibility.
5. Cek duplikat/daftar ulang (rejected = final).
6. Hitung pendaftaran aktif → bandingkan dengan kuota (**setelah** lock).
7. Berbayar: bukti wajib, klaim kode unik, status `pending_verification`; gratis: `confirmed`.
8. Simpan + log; `COMMIT`; kirim email *afterCommit*.

Tanpa langkah 2, dua pendaftar paralel bisa sama-sama melihat "masih ada 1 kursi" dan keduanya lolos.

**22.5 Verifikasi.** Otorisasi `verify` → cek transisi sah (matriks bab 15.1) → update status, `verified_by/at`, `review_note` → log → email. Revisi dan penolakan mewajibkan catatan.

**22.6 Persetujuan penyelenggara.** Satu transaksi atomik: buat organisasi (bila baru) → tambah anggota → role `admin` → log → email. Gagal di tengah = tidak ada perubahan.

**22.7 Retensi.** `proofs:purge` harian menghapus file bukti sesudah masa retensi; `users:prune-unverified` membersihkan akun belum diverifikasi > 7 hari.

## 23. Sequence diagram

**Registrasi akun dengan NIM**
![Sequence registrasi](diagrams/png/15-sequence-registrasi-akun.png)

**Pendaftaran event berbayar**
![Sequence pendaftaran](diagrams/png/13-sequence-daftar-berbayar.png)

**Verifikasi pembayaran**
![Sequence verifikasi](diagrams/png/14-sequence-verifikasi.png)

## 24. Keamanan

### 24.1 Lapisan pertahanan
![Lapisan keamanan](diagrams/png/29-lapisan-keamanan.png)

### 24.2 Analisis ancaman (model STRIDE ringkas)

| Ancaman | Contoh | Mitigasi |
|---|---|---|
| **S**poofing (penyamaran) | Mendaftar dengan NIM orang lain; menebak kode tiket | Verifikasi email; NIM unik + jalur klaim; cek KTM di pintu; kode tiket acak + 404 untuk non-pemilik + rate limit; akun belum verifikasi dibersihkan |
| **T**ampering (mengubah data) | Mengirim `role=admin`, harga lain, status lain lewat request | `$fillable` eksplisit; role/status/harga tak dari input mentah; validasi dan Policy di server |
| **R**epudiation (menyangkal) | "Saya tidak menolak/menyetujui itu" | Log status dan moderasi append-only dengan aktor dan waktu |
| **I**nformation disclosure (kebocoran) | Panitia org lain melihat bukti; link WA bocor; data di HTML | Policy + cek kepemilikan event↔organisasi (anti-IDOR); disk privat; enkripsi at-rest; link hanya untuk confirmed; header aman |
| **D**enial of service | Banjir registrasi/upload | Throttle bernama; batas ukuran; antrean untuk email |
| **E**levation of privilege | User biasa membuka `/panitia` atau `/admin` | Middleware role + Policy per aksi; superadmin hanya lewat seeder |

### 24.3 Daftar kontrol wajib
CSRF di semua form · hash password · rate limit login/daftar/upload · validasi mime asli · nama file acak · bukti bayar tak pernah publik · `APP_DEBUG=false` di production · cookie `secure/httpOnly/SameSite` · log tanpa password/token · CSP bertahap · enkripsi `wa_group_link` dan `online_url`. (Checklist lengkap: `02-ARCHITECTURE.md` §13.)

## 25. Kualitas dan testing

```
          ▲ lebih sedikit, lebih lambat
         ╱ ╲   Uji manual jalur J1–J5 + (opsional) browser test
        ╱───╲
       ╱     ╲   Feature test Pest: setiap aturan bisnis BR-xx,
      ╱───────╲  otorisasi, konkurensi kuota, ekspor
     ╱         ╲
    ╱───────────╲ Unit test: Nim, Rupiah, UniqueCode, IcsBuilder, Enum
   ▼ lebih banyak, lebih cepat
```

- **Gerbang merge:** `pint --test`, `phpstan analyse`, `php artisan test`, `npm run build` harus hijau.
- **Tes yang tidak boleh dilewatkan:** konkurensi kuota terakhir; akses lintas organisasi (IDOR); `wa_group_link` tidak muncul bagi non-confirmed; semua sel matriks transisi status.
- **Cakupan kasus tepi:** 52 kasus (E-01…E-52) di dokumen 06.
- **Definition of Done:** fitur jalan di mobile & desktop; policy + validasi + test; tak ada N+1; dokumen & tracker diperbarui.

## 26. Lingkungan dan operasional

**Lokal (Laragon, Windows):** proyek di `C:\laragon\www\temukampus` → `http://temukampus.test`; PHP 8.5.12+; MySQL Laragon (database **lokal per laptop**, disamakan lewat migration + seeder; lihat dokumen 09); `npm run dev`, `php artisan queue:listen --tries=1`, `php artisan pail`. Panduan lengkap dan troubleshooting: `03-IMPLEMENTATION-PLAN.md` Fase 0 dan Lampiran C.

**Production:** VPS Linux (Nginx + PHP-FPM 8.5.12+ + MySQL) atau Laravel Cloud; queue worker (Supervisor/systemd); cron `schedule:run`; HTTPS; backup harian terenkripsi; log terstruktur; `php artisan optimize`.

**Tugas terjadwal:** `proofs:purge` (02:00), `users:prune-unverified` (02:30), pembersihan `failed_jobs`.

**Konfigurasi penting** (`config/temukampus.php`): masa retensi bukti (90 hari), batas ukuran upload (bukti 4 MB, poster 3 MB), TTL kode unik (120 menit), masa pembersihan akun belum verifikasi (7 hari).

## 27. Proses pengembangan

### 27.1 Roadmap
![Roadmap](diagrams/png/26-roadmap.png)

| Fase | Judul | Keluaran |
|---|---|---|
| 0 | Setup environment & repo | Laravel 13 jalan di Laragon, gerbang kualitas, konteks agent |
| 1 | Dokumen UTS (P1–P3) | Tema, use case, ERD final disepakati 🏁 |
| 2 | Fondasi data & UI (P5) | Migration, model, seeder, design token 🏁 |
| 3 | Enam halaman UTS (P4) | Layout utama + 6 halaman Blade 🏁 |
| 4 | Auth & profil NIM | Registrasi/login/verifikasi |
| 5 | Alur penyelenggara | Pengajuan & persetujuan |
| 6 | Manajemen event | Wizard, poster, eligibility, pembayaran, publikasi |
| 7 | Katalog & detail | Filter, kartu, CTA, OG, ICS |
| 8 | Pendaftaran inti | `RegisterToEvent`, tiket, riwayat |
| 9 | Verifikasi & daftar hadir | Antrean, CSV, PDF |
| 10 | Superadmin & moderasi | Dashboard, hide/suspend, master data |
| 11 | Notifikasi & email | Template, antrean |
| 12 | Hardening | Keamanan, a11y, performa |
| 13 | Deploy & pilot | Production + pilot organisasi |

### 27.2 Alur Git
Yoga (maintainer) boleh push langsung ke `main`; Haikal dan Lukman membuat branch baru per bagian jobdesk lalu membuka Pull Request.

![Git branching](diagrams/png/32-git-branching.png)

Penamaan branch: `feat|fix|docs|test|chore/<pemilik>/<sub-step>-<slug>`. Aturan lengkap, template PR, CODEOWNERS, dan hook: `CONTRIBUTING.md` dan folder `.github/`, `.githooks/`.

### 27.3 Dokumentasi sebagai kontrak
Aturan kerja agent: `AGENTS.md`. Spesifikasi: dokumen 01–07. Papan kemajuan: dokumen 08 (satu baris per sub-step). Mengubah perilaku? **Ubah dokumen dulu**, baru kode.

## 28. Keputusan, asumsi, dan pertanyaan terbuka

**Keputusan utama** (lengkap di PRD §13): nama TemuKampus · penyelenggara = organisasi UMB, peserta boleh eksternal untuk event publik · pembayaran manual dengan bukti diunggah bersama pendaftaran · tanpa penahanan slot · verifikasi UMB lewat NIM · event dimiliki organisasi · status `needs_revision` ditambahkan · `rejected` final · browse tanpa login · Laravel 13 + Fortify + Blade/Tailwind/Alpine · daftar hadir cetak dulu, check-in digital v1.5.

**Asumsi:** format NIM berlaku sama untuk semua mahasiswa UMB; penyelenggara bersedia mencoba; kode prodi lain akan dikumpulkan.

**Masih terbuka:**
1. Apakah dosen mengizinkan Fortify dan Livewire? Enam halaman P4 yang mana?
2. Kode program studi UMB selain `415` dan `418`.
3. Pembagian peran A/B/C dan siapa memegang fase mana.
4. Hosting production dan domain.
5. Izin/dukungan kemahasiswaan dan status SKP/SKPI.
6. Kebijakan refund per event: cukup di deskripsi panitia atau perlu fitur?
7. Apakah email kampus akan dipakai sebagai verifikasi tambahan.
8. Logo final (palet desain bersifat sementara).

---
---

# LAMPIRAN

## Lampiran A — Glosarium

| Istilah | Arti |
|---|---|
| Ormawa | Organisasi mahasiswa (BEM, DPM, himpunan, UKM, UKK) |
| DPM | Dewan Perwakilan Mahasiswa |
| UKM / UKK | Unit Kegiatan Mahasiswa / Unit Kegiatan Khusus |
| HIMA | Himpunan mahasiswa tingkat prodi |
| Panitia / Admin | Pengguna dengan role admin, anggota organisasi |
| Superadmin | Pengelola platform |
| SKP / SKPI | Satuan Kredit Poin / Surat Keterangan Pendamping Ijazah |
| NIM | Nomor Induk Mahasiswa, 11 digit |
| Eligibility | Kelayakan peserta terhadap syarat event |
| Registrasi ulang | Pengecekan kehadiran + tanda tangan di lokasi |
| Kode unik | Tiga digit tambahan nominal untuk mencocokkan mutasi |
| Bukti bayar | Tangkapan layar/foto bukti transfer atau QRIS |
| Tiket | Halaman status pendaftaran peserta (kode `TK-XXXXXX`) |
| Slug | Bagian URL yang ramah dibaca (`/e/seminar-ai-2026`) |
| Policy | Aturan otorisasi per aksi di Laravel |
| Action | Kelas logika bisnis satu tujuan |
| Enum | Daftar nilai tetap bertipe (status, role) |
| Migration | Berkas yang membuat/mengubah tabel database |
| Seeder / Factory | Pengisi data awal / pembuat data contoh |
| Transaksi | Rangkaian operasi DB yang berhasil semua atau batal semua |
| `lockForUpdate` | Mengunci baris agar proses paralel menunggu giliran |
| IDOR | Mengakses data orang lain lewat menebak ID |
| CSRF | Serangan memalsukan pengiriman form; dicegah token bawaan |
| Queue | Antrean tugas latar (mis. kirim email) |
| Soft verification | Verifikasi lunak: cek format NIM, bukan bukti identitas |
| MVP | Versi minimum yang sudah berguna |
| PRD | Product Requirements Document |
| ERD | Entity Relationship Diagram |
| DFD | Data Flow Diagram |
| Laragon | Lingkungan pengembangan lokal Windows (pengganti XAMPP) |
| Antigravity | IDE agentik untuk vibe coding |
| Fortify | Paket resmi Laravel untuk logika autentikasi tanpa tampilan |
| Livewire / Alpine | Pustaka interaktivitas untuk Blade |
| Pest / Pint / Larastan | Alat test / gaya kode / analisis statis |

## Lampiran B — Indeks diagram (`docs/diagrams/`)
Sumber ada di `src/` (`.mmd` Mermaid, `.dot` Graphviz); gambar di `png/` (resolusi tinggi) dan `svg/` (vektor, untuk laporan).

| # | Diagram | # | Diagram |
|---|---|---|---|
| 01 | Konteks sistem | 18 | Lapisan permintaan |
| 02 | Use case keseluruhan (Graphviz) | 19 | Deployment |
| 03 | Use case Peserta | 20 | DFD level 0 |
| 04 | Use case Panitia | 21 | DFD level 1 |
| 05 | Use case Superadmin | 22 | Class diagram domain |
| 06 | Alur bisnis swimlane | 23 | Peta halaman |
| 07 | Aktivitas pendaftaran | 24 | Journey Raka |
| 08 | Aktivitas verifikasi | 25 | Mindmap fitur |
| 09 | Onboarding penyelenggara | 26 | Roadmap |
| 10 | State pendaftaran | 27 | Eligibility |
| 11 | State event | 28 | Keputusan CTA |
| 12 | State pengajuan | 29 | Lapisan keamanan |
| 13 | Sequence pendaftaran berbayar | 30 | Alur notifikasi |
| 14 | Sequence verifikasi | 31 | Struktur ormawa UMB |
| 15 | Sequence registrasi akun | 32 | Git branching |
| 16 | ERD | 33 | Hak akses |
| 17 | Arsitektur komponen | | |

## Lampiran C — Peta dokumen

| Berkas | Isi |
|---|---|
| `README.md` | Pengantar paket dan cara memakai |
| `AGENTS.md` | Aturan kerja agent (Antigravity) |
| `CONTRIBUTING.md` | Aturan Git, peran, proteksi branch |
| `.github/` | Template PR, CODEOWNERS |
| `.githooks/` | Hook pre-push (opsi repo privat Free) |
| `docs/00-KONSEP-LENGKAP.md` | **Dokumen ini** |
| `docs/01-PRD.md` | Kebutuhan, aturan bisnis, halaman, keputusan |
| `docs/02-ARCHITECTURE.md` | Teknis: stack, ERD, algoritma, route, policy, keamanan |
| `docs/03-IMPLEMENTATION-PLAN.md` | Fase 0–13, sub-step, prompt, troubleshooting |
| `docs/04-DESIGN.md` | Design system |
| `docs/05-FEATURE-SPECS-A/B.md` | 37 spesifikasi fitur rinci |
| `docs/06-DB-RULES-AND-EDGE-CASES.md` | Aturan DB, invarian, seeder, 52 kasus tepi |
| `docs/07-MESSAGES-AND-EMAILS.md` | Semua teks pengguna dan email |
| `docs/08-PROGRESS-TRACKER.md` | Papan kemajuan |
| `docs/09-DEV-WORKFLOW-DATABASE.md` | Database lokal per laptop, sinkronisasi, staging, keamanan PHP |
| `docs/10-KESIAPAN-PRODUKSI-DAN-DATA.md` | Data referensi yang harus dikumpulkan, celah, gerbang rilis, pilot, keberlanjutan |
| `docs/data-templates/` | Template CSV prodi, fakultas, organisasi, kategori |
| `docs/diagrams/` | Sumber dan gambar 33 diagram |

## Lampiran D — Ringkasan aturan bisnis (rujukan cepat; rinci di PRD §8)

| ID | Inti |
|---|---|
| BR-01..03 | NIM 11 digit unik; 3 digit awal = prodi; digit 4–5 = angkatan |
| BR-04 | Eligibility: public / umb_only / restricted (fakultas **ATAU** prodi, lalu angkatan) |
| BR-05 | Pendaftaran hanya bila event terbit, tidak tersembunyi, dalam jendela waktu, belum berakhir |
| BR-06 | Kuota dihitung dari menunggu + revisi + terkonfirmasi; dicek setelah lock |
| BR-07 | Satu pendaftaran per user per event; daftar ulang memakai baris yang sama |
| BR-08, 09 | Berbayar wajib bukti; kode unik dipesan saat form dibuka, hanya alat bantu |
| BR-10, 11 | Transisi status terbatas; `rejected` final |
| BR-12 | Batal sebelum acara; tanpa refund otomatis |
| BR-13 | Link WA/meeting hanya untuk terkonfirmasi, panitia, superadmin |
| BR-14 | Batas edit event setelah ada pendaftar |
| BR-15, 16 | Efek event tersembunyi; efek akun ditangguhkan |
| BR-17, 18 | Persetujuan penyelenggara atomik; role kembali bila keluar dari organisasi terakhir |
| BR-19..21 | Syarat publikasi event berbayar/gratis/jadwal |
| BR-22 | Hash bukti ganda diberi peringatan |
| BR-23 | NIM hanya dikoreksi Superadmin |
| BR-24..26 | Waktu UTS→WIB, slug stabil, Markdown aman |
| BR-27 | Retensi bukti 90 hari |
| BR-28 | Event terbit tak kembali ke draf bila ada pendaftar |
| BR-29..31 | Bersihkan akun belum verifikasi; klaim NIM; poster wajib saat publish |
