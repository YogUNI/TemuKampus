<?php

/*
|--------------------------------------------------------------------------
| Pesan Domain Pendaftaran
|--------------------------------------------------------------------------
|
| Sumber: docs/07-MESSAGES-AND-EMAILS.md §2 (galat domain) dan §3 (flash/toast).
| Dipakai lewat RegistrationException dan controller, jangan tulis teks langsung
| di controller/view.
|
*/

return [

    'errors' => [
        'PROFILE_INCOMPLETE' => 'Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.',
        'EMAIL_UNVERIFIED' => 'Verifikasi emailmu dulu untuk mendaftar event.',
        'ACCOUNT_SUSPENDED' => 'Akunmu ditangguhkan, jadi belum bisa mendaftar.',
        'EVENT_NOT_PUBLISHED' => 'Event ini belum dibuka.',
        'EVENT_HIDDEN' => 'Event ini sedang tidak tersedia.',
        'EVENT_CANCELLED' => 'Event ini dibatalkan oleh penyelenggara.',
        'EVENT_ENDED' => 'Acara ini sudah selesai.',
        'NOT_OPEN_YET' => 'Pendaftaran dibuka pada :date.',
        'CLOSED' => 'Pendaftaran sudah ditutup.',
        'NOT_ELIGIBLE' => 'Event ini khusus :summary.',
        'NOT_ELIGIBLE_UNKNOWN_PROGRAM' => 'Program studimu belum dikenali sistem. Hubungi admin lewat halaman Bantuan.',
        'ALREADY_REGISTERED' => 'Kamu sudah terdaftar di event ini.',
        'REJECTED_FINAL' => 'Pendaftaranmu ditolak panitia. Hubungi :org kalau ini keliru.',
        'FULL' => 'Kuota sudah penuh. Lihat event lain yang cocok untukmu.',
        'PROOF_REQUIRED' => 'Unggah bukti bayar untuk menyelesaikan pendaftaran.',
        'PROOF_INVALID' => 'Berkas harus berupa gambar JPG, PNG, atau WebP dan maksimal 4 MB.',
        'CONSENT_REQUIRED' => 'Centang persetujuan penggunaan data untuk melanjutkan.',
        'CANNOT_CANCEL_STARTED' => 'Pendaftaran tidak bisa dibatalkan karena acara sudah dimulai.',
        'CANNOT_CANCEL_STATUS' => 'Pendaftaran dengan status ini tidak bisa dibatalkan.',
        'RESUBMIT_NOT_ALLOWED' => 'Bukti baru hanya bisa dikirim ketika panitia meminta revisi.',
        'RESUBMIT_LIMIT' => 'Batas pengiriman ulang bukti tercapai. Hubungi panitia.',
        'INVALID_TRANSITION' => 'Status pendaftaran ini sudah berubah. Muat ulang halaman.',
        'ALREADY_PROCESSED' => 'Sudah diproses oleh :name. Daftar diperbarui.',
        'STORAGE_FAILED' => 'Gagal menyimpan berkas. Coba lagi.',
    ],

    'flash' => [
        'account_created' => 'Akun dibuat. Cek emailmu untuk verifikasi.',
        'profile_saved' => 'Profil disimpan.',
        'password_changed' => 'Password diganti.',
        'verification_resent' => 'Email verifikasi dikirim ulang.',
        'organizer_application_sent' => 'Pengajuanmu terkirim. Kami kabari lewat email.',
        'event_draft_saved' => 'Draf disimpan.',
        'event_published' => 'Dipublikasikan. Bagikan link-nya ke temanmu.',
        'event_cancelled' => 'Event dibatalkan. Peserta dikabari lewat email.',
        'registration_submitted' => 'Pendaftaran terkirim. Tunggu verifikasi panitia.',
        'registration_confirmed' => 'Kamu terdaftar!',
        'registration_cancelled' => 'Pendaftaran dibatalkan.',
        'proof_resubmitted' => 'Bukti baru terkirim.',
        'registration_approved' => 'Disetujui.',
        'bulk_approved' => '%d pendaftaran berhasil disetujui sekaligus.',
        'registration_revision' => 'Revisi diminta.',
        'registration_rejected' => 'Ditolak.',
        'link_copied' => 'Link disalin.',
        'account_suspended' => 'Akun ditangguhkan.',
        'account_activated' => 'Akun diaktifkan.',
        'event_hidden' => 'Event disembunyikan.',
        'event_unhidden' => 'Event ditampilkan kembali.',
        'generic_error' => 'Ada yang salah di sisi kami. Coba lagi sebentar lagi.',
    ],

    'form' => [
        'title' => 'Formulir Pendaftaran',
        'subtitle' => 'Pastikan data dirimu sudah sesuai sebelum mengirim pendaftaran.',
        'back_to_event' => 'Kembali ke detail acara',
        'event_summary' => 'Ringkasan Acara',
        'participant_data' => 'Data Peserta',
        'participant_data_help' => 'Data ini diambil otomatis dari profil akunmu dan dibagikan ke panitia.',
        'edit_profile' => 'Ubah profil',
        'name' => 'Nama Lengkap',
        'email' => 'Alamat Email',
        'phone' => 'Nomor WhatsApp',
        'nim' => 'NIM',
        'study_program' => 'Program Studi',
        'faculty' => 'Fakultas',
        'cohort' => 'Angkatan',
        'external_account' => 'Peserta Umum / Eksternal',
        'payment_instruction' => 'Instruksi Pembayaran',
        'transfer_exact' => 'Transfer persis :amount agar panitia lebih cepat memverifikasi.',
        'unique_code_help' => 'Kode unik :code adalah alat bantu pencocokan mutasi rekening bank.',
        'base_price' => 'Harga tiket',
        'unique_code' => 'Kode unik',
        'total_amount' => 'Total transfer tepat',
        'copy' => 'Salin',
        'copied' => 'Tersalin!',
        'bank' => 'Bank / Saluran',
        'account_number' => 'Nomor Rekening',
        'account_name' => 'Atas Nama',
        'qris_scan' => 'Pindai QRIS',
        'qris_help' => 'Bisa dipindai langsung lewat aplikasi mobile banking atau dompet digital.',
        'proof_title' => 'Bukti Pembayaran',
        'proof_help' => 'Unggah tangkapan layar atau resi transfer (JPG, PNG, atau WebP, maks. 4 MB, resolusi min. 300×300 piksel).',
        'dropzone_prompt' => 'Klik untuk memilih gambar atau seret berkas ke sini',
        'dropzone_change' => 'Ganti berkas',
        'dropzone_remove' => 'Hapus berkas',
        'consent_label' => 'Saya menyetujui data profil saya (nama, NIM, program studi, email, dan nomor WhatsApp) dibagikan kepada panitia :org untuk keperluan pelaksanaan acara ini.',
        'privacy_policy' => 'Kebijakan Privasi',
        'submit_paid' => 'Kirim Pendaftaran',
        'submit_free' => 'Daftar Acara Sekarang',
        'submitting' => 'Mengirim pendaftaran…',
        'already_registered_info' => 'Kamu sudah terdaftar di acara ini.',
        'idempotency_info' => 'Pendaftaranmu sudah berhasil tercatat.',
    ],

];
