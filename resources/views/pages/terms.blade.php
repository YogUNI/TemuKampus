@extends('layouts.app')

@section('title', 'Ketentuan layanan — TemuKampus')

@section('content')
    <x-doc-page
        title="Ketentuan layanan"
        intro="Aturan main pemakaian TemuKampus, baik sebagai peserta maupun sebagai penyelenggara acara kampus."
        badge="Draf, perlu ditinjau pihak berwenang"
        :toc="[
            ['id' => 'akun', 'label' => 'Akun dan kelayakan'],
            ['id' => 'pendaftaran', 'label' => 'Pendaftaran dan kuota'],
            ['id' => 'pembayaran', 'label' => 'Pembayaran manual'],
            ['id' => 'pembatalan', 'label' => 'Pembatalan dan dana'],
            ['id' => 'tiket', 'label' => 'Tiket dan kehadiran'],
            ['id' => 'penyelenggara', 'label' => 'Kewajiban penyelenggara'],
            ['id' => 'larangan', 'label' => 'Yang tidak boleh dilakukan'],
            ['id' => 'perubahan', 'label' => 'Perubahan ketentuan'],
        ]"
    >
        <h2 id="akun">Akun dan kelayakan</h2>
        <ul>
            <li>Satu akun untuk satu orang. Akun tidak boleh dipindahtangankan.</li>
            <li>Data yang kamu isi harus benar. NIM hanya boleh dipakai oleh pemiliknya.</li>
            <li>Email harus diverifikasi sebelum kamu bisa mendaftar acara.</li>
            <li>Peserta luar UMB bisa mendaftar pada acara dengan audiens publik. Acara khusus UMB memerlukan NIM yang valid.</li>
        </ul>

        <h2 id="pendaftaran">Pendaftaran dan kuota</h2>
        <ul>
            <li>Satu akun hanya bisa punya satu pendaftaran aktif per acara.</li>
            <li>Kuota dihitung dari pendaftaran berstatus menunggu verifikasi, perlu revisi, dan terkonfirmasi.</li>
            <li>Pendaftaran yang ditolak bersifat final untuk acara tersebut.</li>
            <li>Bila syarat audiens acara tidak terpenuhi, sistem menolak pendaftaran meskipun kuota masih tersedia.</li>
            <li>Panitia berhak menutup pendaftaran lebih awal bila kuota terisi.</li>
        </ul>

        <h2 id="pembayaran">Pembayaran manual</h2>
        <ul>
            <li>TemuKampus tidak memproses pembayaran. Peserta mentransfer langsung ke rekening yang ditampilkan panitia.</li>
            <li>Acara berbayar dapat menambahkan kode unik. Nominal yang ditransfer harus persis sebesar total yang tertera.</li>
            <li>Bukti transfer wajib diunggah sebagai bagian dari pendaftaran, maksimal 4 MB per berkas.</li>
            <li>Panitia memverifikasi secara manual, umumnya dalam 1×24 jam. Status terbaru selalu terlihat di halaman tiket.</li>
            <li>Panitia dapat meminta revisi bukti dengan catatan. Pengiriman ulang dibatasi lima kali per pendaftaran.</li>
        </ul>

        <h2 id="pembatalan">Pembatalan dan pengembalian dana</h2>
        <ul>
            <li>Peserta dapat membatalkan pendaftaran sendiri sebelum acara dimulai. Setelah acara berjalan, pembatalan tidak tersedia.</li>
            <li>Kursi yang dibatalkan kembali ke kuota acara.</li>
            <li>Kebijakan pengembalian dana sepenuhnya ditentukan penyelenggara acara. TemuKampus tidak memegang dana peserta.</li>
            <li>Pendaftaran yang ditolak panitia tidak diproses lebih lanjut; hubungi penyelenggara untuk urusan dana.</li>
        </ul>

        <h2 id="tiket">Tiket dan kehadiran</h2>
        <ul>
            <li>Setiap pendaftaran mendapat satu kode tiket unik. Kode ini bukan bukti identitas dan tidak boleh dibagikan ke orang lain.</li>
            <li>Kehadiran diverifikasi panitia di meja registrasi dengan mencocokkan nama, NIM, dan kode tiket.</li>
            <li>Poin SKP hanya dicatat setelah kehadiran diverifikasi.</li>
            <li>Tautan grup WhatsApp dan tautan sesi daring hanya terbuka untuk pendaftaran berstatus terkonfirmasi.</li>
        </ul>

        <h2 id="penyelenggara">Kewajiban penyelenggara</h2>
        <ul>
            <li>Acara diterbitkan atas nama organisasi, bukan atas nama akun pribadi.</li>
            <li>Informasi acara — jadwal, lokasi, harga, kuota, dan syarat peserta — harus akurat dan diperbarui bila berubah.</li>
            <li>Data peserta hanya boleh dipakai untuk keperluan acara yang bersangkutan, tidak untuk promosi atau dibagikan ke pihak lain.</li>
            <li>Bukti pembayaran peserta tidak boleh diunduh lalu disebarkan di luar keperluan verifikasi.</li>
            <li>Penyelenggara wajib menanggapi permintaan revisi dan pertanyaan peserta dalam waktu yang wajar.</li>
        </ul>

        <h2 id="larangan">Yang tidak boleh dilakukan</h2>
        <ul>
            <li>Mendaftar dengan data palsu, atau memakai NIM dan identitas orang lain.</li>
            <li>Mengunggah bukti pembayaran yang dimanipulasi atau bukan milik sendiri.</li>
            <li>Membuat banyak akun untuk memesan kuota acara.</li>
            <li>Mengambil data peserta lain dengan cara apa pun, termasuk menyalahgunakan akses panitia.</li>
            <li>Mengganggu layanan, termasuk percobaan akses tidak sah dan pengiriman otomatis massal.</li>
        </ul>
        <p>Pelanggaran dapat berujung pada penonaktifan akun, pembatalan pendaftaran, atau pencabutan akses panitia.</p>

        <h2 id="perubahan">Perubahan ketentuan</h2>
        <p>
            Ketentuan ini dapat diperbarui mengikuti perubahan fitur dan aturan kampus. Versi terbaru selalu ada di
            halaman ini. Untuk pertanyaan, hubungi <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
            Cara kami memperlakukan data pribadi dijelaskan di
            <a href="{{ route('pages.privacy') }}">Kebijakan privasi</a>.
        </p>
    </x-doc-page>
@endsection
