# TemuKampus — Katalog Pesan, Label, dan Email

Satu sumber untuk semua teks yang dilihat pengguna. Gaya: ramah, jelas, memakai "kamu", kalimat aktif, sentence case, memberi tahu **cara memperbaiki** (lihat `04-DESIGN.md` §10). Teks disimpan di `lang/id/*.php`; **jangan** menulis teks langsung di controller/view.

## 1. Nama atribut validasi (`lang/id/validation.php` → `attributes`)
| Kunci | Tampil sebagai |
|---|---|
| `name` | nama |
| `email` | email |
| `password` | password |
| `password_confirmation` | konfirmasi password |
| `nim` | NIM |
| `phone` | nomor WhatsApp |
| `institution_name` | asal institusi |
| `title` | judul event |
| `summary` | ringkasan |
| `description` | deskripsi |
| `category_id` | kategori |
| `poster` | poster |
| `start_at` / `end_at` | waktu mulai / waktu selesai |
| `registration_open_at` / `registration_close_at` | pembukaan / penutupan pendaftaran |
| `quota` | kuota |
| `price` | harga |
| `payment_account_number` | nomor rekening |
| `payment_proof` | bukti bayar |
| `skp_points` | poin SKP |
| `wa_group_link` | link grup WhatsApp |
| `online_url` | link meeting |
| `reason` | alasan |
| `review_note` | catatan |

Pesan bawaan Laravel (`required`, `max`, `unique`, dll.) diterjemahkan lengkap; contoh gaya: "`:attribute` wajib diisi.", "`:attribute` maksimal `:max` karakter.", "`:attribute` sudah dipakai."

## 2. Galat domain pendaftaran (`RegistrationException`)
| Kode | Pesan ke pengguna | Tindakan UI |
|---|---|---|
| `PROFILE_INCOMPLETE` | "Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar." | Tautan ke `/profil` |
| `EMAIL_UNVERIFIED` | "Verifikasi emailmu dulu untuk mendaftar event." | Tautan verifikasi |
| `ACCOUNT_SUSPENDED` | "Akunmu ditangguhkan, jadi belum bisa mendaftar." | – |
| `EVENT_NOT_PUBLISHED` | "Event ini belum dibuka." | Kembali ke katalog |
| `EVENT_HIDDEN` | "Event ini sedang tidak tersedia." | Kembali ke katalog |
| `EVENT_CANCELLED` | "Event ini dibatalkan oleh penyelenggara." | – |
| `EVENT_ENDED` | "Acara ini sudah selesai." | – |
| `NOT_OPEN_YET` | "Pendaftaran dibuka pada :date." | – |
| `CLOSED` | "Pendaftaran sudah ditutup." | – |
| `NOT_ELIGIBLE` | "Event ini khusus :summary." (kalimat dari `EligibilitySummary`) | Tautan "Lihat event yang cocok untukmu" |
| `NOT_ELIGIBLE_UNKNOWN_PROGRAM` | "Program studimu belum dikenali sistem. Hubungi admin lewat halaman Bantuan." | Tautan Bantuan |
| `ALREADY_REGISTERED` | "Kamu sudah terdaftar di event ini." | Tautan ke tiket |
| `REJECTED_FINAL` | "Pendaftaranmu ditolak panitia. Hubungi :org kalau ini keliru." | – |
| `FULL` | "Kuota sudah penuh. Lihat event lain yang cocok untukmu." | Tautan katalog |
| `PROOF_REQUIRED` | "Unggah bukti bayar untuk menyelesaikan pendaftaran." | Fokus dropzone |
| `PROOF_INVALID` | "Berkas harus berupa gambar JPG, PNG, atau WebP dan maksimal 4 MB." | Fokus dropzone |
| `CONSENT_REQUIRED` | "Centang persetujuan penggunaan data untuk melanjutkan." | Fokus checkbox |
| `CANNOT_CANCEL_STARTED` | "Pendaftaran tidak bisa dibatalkan karena acara sudah dimulai." | – |
| `CANNOT_CANCEL_STATUS` | "Pendaftaran dengan status ini tidak bisa dibatalkan." | – |
| `RESUBMIT_NOT_ALLOWED` | "Bukti baru hanya bisa dikirim ketika panitia meminta revisi." | – |
| `RESUBMIT_LIMIT` | "Batas pengiriman ulang bukti tercapai. Hubungi panitia." | – |
| `INVALID_TRANSITION` | "Status pendaftaran ini sudah berubah. Muat ulang halaman." | Muat ulang |
| `ALREADY_PROCESSED` | "Sudah diproses oleh :name. Daftar diperbarui." | Segarkan daftar |
| `STORAGE_FAILED` | "Gagal menyimpan berkas. Coba lagi." | – |

## 3. Pesan flash / toast (kata kerja sama dengan label tombol)
| Aksi | Toast |
|---|---|
| Registrasi akun | "Akun dibuat. Cek emailmu untuk verifikasi." |
| Login | (tanpa toast; langsung ke tujuan) |
| Simpan profil | "Profil disimpan." |
| Ganti password | "Password diganti." |
| Kirim ulang verifikasi | "Email verifikasi dikirim ulang." |
| Pengajuan penyelenggara terkirim | "Pengajuanmu terkirim. Kami kabari lewat email." |
| Draf event disimpan | "Draf disimpan." |
| Event dipublikasikan | "Dipublikasikan. Bagikan link-nya ke temanmu." |
| Event dibatalkan | "Event dibatalkan. Peserta dikabari lewat email." |
| Pendaftaran terkirim (berbayar) | "Pendaftaran terkirim. Tunggu verifikasi panitia." |
| Terdaftar (gratis) | "Kamu terdaftar!" |
| Pendaftaran dibatalkan | "Pendaftaran dibatalkan." |
| Bukti baru terkirim | "Bukti baru terkirim." |
| Disetujui / revisi / ditolak | "Disetujui." / "Revisi diminta." / "Ditolak." |
| Link disalin | "Link disalin." |
| Akun disuspend / diaktifkan | "Akun ditangguhkan." / "Akun diaktifkan." |
| Event disembunyikan / ditampilkan | "Event disembunyikan." / "Event ditampilkan kembali." |
| Galat umum 500 | "Ada yang salah di sisi kami. Coba lagi sebentar lagi." |

## 4. Email (semua queued, Bahasa Indonesia)
Header: logo TemuKampus. Tombol utama Cobalt. Footer: "Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? <email bantuan>."

| # | Pemicu | Penerima | Subjek | Isi inti | Tombol |
|---|---|---|---|---|---|
| M1 | Registrasi | User | "Kode verifikasi email TemuKampus" | "Halo :nama, masukkan **kode 6 angka** ini di halaman verifikasi (berlaku 60 menit, sekali pakai) — tautan verifikasi tetap disertakan sebagai cadangan." | Klik tautan verifikasi (cadangan) |
| M2 | Lupa password | User | "Atur ulang password TemuKampus" | "Kami menerima permintaan atur ulang password. Abaikan email ini kalau bukan kamu." | Atur ulang password |
| M3 | Pendaftaran terkirim (berbayar) | Peserta | "Pendaftaran :event diterima" | Ringkasan event, nominal tepat, status "Menunggu verifikasi", "Biasanya diverifikasi dalam 1×24 jam". | Lihat tiket |
| M4 | Terkonfirmasi (gratis/disetujui) | Peserta | "Kamu terdaftar di :event" | Tanggal, lokasi, kode tiket, **link grup WA/URL meeting** (satu-satunya email yang memuatnya), tombol kalender. | Lihat tiket |
| M5 | Minta revisi | Peserta | "Bukti bayar :event perlu diperbaiki" | "Panitia meminta bukti baru: :alasan. Kirim ulang supaya pendaftaranmu bisa diverifikasi." | Kirim bukti baru |
| M6 | Ditolak | Peserta | "Pendaftaran :event tidak dapat dilanjutkan" | Alasan panitia + kontak organisasi. | Lihat tiket |
| M7 | Dibatalkan peserta | Peserta | "Pendaftaran :event dibatalkan" | Konfirmasi + catatan bahwa pengembalian dana diurus panitia (bila berbayar). | Cari event lain |
| M8 | Event dibatalkan | Peserta aktif | ":event dibatalkan" | Alasan + kontak organisasi untuk pengembalian dana. | Lihat event lain |
| M9 | Jadwal berubah | Peserta aktif | "Jadwal :event berubah" | Jadwal lama → baru. | Lihat tiket |
| M10 | Pengajuan disetujui | Pengaju | "Kamu sekarang penyelenggara :org" | Cara membuat event pertama. | Buka panel panitia |
| M11 | Pengajuan ditolak | Pengaju | "Pengajuan penyelenggara belum disetujui" | Catatan Superadmin; boleh ajukan lagi. | Ajukan lagi |
| M12 | Event disembunyikan | Owner organisasi | "Event :event disembunyikan sementara" | Alasan; cara menghubungi admin. | – |
| M13 | Akun ditangguhkan | User | "Akun TemuKampus ditangguhkan" | Alasan; kontak bantuan. | – |
| M14 | Pengumuman massal (v1.5) | Peserta confirmed | "[:event] :judul pengumuman" | Isi dari panitia. | Lihat tiket |

Aturan: tidak ada lampiran; tidak memuat nomor rekening kecuali M3 (nominal tepat tanpa rekening); tidak memuat data pribadi peserta lain; `reply-to` = email kontak organisasi untuk M3–M9 bila ada.

## 5. Dialog konfirmasi
| Aksi | Judul | Isi | Tombol (utama / sekunder) |
|---|---|---|---|
| Batalkan pendaftaran (gratis) | Batalkan pendaftaran? | "Kamu bisa daftar lagi selama pendaftaran masih dibuka." | Batalkan pendaftaran / Kembali |
| Batalkan pendaftaran (berbayar) | Batalkan pendaftaran? | "Pembayaran tidak dikembalikan otomatis. Hubungi panitia untuk pengembalian dana." | Batalkan pendaftaran / Kembali |
| Tolak pendaftaran | Tolak pendaftaran ini? | "Penolakan bersifat final untuk event ini. Untuk bukti yang kurang jelas, pilih Minta revisi." | Tolak / Kembali |
| Batalkan event | Batalkan event? | "Semua peserta akan dikabari. Urus pengembalian dana peserta di luar TemuKampus." | Batalkan event / Kembali |
| Sembunyikan event (SA) | Sembunyikan event? | "Event hilang dari katalog dan pendaftaran baru ditutup. Alasan wajib diisi." | Sembunyikan / Kembali |
| Suspend akun (SA) | Tangguhkan akun? | "Pengguna tidak bisa masuk. Alasan wajib diisi." | Tangguhkan / Kembali |
| Setujui pengajuan | Setujui pengajuan? | "Pengaju menjadi admin :org." | Setujui / Kembali |
| Tinggalkan wizard | Perubahan belum disimpan | "Simpan sebagai draf sebelum pergi?" | Simpan draf / Buang perubahan |

## 6. Empty state
| Konteks | Judul | Isi | Tombol |
|---|---|---|---|
| Katalog tanpa hasil | Belum ada event yang cocok | "Coba hapus filter :nama atau cari kata lain." | Hapus semua filter |
| Beranda tanpa event | Belum ada event | "Punya acara? Ajukan jadi penyelenggara." | Ajukan jadi penyelenggara |
| Tiket Saya kosong | Belum ada tiket | "Cari event yang seru dulu." | Cari event |
| Antrean verifikasi kosong | Semua sudah diverifikasi | "Tidak ada bukti yang menunggu." | Lihat peserta |
| Peserta kosong | Belum ada pendaftar | "Bagikan link event supaya orang bisa mendaftar." | Salin link |
| Event panitia kosong | Belum ada event | "Buat event pertama organisasimu." | Buat event |
| Pengajuan kosong (SA) | Tidak ada pengajuan | "Semua pengajuan sudah ditinjau." | – |
| Log kosong | Belum ada aktivitas | – | – |

## 7. Label enum (satu sumber: method `label()`)
| Enum | Nilai → Label |
|---|---|
| Role | user → Pengguna; admin → Panitia; superadmin → Superadmin |
| AccountType | umb → Mahasiswa UMB; external → Peserta luar UMB; organisasi → Perwakilan organisasi |
| UserStatus | active → Aktif; suspended → Ditangguhkan |
| OrganizationType | bem_universitas → BEM Universitas; dpm → DPM; bem_fakultas → BEM Fakultas; hima → Himpunan Mahasiswa; ukm → UKM; ukk → UKK; kampus → Kampus; lainnya → Lainnya |
| OrganizationStatus | active → Aktif; suspended → Ditangguhkan |
| OrganizationRole | owner → Pemilik; staff → Staf |
| ApplicationStatus | pending → Menunggu; approved → Disetujui; rejected → Ditolak |
| EventStatus | draft → Draf; published → Terbit; cancelled → Dibatalkan |
| EventFormat | offline → Tatap muka; online → Daring; hybrid → Hibrida |
| Audience | public → Terbuka untuk umum; umb_only → Khusus mahasiswa UMB; restricted → Terbatas |
| RegistrationStatus | pending_verification → Menunggu verifikasi; needs_revision → Perlu revisi; confirmed → Terkonfirmasi; rejected → Ditolak; cancelled → Dibatalkan |

## 8. Templat alasan cepat (panitia & superadmin)
- **Minta revisi:** "Bukti buram atau terpotong." · "Nominal tidak sesuai." · "Bukan bukti transfer." · "Nama pengirim tidak terbaca."
- **Tolak:** "Tidak ada pembayaran masuk." · "Bukti terindikasi dipakai peserta lain." · "Tidak memenuhi syarat peserta."
- **Tolak pengajuan penyelenggara:** "Data organisasi belum jelas." · "Sudah ada organisasi serupa." · "Perlu surat tugas pengurus."
- **Sembunyikan event:** "Konten tidak pantas." · "Informasi menyesatkan." · "Melanggar syarat penggunaan." · "Laporan dari pengguna sedang ditinjau."
