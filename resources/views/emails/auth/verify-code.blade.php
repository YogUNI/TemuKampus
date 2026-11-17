{{-- Email verifikasi akun. Kerangka visual ada di emails/layouts/branded. --}}
@include('emails.layouts.branded', [
    'pageTitle' => 'Verifikasi Email TemuKampus',
    'badge' => 'VERIFIKASI EMAIL',
    'heading' => 'Satu langkah lagi, '.($name ?? 'Kawan Kampus'),
    'intro' => 'Masukkan kode di bawah ini pada halaman verifikasi TemuKampus untuk mengaktifkan akunmu.',
    'codeLabel' => 'KODE VERIFIKASI',
    'code' => $code,
    'codeNote' => 'Berlaku 60 menit · hanya bisa dipakai sekali',
    'actionLabel' => 'Verifikasi Email Saya',
    'actionUrl' => $url,
    'noteTitle' => 'Bukan kamu yang mendaftar?',
    'noteBody' => 'Abaikan email ini — akun tidak akan aktif tanpa kode di atas.',
])
