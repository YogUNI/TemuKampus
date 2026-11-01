<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Daftar Hadir - {{ $event->title }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 8mm 12mm 12mm 12mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            line-height: 1.15;
            color: rgb(17, 17, 17);
            margin: 0;
            padding: 0;
        }

        .page {
            position: relative;
        }

        .page-break {
            page-break-after: always;
        }

        /* Header Lembar Pertama */
        .doc-header {
            border-bottom: 1.5px solid rgb(17, 17, 17);
            padding-bottom: 3px;
            margin-bottom: 5px;
        }

        .institution-title {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgb(68, 68, 68);
            margin-bottom: 1px;
        }

        .sheet-title {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgb(17, 17, 17);
            margin: 0 0 2px 0;
        }

        .event-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: rgb(17, 17, 17);
            margin: 0 0 3px 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }

        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
            border: none;
        }

        .meta-label {
            width: 90px;
            color: rgb(85, 85, 85);
            font-weight: bold;
        }

        .meta-colon {
            width: 10px;
            color: rgb(85, 85, 85);
        }

        .meta-value {
            color: rgb(17, 17, 17);
        }

        /* Header Halaman Lanjutan */
        .continuation-header {
            border-bottom: 1px solid rgb(51, 51, 51);
            padding-bottom: 3px;
            margin-bottom: 6px;
        }

        .continuation-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: rgb(51, 51, 51);
            text-transform: uppercase;
        }

        .continuation-sub {
            font-size: 8pt;
            color: rgb(85, 85, 85);
        }

        /* Tabel Daftar Hadir */
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .attendance-table thead {
            display: table-header-group;
        }

        .attendance-table th {
            background-color: rgb(242, 242, 242);
            border: 1px solid rgb(17, 17, 17);
            padding: 3px 5px;
            font-weight: bold;
            text-align: left;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .attendance-table td {
            border: 1px solid rgb(34, 34, 34);
            padding: 2.5px 5px;
            vertical-align: middle;
        }

        .col-no {
            width: 5%;
            text-align: center;
            font-weight: bold;
            color: rgb(51, 51, 51);
        }

        .col-name {
            width: 27%;
        }

        .col-name-primary {
            font-weight: bold;
            color: rgb(17, 17, 17);
        }

        .col-nim {
            width: 15%;
            font-family: 'DejaVu Sans', monospace;
            font-size: 8.5pt;
        }

        .col-prodi {
            width: 18%;
            font-size: 8pt;
            color: rgb(34, 34, 34);
        }

        .col-ttd {
            width: 35%;
            vertical-align: middle;
        }

        .ttd-box {
            width: 100%;
            position: relative;
        }

        .ttd-num-left {
            text-align: left;
            font-size: 7.5pt;
            color: rgb(102, 102, 102);
            padding-left: 2px;
        }

        .ttd-num-right {
            text-align: right;
            font-size: 7.5pt;
            color: rgb(102, 102, 102);
            padding-right: 6px;
        }

        .ttd-dots {
            color: rgb(204, 204, 204);
            letter-spacing: 1px;
        }

        /* Pesan Kosong */
        .empty-row {
            text-align: center;
            padding: 20px;
            font-style: italic;
            color: rgb(102, 102, 102);
        }
    </style>
</head>
<body>
    @php
        $chunks = $registrations->chunk(25);
        $totalChunks = $chunks->count();
        $globalIndex = 0;
    @endphp

    @forelse ($chunks as $pageIndex => $chunk)
        <div class="page {{ ! $loop->last ? 'page-break' : '' }}">
            @if ($pageIndex === 0)
                {{-- Header Utama Acara (Halaman 1) --}}
                <div class="doc-header">
                    <div class="institution-title">
                        UNIVERSITAS MERCU BUANA - SISTEM TEMUKAMPUS
                    </div>
                    <h1 class="sheet-title">DAFTAR HADIR PESERTA</h1>
                    <div class="event-title">{{ $event->title }}</div>

                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">Penyelenggara</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">{{ $organization->name }}</td>
                            <td class="meta-label" style="padding-left: 16px;">Format Acara</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">{{ $event->format->label() }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Waktu Acara</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">
                                {{ $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y, H:i') . ' WIB' : '-' }}
                            </td>
                            <td class="meta-label" style="padding-left: 16px;">Lokasi / Tempat</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">
                                @if ($event->format === \App\Enums\EventFormat::Online)
                                    Daring (Online)
                                @else
                                    {{ $event->location_name ?: '-' }}
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="meta-label">Jumlah Peserta</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">
                                <strong>{{ $totalConfirmed }} orang</strong> (Terkonfirmasi Sah)
                            </td>
                            <td class="meta-label" style="padding-left: 16px;">Urutan Lembar</td>
                            <td class="meta-colon">:</td>
                            <td class="meta-value">
                                {{ $urut === 'nim' ? 'Urut NIM Peserta' : 'Urut Abjad Nama Peserta' }}
                            </td>
                        </tr>
                    </table>
                </div>
            @else
                {{-- Header Ringkas (Halaman 2+) --}}
                <div class="continuation-header">
                    <div class="continuation-title">
                        DAFTAR HADIR PESERTA - {{ $event->title }} (Lanjutan)
                    </div>
                    <div class="continuation-sub">
                        {{ $organization->name }} - {{ $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') : '' }}
                    </div>
                </div>
            @endif

            {{-- Tabel Peserta --}}
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-name">Nama Lengkap</th>
                        <th class="col-nim">NIM</th>
                        <th class="col-prodi">Program Studi / Institusi</th>
                        <th class="col-ttd">Tanda Tangan (TTD)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chunk as $registration)
                        @php
                            $globalIndex++;
                            $user = $registration->user;
                            $nim = $user->isUmbStudent() && $user->nim ? $user->nim : '-';
                            $institution = $user->isUmbStudent()
                                ? ($user->studyProgram ? $user->studyProgram->name : 'Mahasiswa UMB')
                                : ($user->institution_name ?: 'Eksternal');
                        @endphp
                        <tr>
                            <td class="col-no">{{ $globalIndex }}</td>
                            <td class="col-name">
                                <div class="col-name-primary">{{ $user->name }}</div>
                            </td>
                            <td class="col-nim">{{ $nim }}</td>
                            <td class="col-prodi">{{ $institution }}</td>
                            <td class="col-ttd">
                                <div class="ttd-box">
                                    @if ($globalIndex % 2 !== 0)
                                        <div class="ttd-num-left">
                                            {{ $globalIndex }}. <span class="ttd-dots">......................................</span>
                                        </div>
                                    @else
                                        <div class="ttd-num-right">
                                            {{ $globalIndex }}. <span class="ttd-dots">......................................</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        {{-- State Kosong: Belum ada peserta terkonfirmasi --}}
        <div class="page">
            <div class="doc-header">
                <div class="institution-title">
                    UNIVERSITAS MERCU BUANA - SISTEM TEMUKAMPUS
                </div>
                <h1 class="sheet-title">DAFTAR HADIR PESERTA</h1>
                <div class="event-title">{{ $event->title }}</div>

                <table class="meta-table">
                    <tr>
                        <td class="meta-label">Penyelenggara</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $organization->name }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Jumlah Peserta</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">0 orang</td>
                    </tr>
                </table>
            </div>

            <table class="attendance-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-name">Nama Lengkap</th>
                        <th class="col-nim">NIM</th>
                        <th class="col-prodi">Program Studi / Institusi</th>
                        <th class="col-ttd">Tanda Tangan (TTD)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="5" class="empty-row">
                            Belum ada peserta dengan status Terkonfirmasi untuk acara ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforelse
</body>
</html>
