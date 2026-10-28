# TemuKampus — Kesiapan Produksi & Data yang Dibutuhkan

Dokumen ini menjawab: *"Apa lagi yang kurang supaya TemuKampus proper dan layak dipakai mahasiswa UMB lain? Data apa yang perlu dikumpulkan?"* Isinya (1) data referensi yang harus dikumpulkan, (2) celah di dokumen/produk beserta tindakannya, (3) keputusan yang harus diambil, (4) gerbang kesiapan rilis, (5) rencana pilot dan UAT, (6) keberlanjutan setelah tim lulus.

Template data ada di `docs/data-templates/`.

---

## 1. Data referensi yang harus dikumpulkan

### 1.0 Status pengumpulan (27 Okt 2026)
- ✅ 6 fakultas dan **17 program studi S1 beserta kode NIM** terkumpul (`study_programs.csv`, `faculties.csv`).
- ✅ **47 organisasi** terkumpul (`organizations.csv`): 5 BEM fakultas, 5 DPM fakultas, 18 HIMA, 17 UKM, 2 UKK.
- ⏳ Masih bolong: kode prodi **D3** (Akuntansi, Manajemen) dan **S2/S3**; tipe UKM/UKK untuk Korean Club, Japan Club, Orange Media, Esport UMB, Debate; apakah ada **BEM/DPM tingkat universitas**; apakah Psikologi punya BEM/DPM fakultas; makna digit 6–11 NIM; aturan SKP.

### 1.1 Prioritas

| Prioritas | Data | Kenapa | Dibutuhkan sebelum |
|---|---|---|---|
| **P0 (memblokir)** | **Kode program studi (3 digit awal NIM)** + nama prodi + jenjang (D3/S1/S2/S3) + fakultasnya | Dasar penurunan prodi dari NIM, eligibility event khusus prodi/fakultas, filter "cocok untukmu". Tanpa ini akun UMB banyak yang jadi "prodi tak dikenali" | Seeding awal (Fase 2.5), registrasi (Fase 4) |
| **P0** | **Daftar fakultas resmi** + singkatan | Eligibility fakultas, struktur ormawa | Fase 2.5 |
| **P1 (sebelum pilot)** | **Daftar ormawa resmi**: DPM, BEM universitas, BEM tiap fakultas, HIMA tiap prodi, seluruh UKM, seluruh UKK | Panitia memilih organisasi dari daftar (bukan mengetik bebas) → mengurangi duplikat dan organisasi palsu, mempercepat pengajuan | Pilot (Fase 13) |
| **P1** | **Aturan SKP/SKPI di UMB**: siapa yang mengesahkan, satuan poin, kategori, batas | Agar fitur SKP tidak menyesatkan | Fase 6 |
| **P2** | Makna digit 6–11 NIM (jenjang? kelas? nomor urut?) | Validasi lebih ketat, deteksi NIM janggal | Opsional |
| **P2** | Daftar kampus/gedung/ruang acara umum | Memudahkan pengisian lokasi (opsional) | v1.5 |
| **P2** | Kategori event yang sering dipakai | Penyesuaian filter | Fase 2.5 |

### 1.2 Jawaban atas pertanyaanmu
- **Perlu list NIM prefix (kode prodi)?** **Ya, wajib (P0).** Cukup **3 digit pertama + nama prodi**, bukan NIM lengkap. Cara aman: minta satu teman tiap prodi/jenjang menyebutkan 3 digit awalnya, lalu verifikasi silang ke dua sumber (teman berbeda atau akademik/SIA). Sudah pasti: `415` = Teknik Informatika, `418` = Sistem Informasi.
- **Perlu list UKM/UKK?** **Ya, sangat disarankan (P1).** Bukan untuk memblokir pengembangan, tetapi supaya onboarding panitia mulus dan tidak muncul "OASE", "Oase UMB", "UKK Oase" sebagai tiga organisasi berbeda.
- **Perlu list ormawa per fakultas (DPM, BEM, HIMA)?** **Ya (P1).** Tambah tipe **DPM** ke daftar tipe organisasi (sudah ditambahkan di dokumen: `dpm`). Struktur yang dikumpulkan: tingkat universitas (BEM Universitas, DPM, UKM, UKK), tingkat fakultas (BEM Fakultas), tingkat prodi (HIMA).
- **Apakah organisasi yang di-seed otomatis punya admin?** **Tidak.** Mereka tidak punya anggota sampai pengajuan penyelenggara disetujui Superadmin. Organisasi yang belum ada di daftar tetap bisa diajukan (organisasi baru), disetujui manual.

### 1.3 Cakupan "UMB"
- Daftar fakultas dan prodi yang tim kumpulkan adalah **UMB kampus Jakarta**: enam fakultas (Teknik, Ekonomi dan Bisnis, Ilmu Komunikasi, Ilmu Komputer, Psikologi, Desain dan Seni Kreatif) beserta program D3, S1, S2, dan S3. Mercu Buana **Yogyakarta (UMBY)** adalah institusi terpisah dengan fakultas dan NIM sendiri.
- **Keputusan [Rekomendasi]:** mahasiswa UMBY diperlakukan sebagai **peserta eksternal**. Jika ingin mendukung mereka sebagai "UMB", perlu tabel institusi dan kode NIM tersendiri (di luar MVP).
- Jenjang D3/S2/S3: tim sudah memastikan format NIM sama. Pastikan kode prodi D3/S2/S3 ikut dikumpulkan; mahasiswa pascasarjana biasanya tidak ikut event HIMA S1, tetapi tetap boleh event publik/UMB.

### 1.4 Cara mengumpulkan (urutan kerja yang disarankan)
1. Buat grup kecil "data TemuKampus" dan bagi tugas per fakultas (satu orang per fakultas mencari teman dari tiap prodi).
2. Isi `study_programs.csv` dan `faculties.csv`; tandai `verified=yes` hanya bila sudah dua sumber.
3. Kumpulkan `organizations.csv` dari akun Instagram resmi ormawa dan kemahasiswaan.
4. Salin ke `database/seeders/data/` dan jalankan `scripts\fresh.ps1`; periksa halaman Superadmin (daftar "prodi tak dikenali" harus kosong untuk data uji).
5. Setelah pilot, perbarui lewat menu master data (Superadmin) atau seeder.

---

## 2. Celah dan tindakan (gap analysis)

Penilaian jujur: dokumen 00–09 sudah kuat untuk **membangun** (kebutuhan, aturan bisnis, ERD, alur, desain, fase kerja, Git, DB). Yang masih tipis adalah hal-hal di sekitar **menjalankan layanan nyata untuk orang lain**.

### 2.1 Hukum, kebijakan, dan kepercayaan
| ID | Celah | Risiko | Tindakan | Pemilik | Sebelum |
|---|---|---|---|---|---|
| G-01 | **Kebijakan Privasi dan Syarat Penggunaan belum ditulis** (baru disebut di F-36) | Mengumpulkan data pribadi (nama, NIM, WA, bukti bayar) tanpa dasar tertulis; masalah UU PDP | Tulis draf memakai kerangka di Lampiran A; tinjau ke pihak kampus/orang yang paham hukum | C | Pilot |
| G-02 | **Siapa "pengendali data"?** (tim mahasiswa? kemahasiswaan?) belum jelas | Tidak jelas siapa bertanggung jawab bila data bocor atau pengguna minta hapus | Tetapkan penanggung jawab + kontak resmi + SOP penghapusan data | Y | Pilot |
| G-03 | **Aturan konten event** belum ditulis (event apa yang boleh/tidak) | Moderasi subjektif, sulit menindak | Tulis "Pedoman Penyelenggara" 1 halaman (larangan: penipuan, judi, SARA, konten dewasa, dll.) | C | Pilot |
| G-04 | **Tidak ada tombol "Laporkan event/akun"** bagi pengguna | Moderasi hanya reaktif dari Superadmin | Tambah fitur lapor (v1.5): form singkat → antrean Superadmin | A/B | Rilis publik |
| G-05 | **Kebijakan refund** diserahkan ke panitia tanpa pedoman | Sengketa uang antara panitia dan peserta | Pedoman: panitia wajib mencantumkan kebijakan refund di deskripsi; sediakan kolom "Kebijakan pengembalian dana" di wizard (v1.5) | C | Rilis publik |

### 2.2 Izin dan pemangku kepentingan
| ID | Celah | Tindakan |
|---|---|---|
| G-06 | Belum ada **izin/dukungan resmi** kampus (kemahasiswaan/BAAK) | Ajukan audiensi singkat dengan ringkasan satu halaman (gunakan `00-KONSEP-LENGKAP`); minta dukungan, bukan hanya izin |
| G-07 | **Penggunaan nama/logo "Mercu Buana"** dan domain | Pastikan boleh memakai nama UMB; tanyakan kemungkinan subdomain resmi (mis. dari kampus) atau domain mandiri; jangan memakai logo resmi tanpa izin |
| G-08 | **Status SKP/SKPI** belum jelas | Konfirmasi aturan resmi; sampai jelas, tampilkan "SKP (info dari penyelenggara)" dan jangan menjanjikan pengakuan otomatis |
| G-09 | Penyelenggara **belum dilibatkan** | Libatkan 2–3 pengurus ormawa sejak awal (wawancara 20 menit tiap orang) untuk memvalidasi wizard dan antrean verifikasi |

### 2.3 Operasional dan keberlanjutan
| ID | Celah | Risiko | Tindakan |
|---|---|---|---|
| G-10 | **Siapa Superadmin setelah tim lulus?** | Platform yatim | Minimal **dua** Superadmin; rencana serah terima ke adik tingkat/organisasi; dokumen serah terima (akses, domain, hosting, backup) |
| G-11 | **Kanal bantuan** belum ada | Pengguna bingung → menumpuk di chat pribadi | Satu email/formulir bantuan + halaman Bantuan (FAQ) + SLA realistis (mis. 2 hari kerja) |
| G-12 | **SOP moderasi dan insiden** | Reaksi lambat saat ada event bermasalah/kebocoran | Tulis SOP: kriteria hide, siapa memutuskan, template pesan, langkah bila data bocor (kontainmen, pemberitahuan, perbaikan) |
| G-13 | **Kepemilikan hosting/domain** atas nama pribadi satu orang | Bus factor 1 | Simpan kredensial di password manager tim; catat pemilik dan tanggal perpanjangan |
| G-14 | **Biaya** hosting/domain belum dihitung | Layanan mati karena tagihan | Hitung biaya tahunan; tentukan siapa yang menanggung (tim/organisasi/kampus) |
| G-15 | **Pemantauan** (uptime, error, antrean email gagal) belum ada | Masalah baru diketahui dari keluhan | Pasang uptime check gratis, notifikasi `failed_jobs`, laporan error (Flare/Sentry bila ada) |
| G-16 | **Uji pemulihan backup** belum dijadwalkan | Backup ada tetapi tidak bisa dipulihkan | Uji restore tiap bulan; catat hasilnya |
| G-17 | **Kalender akademik** (UTS/UAS, libur) memengaruhi lonjakan | Server kewalahan saat event populer | Lihat §5.3 uji beban |

### 2.4 Produk (fitur yang perlu dipertimbangkan untuk pengguna nyata)
| ID | Hal | Alasan | Usulan rilis |
|---|---|---|---|
| G-18 | **Ganti email akun** (mahasiswa sering ganti/ kehilangan akses email) | MVP melarang ganti email → banyak permintaan ke admin | v1.5: ganti email dengan verifikasi dua arah, atau lewat Superadmin dengan SOP |
| G-19 | **Login Google** atau **email kampus** sebagai verifikasi tambahan | Mengurangi akun palsu dan lupa password | v1.5 (keputusan terbuka #7) |
| G-20 | **Statistik untuk panitia** (jumlah tayang halaman event, konversi daftar) | Panitia ingin tahu efektivitas promosi | v1.5: hitung tayang unik sederhana tanpa pelacak pihak ketiga |
| G-21 | **Pengingat event** (email H-1) | Mengurangi no-show | v1.5 |
| G-22 | **Daftar tunggu** saat kuota penuh | Banyak event cepat penuh lalu ada yang batal | v2 (MVP: slot terbuka kembali otomatis) |
| G-23 | **Tampilan PWA / "Tambah ke layar utama"** | Akses cepat di ponsel | v2 |
| G-24 | **Integrasi SIA UMB** untuk verifikasi NIM yang sebenarnya | Verifikasi kuat | v2, butuh kerja sama kampus |
| G-25 | **Bahasa Inggris** | Mahasiswa internasional | v2 (bila perlu) |
| G-26 | **Mode gelap** | Kenyamanan | v2 (token sudah siap) |
| G-27 | **Unggah banyak peserta/impor daftar hadir manual** untuk event offline tanpa pendaftaran | Panitia kecil ingin tetap pakai | Di luar scope |

### 2.5 Kualitas dan uji
| ID | Celah | Tindakan |
|---|---|---|
| G-28 | **UAT (uji penerimaan pengguna)** belum terjadwal | Lihat §5; uji dengan 5 mahasiswa dan 3 panitia sebelum pilot |
| G-29 | **Angka beban** belum ada (jumlah mahasiswa aktif, ukuran event terbesar) | Kumpulkan: jumlah mahasiswa aktif UMB, kuota event terbesar, jam puncak. Tentukan target uji beban (mis. 300 pendaftar dalam 5 menit) |
| G-30 | **Uji keamanan independen** | Minta kakak tingkat/teman yang paham keamanan mencoba (IDOR, upload, brute force) sebelum rilis publik |
| G-31 | **Uji perangkat nyata** | Uji di Android kelas menengah dan iPhone, jaringan 4G lambat |
| G-32 | **Jadwal** UTS/UAS dan tenggat belum ada di dokumen | Isi tanggal tenggat dosen di tracker agar fase bisa dijadwalkan realistis |

### 2.6 Merek dan konten
| ID | Celah | Tindakan |
|---|---|---|
| G-33 | Logo final dan palet | Finalisasi logo, ekspor favicon/OG default, perbarui token |
| G-34 | Konten awal (event nyata pertama) | Siapkan 3–5 event sungguhan sebelum rilis agar katalog tidak kosong |
| G-35 | Materi sosialisasi (poster, panduan panitia 1 halaman, video 60 detik) | Dibuat saat Fase 13 |

---

## 3. Keputusan yang harus diambil (dengan rekomendasi)

| # | Keputusan | Rekomendasi | Pemutus |
|---|---|---|---|
| K-1 | Mahasiswa UMBY dianggap eksternal? | Ya (MVP) | Tim |
| K-2 | Organisasi resmi di-seed dari daftar, pengajuan organisasi baru hanya untuk yang belum ada | Ya | Tim |
| K-3 | Tipe organisasi `dpm` ditambahkan | Ya (sudah ditambahkan) | Tim |
| K-4 | Verifikasi tambahan dengan email kampus | Tunda ke v1.5; mulai dengan NIM + cek di pintu | Tim + kampus |
| K-5 | Pengendali data dan kontak resmi | Tentukan satu penanggung jawab + email resmi | Yoga |
| K-6 | Domain dan hosting | Tentukan sebelum Fase 13; pastikan kepemilikan atas nama tim/organisasi | Tim |
| K-7 | Pilot di organisasi mana | OASE (mudah diakses) + satu himpunan prodi | Yoga |
| K-8 | Fitur "Laporkan event" masuk sebelum rilis publik | Ya | Tim |
| K-9 | Kebijakan refund wajib dicantumkan panitia | Ya (kolom khusus di v1.5; sementara di deskripsi) | Tim |
| K-10 | Siapa Superadmin cadangan | Minimal dua orang | Tim |

---

## 4. Gerbang kesiapan rilis (go-live gates)

**Gate 1 — UTS (P1–P5)**
- [ ] P1–P3 selesai, ERD disetujui bertiga (`erd-v1`)
- [ ] Migration, model, seeder jalan di tiga laptop (`scripts\fresh.ps1`)
- [ ] Enam halaman Blade konsisten; layout utama; dikonfirmasi dosen
- [ ] Data P0 sudah masuk seeder (prodi, fakultas)

**Gate 2 — Fitur inti selesai (UAS / internal)**
- [ ] Semua fase 4–10 selesai; semua BR memiliki test; test hijau
- [ ] Alur J1–J5 lolos uji manual di mobile dan desktop
- [ ] Uji konkurensi kuota lolos
- [ ] Audit keamanan internal (checklist ARCHITECTURE §13) bersih
- [ ] Pedoman Penyelenggara dan draf Privasi/Syarat tersedia

**Gate 3 — Pilot tertutup**
- [ ] Hosting staging/production siap, HTTPS, backup, queue worker, cron
- [ ] Email nyata terkirim; uji pemulihan backup sukses
- [ ] UAT lolos (§5); perbaikan temuan kritis selesai
- [ ] Penanggung jawab data + kanal bantuan aktif
- [ ] Persetujuan/dukungan kampus (minimal lisan terdokumentasi)
- [ ] PHP ≥ 8.5.12 dan semua dependensi bebas CVE kritis (`composer audit`, `npm audit`)

**Gate 4 — Rilis publik ke mahasiswa**
- [ ] Hasil pilot ditinjau: waktu verifikasi, error, saran
- [ ] Fitur "Laporkan" dan SOP moderasi aktif
- [ ] Uji beban sesuai angka G-29 lolos
- [ ] Minimal dua Superadmin; dokumen serah terima ada
- [ ] Materi sosialisasi siap; 3–5 event nyata sudah terbit

---

## 5. Pilot dan UAT

### 5.1 UAT (sebelum pilot)
- **Peserta uji:** 5 mahasiswa (campur prodi, termasuk 1 eksternal) dan 3 panitia (kakak tingkat dari ormawa berbeda).
- **Skrip tugas (tanpa dipandu):**
  1. Temukan event ber-SKP untuk prodimu dan bagikan link ke WhatsApp.
  2. Daftar event gratis; daftar event berbayar dengan unggah bukti.
  3. (Panitia) buat event berbayar khusus prodi tertentu, publikasikan, verifikasi 5 bukti (satu duplikat, satu buram), cetak daftar hadir.
  4. (Peserta) perbaiki bukti yang diminta revisi; batalkan satu pendaftaran.
  5. (Superadmin) setujui pengajuan penyelenggara; sembunyikan event bermasalah.
- **Yang diamati:** waktu per tugas, titik bingung, pesan galat yang tidak dimengerti, masalah di ponsel.
- **Kriteria lulus:** 80% tugas selesai tanpa bantuan; tidak ada galat yang membuat data salah; waktu daftar < 60 detik; waktu verifikasi < 15 detik/bukti.

### 5.2 Pilot
- 1 organisasi (OASE) + 1 himpunan prodi; 1–2 event nyata (satu gratis, satu berbayar).
- **Google Form tetap sebagai cadangan** (link disiapkan) selama pilot.
- Setelah pilot: rapat evaluasi 30 menit dengan panitia; catat metrik (jumlah pendaftar, waktu verifikasi, error, kepuasan 1–5).
- Keputusan lanjut/ubah/hentikan berdasarkan kriteria Gate 4.

### 5.3 Uji beban (isi angka setelah G-29)
Skenario: pendaftaran event populer dibuka jam tertentu (lonjakan). Target awal usulan: **300 pendaftaran dalam 5 menit** pada satu event dengan kuota 100 → hasil: tepat 100 aktif, sisanya "Kuota penuh", tanpa error 500, waktu respons < 2 detik di persentil 95. Alat: skrip paralel sederhana (`k6`/`ab`/skrip PHP) di staging.

---

## 6. Keberlanjutan (setelah tim lulus)
- **Dokumen serah terima:** akses Superadmin, domain, hosting, backup, kredensial SMTP, cara deploy, kontak kampus.
- **Penerus:** ajak adik tingkat/organisasi (mis. himpunan TI) menjadi tim pengelola; latih lewat `README`, `CONTRIBUTING`, dan tracker.
- **Pemeliharaan rutin:** pembaruan keamanan PHP/Laravel (pantau pengumuman), `composer audit` bulanan, uji pemulihan backup bulanan, tinjauan log moderasi, pembersihan akun/berkas sesuai retensi.
- **Model pendanaan:** tentukan sumber biaya (kampus/organisasi/sponsor) dan **jangan** menambahkan iklan atau menjual data tanpa kesepakatan tertulis.

---

## Lampiran A — Kerangka Kebijakan Privasi (draf; perlu ditinjau pihak berwenang)
1. **Siapa kami** dan kontak resmi (pengendali data).
2. **Data yang dikumpulkan:** nama, email, NIM, nomor WhatsApp, asal institusi, bukti pembayaran, data pendaftaran, log aktivitas penting.
3. **Tujuan:** menjalankan pendaftaran event, verifikasi kelayakan peserta, verifikasi pembayaran, komunikasi status, keamanan platform.
4. **Dasar dan persetujuan:** persetujuan eksplisit saat registrasi dan saat mendaftar event.
5. **Siapa yang melihat:** pengguna sendiri, panitia event yang didaftari, Superadmin (tabel di PRD §11).
6. **Penyimpanan dan keamanan:** enkripsi sandi, penyimpanan privat bukti bayar, pembatasan akses, enkripsi data tertentu.
7. **Retensi:** bukti bayar dihapus 90 hari setelah event berakhir; akun belum terverifikasi dihapus 7 hari; log dipertahankan untuk audit.
8. **Hak pengguna:** akses, koreksi (NIM lewat admin), penghapusan akun (dianonimkan), cara mengajukan.
9. **Pihak ketiga:** layanan email, hosting; tidak ada penjualan data; tidak ada pelacak iklan.
10. **Kebocoran data:** langkah dan waktu pemberitahuan.
11. **Perubahan kebijakan** dan tanggal berlaku.

## Lampiran B — Kerangka Pedoman Penyelenggara (1 halaman)
- Event harus nyata, dilaksanakan oleh organisasi terdaftar, informasinya benar (jadwal, harga, syarat).
- Larangan: penipuan, judi, konten dewasa, SARA/ujaran kebencian, penjualan barang tanpa kaitan kegiatan, mengumpulkan data sensitif berlebih.
- Pembayaran: nomor rekening/QRIS atas nama organisasi; cantumkan kebijakan pengembalian dana.
- Wajib memverifikasi bukti secara jujur dan tepat waktu; menjaga kerahasiaan data peserta; tidak membagikan data ke pihak lain.
- Sanksi: peringatan, event disembunyikan, akun/organisasi ditangguhkan.
- Cara melapor dan menghubungi admin.
