<?php

namespace App\Http\Controllers\Public;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Halaman informasi publik (docs/12-UI-VISUAL-ALIGNMENT-PLAN.md V6.1 & V6.2):
 * pusat bantuan, kebijakan privasi, ketentuan layanan, tentang, dan panduan
 * penyelenggara.
 *
 * Semua teks di sini adalah penjelasan perilaku sistem yang sudah berjalan,
 * bukan janji fitur baru. Bila aturan bisnis berubah, halaman ini ikut ditinjau.
 */
class PageController
{
    /**
     * Pusat bantuan dengan pencarian dan saringan kategori sisi server, supaya
     * tetap bekerja tanpa JavaScript dan bisa dibagikan lewat URL.
     */
    public function help(Request $request): View
    {
        $categories = $this->faqCategories();

        $active = (string) $request->query('kategori', '');

        if ($active !== '' && ! in_array($active, array_column($categories, 'slug'), true)) {
            $active = '';
        }

        $query = trim((string) $request->query('q', ''));

        $items = [];

        foreach ($categories as $category) {
            if ($active !== '' && $category['slug'] !== $active) {
                continue;
            }

            foreach ($category['items'] as $item) {
                if ($query !== '' && ! $this->matches($item, $query)) {
                    continue;
                }

                $items[] = $item + ['category' => $category['label']];
            }
        }

        $counts = [];

        foreach ($categories as $category) {
            $counts[$category['slug']] = count($category['items']);
        }

        return view('pages.help', [
            'categories' => $categories,
            'counts' => $counts,
            'items' => $items,
            'active' => $active,
            'query' => $query,
            'total' => array_sum($counts),
            'supportEmail' => config('temukampus.support_email'),
            'replyDays' => (int) config('temukampus.support_reply_days'),
            'retentionDays' => (int) config('temukampus.proof_retention_days'),
        ]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', [
            'retentionDays' => (int) config('temukampus.proof_retention_days'),
            'supportEmail' => config('temukampus.support_email'),
        ]);
    }

    public function terms(): View
    {
        return view('pages.terms', [
            'retentionDays' => (int) config('temukampus.proof_retention_days'),
            'supportEmail' => config('temukampus.support_email'),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function organizerGuide(): View
    {
        return view('pages.organizer-guide', [
            'supportEmail' => config('temukampus.support_email'),
            'maxProofKb' => (int) config('temukampus.max_proof_kb'),
            'maxPosterKb' => (int) config('temukampus.max_poster_kb'),
        ]);
    }

    /**
     * Pencarian sederhana: cocokkan kata kunci pada pertanyaan maupun jawaban.
     *
     * @param  array{q: string, a: string}  $item
     */
    private function matches(array $item, string $query): bool
    {
        $haystack = Str::lower($item['q'].' '.$item['a']);

        foreach (preg_split('/\s+/', Str::lower($query)) ?: [] as $word) {
            if ($word !== '' && ! Str::contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Empat kategori bantuan beserta pertanyaannya (docs/07-MESSAGES-AND-EMAILS.md).
     *
     * @return array<int, array{slug: string, label: string, description: string, icon: string, items: array<int, array{q: string, a: string}>}>
     */
    private function faqCategories(): array
    {
        return [
            [
                'slug' => 'pendaftaran',
                'label' => 'Pendaftaran',
                'description' => 'Cara daftar, syarat, dan pembatalan.',
                'icon' => 'ticket',
                'items' => [
                    [
                        'q' => 'Kenapa pendaftaranku belum terkonfirmasi?',
                        'a' => 'Panitia memverifikasi bukti bayar secara manual, biasanya dalam 1×24 jam. Status terbaru selalu terlihat di halaman tiket, dan kamu juga dikabari lewat email. Selama statusnya masih menunggu verifikasi, tiketmu sudah memesan kursi.',
                    ],
                    [
                        'q' => 'Kenapa tombol daftar tidak bisa ditekan?',
                        'a' => 'Ada beberapa kemungkinan: kamu belum masuk, email belum diverifikasi, profil belum lengkap, kuota acara sudah penuh, pendaftaran belum dibuka atau sudah ditutup, atau akunmu tidak memenuhi syarat audiens acara tersebut.',
                    ],
                    [
                        'q' => 'Bisa daftar lebih dari satu acara?',
                        'a' => 'Bisa. Satu akun berlaku untuk semua acara. Yang dibatasi adalah satu pendaftaran aktif per acara, jadi kamu tidak bisa mendaftar dua kali ke acara yang sama.',
                    ],
                    [
                        'q' => 'Bagaimana cara membatalkan pendaftaran?',
                        'a' => 'Buka halaman tiket, lalu pilih Batalkan pendaftaran. Kursi langsung kembali ke kuota dan status tiket menjadi dibatalkan. Pembatalan hanya bisa dilakukan sebelum acara dimulai.',
                    ],
                    [
                        'q' => 'Apa itu SKP dan kenapa ada acara ber-SKP?',
                        'a' => 'SKP adalah poin kegiatan yang dicatat panitia. Acara ber-SKP menampilkan jumlah poinnya di kartu acara dan di tiketmu. Poin dicatat setelah kehadiranmu diverifikasi di meja registrasi.',
                    ],
                ],
            ],
            [
                'slug' => 'pembayaran',
                'label' => 'Pembayaran',
                'description' => 'Bukti transfer, kode unik, dan revisi.',
                'icon' => 'qr-code',
                'items' => [
                    [
                        'q' => 'Bukti bayar saya diminta revisi, harus bagaimana?',
                        'a' => 'Buka halaman tiket, baca catatan panitia, lalu pilih Kirim Bukti Baru. Unggah gambar baru (JPG, PNG, atau WebP, maksimal 4 MB). Pengiriman ulang dibatasi lima kali per pendaftaran.',
                    ],
                    [
                        'q' => 'Kenapa nominalnya bukan harga tiket?',
                        'a' => 'Acara berbayar menambahkan kode unik tiga digit supaya panitia bisa mencocokkan mutasi rekening bank. Transfer persis sebesar total yang tertera, termasuk kode uniknya.',
                    ],
                    [
                        'q' => 'Apakah data kartu saya disimpan?',
                        'a' => 'Tidak. TemuKampus tidak memakai payment gateway dan tidak menyimpan data kartu. Pembayaran dilakukan dengan transfer manual, dan yang tersimpan hanya gambar bukti transfer.',
                    ],
                    [
                        'q' => 'Siapa yang bisa melihat bukti transfer saya?',
                        'a' => 'Hanya kamu, panitia acara yang bersangkutan, dan superadmin. Berkasnya disimpan di penyimpanan privat dan hanya bisa dibuka lewat tautan yang memeriksa hak akses.',
                    ],
                    [
                        'q' => 'Berapa lama bukti bayar saya disimpan?',
                        'a' => 'Paling lama :days hari setelah acara berakhir, lalu berkasnya dihapus. Riwayat pendaftaran tetap ada tanpa berkas bukti. Detailnya ada di halaman Kebijakan privasi.',
                    ],
                ],
            ],
            [
                'slug' => 'akun',
                'label' => 'Akun dan NIM',
                'description' => 'Profil, NIM, dan akses.',
                'icon' => 'id-card',
                'items' => [
                    [
                        'q' => 'NIM saya sudah dipakai orang lain',
                        'a' => 'NIM bersifat unik dan hanya boleh terikat ke satu akun. Hubungi admin lewat halaman ini dengan menyertakan NIM dan bukti kepemilikan (KTM), supaya admin bisa memeriksa dan memperbaiki datanya.',
                    ],
                    [
                        'q' => 'Program studi saya tidak dikenali sistem',
                        'a' => 'Tiga digit pertama NIM adalah kode program studi, dan dua digit berikutnya adalah angkatan. Kalau kode itu belum terdaftar, pilih program studi yang paling mendekati saat mendaftar lalu hubungi admin agar datanya dilengkapi.',
                    ],
                    [
                        'q' => 'Saya bukan mahasiswa UMB, bisa daftar?',
                        'a' => 'Bisa, untuk acara dengan audiens publik. Saat mendaftar, pilih tipe akun peserta luar UMB dan isi nama institusimu. Acara khusus UMB tetap memerlukan NIM yang valid.',
                    ],
                    [
                        'q' => 'Lupa password, bagaimana?',
                        'a' => 'Di halaman masuk, pilih Lupa password lalu masukkan email akunmu. Tautan pengaturan ulang dikirim ke email tersebut. Kalau emailnya tidak lagi aktif, hubungi admin.',
                    ],
                ],
            ],
            [
                'slug' => 'panitia',
                'label' => 'Jadi panitia',
                'description' => 'Pengajuan organisasi dan kelola acara.',
                'icon' => 'users',
                'items' => [
                    [
                        'q' => 'Bagaimana cara jadi panitia penyelenggara?',
                        'a' => 'Ajukan organisasimu lewat halaman Ajukan penyelenggara. Superadmin memeriksa pengajuan itu, dan setelah disetujui kamu bisa membuat serta mengelola acara organisasi tersebut.',
                    ],
                    [
                        'q' => 'Siapa yang boleh menerbitkan acara?',
                        'a' => 'Ormawa, UKM, dan UKK yang pengajuannya sudah disetujui. Acara selalu tercatat atas nama organisasi, bukan atas nama akun pribadi.',
                    ],
                    [
                        'q' => 'Bagaimana memverifikasi pembayaran peserta?',
                        'a' => 'Semua pendaftaran berbayar masuk ke antrean verifikasi panitia. Dari sana kamu bisa menyetujui, meminta revisi bukti dengan catatan, atau menolak pendaftaran.',
                    ],
                    [
                        'q' => 'Bagaimana mengecek kehadiran peserta?',
                        'a' => 'Buka daftar peserta acara, lalu tandai kehadiran lewat kode tiket peserta. Kehadiran tercatat pada tiket dan menjadi dasar pencatatan SKP.',
                    ],
                ],
            ],
        ];
    }
}
