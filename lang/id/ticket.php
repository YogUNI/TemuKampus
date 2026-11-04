<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tiket saya (F-21)
    |--------------------------------------------------------------------------
    */

    'title' => 'Tiket saya',
    'subtitle' => 'Semua pendaftaranmu ada di sini. Tunjukkan kode tiket saat masuk acara.',
    'tabs_label' => 'Kelompok tiket',

    'tabs' => [
        'akan-datang' => 'Akan datang',
        'menunggu' => 'Menunggu',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ],

    'revision' => 'Panitia minta bukti baru: :note',
    'revision_badge' => ':count perlu revisi',
    'revision_note' => 'Panitia minta bukti baru untuk pendaftaranmu.',
    'revision_alert' => ':count tiket menunggu kamu kirim ulang bukti bayarnya.',
    'revision_alert_link' => 'Lihat yang perlu revisi',
    'count_label' => ':count tiket',

    // Label aksi pada kartu tiket di daftar (F-21).
    'action_open' => 'Buka tiket',
    'action_status' => 'Cek status',
    'action_fix' => 'Perbaiki Bukti',
    'action_view' => 'Lihat detail',
    'stamp_past' => 'Selesai',

    'empty' => [
        'akan-datang' => [
            'title' => 'Belum ada tiket yang akan datang',
            'body' => 'Cari event yang seru dulu. Tiket muncul di sini setelah panitia memverifikasi pendaftaranmu.',
        ],
        'menunggu' => [
            'title' => 'Tidak ada yang menunggu verifikasi',
            'body' => 'Pendaftaran yang masih diperiksa panitia akan muncul di sini.',
        ],
        'selesai' => [
            'title' => 'Belum ada acara yang selesai',
            'body' => 'Tiket acara yang sudah lewat tersimpan di sini, lengkap dengan riwayat statusnya.',
        ],
        'dibatalkan' => [
            'title' => 'Tidak ada pendaftaran yang dibatalkan',
            'body' => 'Pendaftaran yang kamu batalkan atau ditolak panitia akan tercatat di sini.',
        ],
    ],

    'browse' => 'Cari event',

    'detail_heading' => 'Tiket :title',

    'stepper' => [
        'submitted' => 'Terkirim',
        'verifying' => 'Diverifikasi',
        'confirmed' => 'Terkonfirmasi',
        'attended' => 'Hadir',
    ],

    'detail' => [
        'ticket_code' => 'Kode Tiket',
        'show_at_door' => 'Tunjukkan kode ini saat registrasi masuk acara.',
        'copy_code' => 'Salin Kode',
        'copied' => 'Tersalin!',
        'print' => 'Cetak Tiket',
        'my_tickets' => 'Tiket Saya',
        'view_event' => 'Detail Acara',
        'cancel_registration' => 'Batalkan Pendaftaran',
        're_register' => 'Daftar Lagi',
        'participant' => 'Nama Peserta',
        'study_program' => 'Program Studi',
        'nim' => 'NIM',
        'email' => 'Email',
        'phone' => 'No. WhatsApp',
        'event_info' => 'Informasi Acara',
        'date' => 'Tanggal Pelaksanaan',
        'time' => 'Waktu',
        'location' => 'Lokasi',
        'online_meeting' => 'Pertemuan Online',
        'wa_group' => 'Grup WhatsApp Peserta',
        'wa_group_help' => 'Bergabunglah ke grup WhatsApp untuk koordinasi dan informasi teknis acara.',
        'wa_btn' => 'Gabung grup WhatsApp',
        'meeting_btn' => 'Masuk sesi online',
        'calendar' => 'Tambah ke Kalender',
        'proof_title' => 'Bukti Pembayaran',
        'proof_transfer' => 'Bukti Transfer',
        'proof_uploaded' => 'Diunggah pada :time',
        'amount_transferred' => 'Total Pembayaran',
        'transferred' => 'Ditransfer',
        'event_cancelled_title' => 'Acara ini dibatalkan oleh penyelenggara',
        'event_cancelled_default' => 'Mohon maaf atas ketidaknyamanannya.',
        'event_cancelled_note' => 'Tiket tidak berlaku lagi. Panitia sudah mengabari lewat email.',
        'unique_code' => 'Termasuk kode unik :code',
        'verified_within' => 'Biasanya panitia memverifikasi dalam 1×24 jam.',
        'verifying_title' => 'Menunggu verifikasi',
        'verified_on' => 'Diverifikasi :date',
        'revision_title' => 'Bukti Bayar Perlu Diperbaiki',
        'revision_help' => 'Panitia meminta bukti baru agar pendaftaranmu bisa diverifikasi.',
        'resubmit_btn' => 'Kirim Bukti Baru',
        'resubmit_modal_title' => 'Kirim Bukti Pembayaran Baru',
        'resubmit_modal_help' => 'Unggah foto atau tangkapan layar bukti transfer yang jelas (JPG, PNG, atau WebP, maks. 4 MB).',
        'resubmit_modal_submit' => 'Kirim Bukti Baru',
        'resubmit_limit_reached' => 'Batas pengiriman ulang bukti tercapai (5 kali). Silakan hubungi panitia penyelenggara bila ada kendala pembayaran.',
        'resubmit_count_badge' => 'Pengiriman ke-:current dari :max',
        'rejected_title' => 'Pendaftaran Tidak Disetujui',
        'rejected_help' => 'Pendaftaranmu ditolak oleh panitia penyelenggara.',
        'rejected_note' => 'Catatan Panitia: :note',
        'rejected_contact' => 'Silakan hubungi panitia penyelenggara bila ada pertanyaan:',
        'cancelled_title' => 'Pendaftaran Dibatalkan',
        'cancelled_help' => 'Pendaftaran ini telah dibatalkan.',
        'cannot_cancel_started' => 'Pendaftaran tidak dapat dibatalkan karena acara sudah dimulai.',
        'cancel_modal_title' => 'Batalkan pendaftaran?',
        'cancel_modal_confirm' => 'Apakah kamu yakin ingin membatalkan pendaftaran untuk acara :title?',
        'cancel_modal_paid_notice' => 'Pembayaran tidak dikembalikan otomatis. Hubungi panitia untuk pengembalian dana.',
        'cancel_modal_quota_notice' => 'Setelah dibatalkan, kuota tiketmu akan dilepaskan.',
        'cancel_modal_submit' => 'Batalkan pendaftaran',
        'cancel_modal_back' => 'Kembali',
    ],

    'cancel_success' => 'Pendaftaran berhasil dibatalkan.',
    'resubmit_success' => 'Bukti baru terkirim.',

];
