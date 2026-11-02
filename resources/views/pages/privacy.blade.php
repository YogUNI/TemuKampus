@extends('layouts.app')

@section('title', 'Kebijakan privasi — TemuKampus')

@section('content')
    <x-doc-page
        title="Kebijakan privasi"
        intro="Kami hanya mengumpulkan data yang benar-benar dibutuhkan untuk mendaftarkanmu ke acara kampus, dan hanya orang yang perlu melihatnya yang bisa membukanya."
        badge="Draf, perlu ditinjau pihak berwenang"
        :toc="[
            ['id' => 'data', 'label' => 'Data yang dikumpulkan'],
            ['id' => 'tujuan', 'label' => 'Tujuan penggunaan'],
            ['id' => 'akses', 'label' => 'Siapa yang melihat'],
            ['id' => 'penyimpanan', 'label' => 'Penyimpanan dan keamanan'],
            ['id' => 'hak', 'label' => 'Hak kamu'],
            ['id' => 'kontak', 'label' => 'Hubungi kami'],
        ]"
    >
        <h2 id="data">Data yang dikumpulkan</h2>
        <p>Data yang kami simpan hanya yang kamu isi sendiri saat mendaftar akun dan saat mendaftar acara:</p>
        <ul>
            <li><strong>Identitas akun:</strong> nama lengkap, alamat email, dan password (disimpan dalam bentuk hash, tidak bisa dibaca siapa pun).</li>
            <li><strong>Data kemahasiswaan:</strong> NIM dan program studi untuk mahasiswa UMB. Program studi dan angkatan diturunkan dari NIM, bukan diketik ulang.</li>
            <li><strong>Kontak:</strong> nomor WhatsApp untuk koordinasi acara.</li>
            <li><strong>Peserta luar UMB:</strong> nama institusi asal.</li>
            <li><strong>Bukti pembayaran:</strong> gambar tangkapan layar atau resi transfer untuk acara berbayar.</li>
            <li><strong>Catatan persetujuan:</strong> waktu kamu menyetujui pembagian data ke panitia saat mendaftar.</li>
        </ul>
        <p>
            Kami <strong>tidak</strong> menyimpan data kartu, tidak memakai payment gateway, dan tidak melacak perilaku
            menjelajahmu di luar situs ini.
        </p>

        <h2 id="tujuan">Tujuan penggunaan</h2>
        <ul>
            <li>Mendaftarkanmu ke acara, menghitung kuota, dan mencegah pendaftaran ganda.</li>
            <li>Memverifikasi pembayaran dan menghubungimu bila bukti bayar perlu diperbaiki.</li>
            <li>Mencatat kehadiran di meja registrasi dan menghitung poin SKP.</li>
            <li>Mengirim email transaksional: status pendaftaran, pengingat acara, dan tautan tiket.</li>
            <li>Menjaga keamanan layanan, termasuk mencatat tindakan moderasi oleh superadmin.</li>
        </ul>
        <p>Kami tidak menjual, menyewakan, atau membagikan datamu untuk iklan.</p>

        <h2 id="akses">Siapa yang melihat datamu</h2>
        <p>Tiga pihak berikut bisa melihat data peserta, dan hanya untuk acara yang bersangkutan:</p>

        <table>
            <thead>
                <tr>
                    <th scope="col">Data</th>
                    <th scope="col">Kamu</th>
                    <th scope="col">Panitia acara</th>
                    <th scope="col">Superadmin</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">Nama, email</th>
                    <td>Ya</td>
                    <td>Ya</td>
                    <td>Ya</td>
                </tr>
                <tr>
                    <th scope="row">NIM, nomor WhatsApp</th>
                    <td>Ya</td>
                    <td>Ya</td>
                    <td>Ya</td>
                </tr>
                <tr>
                    <th scope="row">Bukti pembayaran</th>
                    <td>Ya</td>
                    <td>Ya</td>
                    <td>Ya</td>
                </tr>
                <tr>
                    <th scope="row">Pengunjung lain</th>
                    <td>Tidak</td>
                    <td>Tidak</td>
                    <td>Tidak</td>
                </tr>
            </tbody>
        </table>

        <p>
            Nama organisasi dan daftar acara bersifat publik, tetapi daftar peserta tidak pernah ditampilkan ke publik.
            Nomor WhatsApp dan NIM tidak muncul di halaman mana pun yang bisa diakses tanpa masuk.
        </p>

        <h2 id="penyimpanan">Penyimpanan dan keamanan</h2>
        <ul>
            <li>Berkas bukti pembayaran disimpan di penyimpanan privat, bukan di folder publik. Aksesnya lewat tautan yang memeriksa hak akses lebih dulu.</li>
            <li>Berkas bukti pembayaran dihapus paling lama <strong>{{ $retentionDays }} hari</strong> setelah acara berakhir. Riwayat pendaftaran tetap tersimpan tanpa berkas bukti.</li>
            <li>Password disimpan sebagai hash, bukan teks biasa.</li>
            <li>Akses panitia dibatasi pada organisasi yang mengelola acara tersebut.</li>
            <li>Seluruh lalu lintas data dilindungi HTTPS saat situs berjalan di lingkungan produksi.</li>
        </ul>

        <h2 id="hak">Hak kamu</h2>
        <ul>
            <li><strong>Melihat dan memperbaiki</strong> data profilmu sendiri kapan saja dari halaman Profil.</li>
            <li><strong>Meminta penghapusan akun.</strong> Akun dianonimkan dan riwayat pendaftaran tetap ada tanpa data pribadi, karena dibutuhkan untuk laporan acara.</li>
            <li><strong>Menarik persetujuan.</strong> Kamu bisa berhenti menggunakan layanan, tetapi pendaftaran acara yang sedang berjalan menjadi tidak dapat diproses.</li>
            <li><strong>Bertanya tentang data.</strong> Hubungi admin bila ingin tahu data apa saja yang tersimpan atas namamu.</li>
        </ul>

        <h2 id="kontak">Hubungi kami</h2>
        <p>
            Pertanyaan tentang data pribadi bisa dikirim ke
            <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
            Bila perubahan kebijakan ini menyangkut cara kami memperlakukan datamu, perubahan akan diumumkan di situs
            sebelum berlaku.
        </p>
        <p>
            Aturan pemakaian layanan dijelaskan terpisah di
            <a href="{{ route('pages.terms') }}">Ketentuan layanan</a>.
        </p>
    </x-doc-page>
@endsection
