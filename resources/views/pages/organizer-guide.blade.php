@extends('layouts.app')

@section('title', 'Panduan penyelenggara — TemuKampus')

@section('content')
    <x-doc-page
        title="Panduan penyelenggara"
        intro="Untuk pengurus ormawa, UKM, dan UKK UMB: cara mengajukan organisasi, menerbitkan acara, memverifikasi pembayaran, dan menandai kehadiran peserta."
        :toc="[
            ['id' => 'alur', 'label' => 'Alur jadi penyelenggara'],
            ['id' => 'acara', 'label' => 'Membuat acara'],
            ['id' => 'pembayaran', 'label' => 'Verifikasi pembayaran'],
            ['id' => 'kehadiran', 'label' => 'Daftar hadir dan check-in'],
            ['id' => 'aturan', 'label' => 'Aturan yang perlu diingat'],
            ['id' => 'bantuan', 'label' => 'Butuh bantuan'],
        ]"
    >
        <h2 id="alur">Alur jadi penyelenggara</h2>

        <ol class="not-prose mt-4 grid gap-3">
            @foreach ([
                ['Ajukan organisasi', 'Isi nama organisasi, jenisnya (ormawa, UKM, atau UKK), fakultas, kontak resmi, dan deskripsi singkat. Pengajuan dikirim dari halaman Ajukan penyelenggara.'],
                ['Tunggu verifikasi superadmin', 'Superadmin memeriksa pengajuan sebelum organisasi boleh menerbitkan acara. Selama menunggu, kamu belum bisa membuat acara.'],
                ['Buat acara lewat wizard empat langkah', 'Info dasar dan poster, jadwal dan lokasi, biaya serta kuota, lalu kelayakan peserta. Setiap langkah bisa disimpan sebagai draf.'],
                ['Pratinjau, lalu publikasikan', 'Periksa tampilannya seperti yang akan dilihat peserta. Setelah publikasi, acara muncul di katalog.'],
                ['Verifikasi pembayaran', 'Pendaftaran berbayar masuk ke antrean verifikasi. Setujui, minta revisi dengan catatan, atau tolak.'],
                ['Tandai kehadiran di hari-H', 'Buka daftar peserta, cocokkan kode tiket, lalu tandai hadir. Daftar hadir juga bisa dicetak atau diekspor.'],
            ] as $index => $step)
                <li class="flex items-start gap-3.5 rounded-[14px] border-[1.5px] border-ink-200 bg-surface p-4">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-cobalt-500 font-display text-[14px] font-extrabold text-white">
                        {{ $index + 1 }}
                    </span>
                    <span>
                        <span class="block font-display text-[16px] font-extrabold tracking-[-0.01em] text-ink-900">{{ $step[0] }}</span>
                        <span class="mt-0.5 block text-[15px] leading-relaxed text-ink-700">{{ $step[1] }}</span>
                    </span>
                </li>
            @endforeach
        </ol>

        <h2 id="acara">Membuat acara</h2>
        <p>Yang perlu disiapkan sebelum menekan publikasi:</p>
        <ul>
            <li><strong>Poster</strong> (opsional, maksimal {{ intdiv($maxPosterKb, 1024) }} MB). Tanpa poster, sistem memakai komposisi geometris dengan judul acara.</li>
            <li><strong>Judul dan ringkasan</strong> yang menjelaskan isi acara, bukan sekadar nama kegiatan.</li>
            <li><strong>Jadwal</strong> mulai dan selesai, plus jendela pendaftaran bila berbeda dari bawaan.</li>
            <li><strong>Format</strong> luring, daring, atau hibrida. Acara daring memerlukan tautan sesi; tautan itu hanya terbuka untuk peserta terkonfirmasi.</li>
            <li><strong>Kuota</strong> peserta. Kuota kosong berarti tidak dibatasi.</li>
            <li><strong>Biaya</strong>: gratis, atau berbayar dengan rekening tujuan, nama pemilik rekening, dan pilihan kode unik.</li>
            <li><strong>Kelayakan peserta</strong>: publik, khusus UMB, atau terbatas pada fakultas/program studi tertentu dengan rentang angkatan.</li>
            <li><strong>SKP dan sertifikat</strong> bila acara menyediakannya.</li>
        </ul>

        <h3>Soal kode unik</h3>
        <p>
            Kode unik tiga digit ditambahkan ke harga supaya panitia mudah mencocokkan mutasi rekening. Kode ini dipesan
            per peserta dan berumur terbatas, jadi jangan mematikannya kecuali kamu punya cara lain untuk mencocokkan
            pembayaran.
        </p>

        <h2 id="pembayaran">Verifikasi pembayaran</h2>
        <ul>
            <li>Setiap pendaftaran berbayar membawa satu berkas bukti transfer (JPG, PNG, atau WebP, maksimal {{ intdiv($maxProofKb, 1024) }} MB).</li>
            <li>Berkas disimpan di penyimpanan privat. Kamu membukanya lewat tautan yang memeriksa hak akses, bukan URL publik.</li>
            <li><strong>Setujui</strong> bila nominal dan tujuan transfer sesuai. Status peserta menjadi terkonfirmasi dan tiketnya aktif.</li>
            <li><strong>Minta revisi</strong> bila bukti tidak terbaca atau nominalnya kurang. Catatan wajib diisi karena akan dibaca peserta di halaman tiket.</li>
            <li><strong>Tolak</strong> bila pembayaran tidak sah. Penolakan bersifat final untuk acara tersebut.</li>
            <li>Verifikasi manual ini bukan pekerjaan otomatis — peserta menunggu kabar darimu, jadi jangan biarkan antrean menumpuk.</li>
        </ul>

        <h2 id="kehadiran">Daftar hadir dan check-in</h2>
        <ul>
            <li>Peserta menunjukkan kode tiket. Cocokkan kode itu dengan nama dan NIM di daftar peserta.</li>
            <li>Tandai hadir dari panel acara; waktu check-in tercatat dan menjadi dasar pencatatan SKP.</li>
            <li>Daftar hadir bisa dicetak sebagai PDF untuk meja registrasi, atau diekspor sebagai CSV untuk rekap.</li>
            <li>Peserta yang dibatalkan atau ditolak tidak muncul sebagai peserta aktif.</li>
        </ul>

        <h2 id="aturan">Aturan yang perlu diingat</h2>
        <ul>
            <li>Kuota dihitung dari pendaftaran berstatus menunggu verifikasi, perlu revisi, dan terkonfirmasi.</li>
            <li>Acara tercatat atas nama organisasi, bukan atas nama akun pribadi pengurus.</li>
            <li>Data peserta hanya boleh dipakai untuk acara yang bersangkutan. Jangan mengunduh lalu menyebarkan bukti bayar di luar keperluan verifikasi.</li>
            <li>Perubahan jadwal, lokasi, atau harga setelah acara terbit sebaiknya diumumkan ke peserta lewat grup peserta.</li>
            <li>Acara yang melanggar aturan kampus dapat disembunyikan atau dibatalkan oleh superadmin, dan tindakan itu tercatat di log moderasi.</li>
        </ul>

        <h2 id="bantuan">Butuh bantuan</h2>
        <p>
            Pertanyaan teknis seputar pengajuan organisasi atau panel panitia bisa dikirim ke
            <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
            Untuk pertanyaan umum peserta, lihat <a href="{{ route('pages.help') }}">Pusat bantuan</a>.
        </p>

        @auth
            <p>
                <a href="{{ url('/ajukan-penyelenggara') }}">Ajukan organisasi sekarang</a>.
            </p>
        @else
            <p>
                <a href="{{ url('/register') }}">Buat akun</a> dulu, lalu ajukan organisasimu dari halaman Ajukan penyelenggara.
            </p>
        @endauth
    </x-doc-page>
@endsection
