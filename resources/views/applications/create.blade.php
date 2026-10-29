@extends('layouts.app')

@section('title', 'Ajukan Penyelenggara')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-6">
        <ol class="flex items-center gap-2 text-sm text-ink-500">
            <li>
                <a href="{{ route('home') }}" class="transition-colors hover:text-ink-900">Beranda</a>
            </li>
            <li>
                <x-icon name="chevron-right" :size="14" class="text-ink-400" />
            </li>
            <li class="font-medium text-ink-900" aria-current="page">Ajukan Penyelenggara</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="font-heading text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
            Ajukan Penyelenggara Acara
        </h1>
        <p class="mt-2 text-base text-ink-600">
            Daftarkan peranmu di organisasi mahasiswa untuk mulai mempublikasikan dan mengelola acara kampus di TemuKampus.
        </p>
    </div>

    {{-- Flash Notifications --}}
    @if (session('status'))
        <div role="status" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-100 p-4 text-sm text-mint-900 shadow-sticker">
            <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
            <p class="font-medium">{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-900 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
            <div>
                <p class="font-semibold">Ada kesalahan pada pengajuanmu:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Status Card Jika Sudah Memiliki Pengajuan Terakhir --}}
    @if ($latestApplication)
        @if ($latestApplication->status === \App\Enums\ApplicationStatus::Pending)
            {{-- KARTU STATUS: PENDING (F-07) --}}
            <div class="rounded-card border-[1.5px] border-amber-300 bg-amber-50/60 p-6 shadow-card sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200/80 pb-4">
                    <div class="flex items-center gap-2.5">
                        <x-badge tone="amber" icon="clock">Menunggu Ditinjau</x-badge>
                        <span class="text-xs text-ink-500">
                            Diajukan pada {{ $latestApplication->created_at?->translatedFormat('d F Y, H:i') }} WIB
                        </span>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <h2 class="font-heading text-lg font-bold text-ink-900">
                            Pengajuan Penyelenggara Sedang Ditinjau
                        </h2>
                        <p class="mt-1 text-sm text-ink-600">
                            Pengajuanmu sedang dalam proses verifikasi oleh tim Superadmin TemuKampus.
                        </p>
                    </div>

                    <div class="rounded-control border-[1.5px] border-amber-200 bg-surface p-4 text-sm">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <span class="block text-xs font-medium text-ink-500">Tujuan Pengajuan:</span>
                                <span class="font-semibold text-ink-900">
                                    @if ($latestApplication->organization)
                                        {{ $latestApplication->organization->name }}
                                        <span class="text-xs font-normal text-ink-500">({{ $latestApplication->organization->type->label() }})</span>
                                    @else
                                        {{ $latestApplication->proposed_org_name }}
                                        <span class="text-xs font-normal text-ink-500">({{ $latestApplication->proposed_org_type?->label() }})</span>
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="block text-xs font-medium text-ink-500">Jenis Permohonan:</span>
                                <span class="font-medium text-ink-800">
                                    {{ $latestApplication->organization ? 'Bergabung ke organisasi yang ada' : 'Mendaftarkan organisasi baru' }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 border-t border-ink-100 pt-3">
                            <span class="block text-xs font-medium text-ink-500">Alasan & Peran:</span>
                            <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-ink-800">{{ $latestApplication->reason }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-control border border-ink-200 bg-surface-100 p-3.5 text-xs text-ink-700">
                        <x-icon name="info" :size="16" class="mt-0.5 shrink-0 text-cobalt-600" />
                        <p>
                            Pengajuan ditinjau admin TemuKampus. Biasanya membutuhkan <strong>1–2 hari kerja</strong>. Kamu akan menerima pemberitahuan email segera setelah pengajuan diproses.
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($latestApplication->status === \App\Enums\ApplicationStatus::Approved)
            {{-- KARTU STATUS: APPROVED (F-07) --}}
            <div class="mb-8 rounded-card border-[1.5px] border-mint-400 bg-mint-50/60 p-6 shadow-card sm:p-8">
                <div class="flex items-center gap-2">
                    <x-badge tone="mint" icon="check">Disetujui</x-badge>
                    <span class="text-xs text-ink-500">
                        Disetujui pada {{ $latestApplication->reviewed_at?->translatedFormat('d F Y') ?? 'baru-baru ini' }}
                    </span>
                </div>

                <div class="mt-4">
                    <h2 class="font-heading text-lg font-bold text-ink-900">
                        Kamu Sudah Menjadi Penyelenggara
                    </h2>
                    <p class="mt-1 text-sm text-ink-600">
                        Akunmu telah memiliki hak akses sebagai panitia untuk mengelola dan mempublikasikan acara.
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <x-button href="{{ route('panitia.events.create') }}" icon="calendar-plus">
                            Buka Panel Panitia
                        </x-button>
                    </div>
                </div>
            </div>
        @elseif ($latestApplication->status === \App\Enums\ApplicationStatus::Rejected)
            {{-- KARTU STATUS: REJECTED (F-07) --}}
            <div class="mb-8 rounded-card border-[1.5px] border-danger-400 bg-danger-50/60 p-6 shadow-card sm:p-8" x-data="{ showForm: false }">
                <div class="flex items-center gap-2">
                    <x-badge tone="danger" icon="circle-x">Belum Disetujui</x-badge>
                    <span class="text-xs text-ink-500">
                        Ditinjau pada {{ $latestApplication->reviewed_at?->translatedFormat('d F Y') ?? '-' }}
                    </span>
                </div>

                <div class="mt-4">
                    <h2 class="font-heading text-lg font-bold text-ink-900">
                        Pengajuan Sebelumnya Belum Dapat Disetujui
                    </h2>
                    
                    @if ($latestApplication->review_note)
                        <div class="mt-3 rounded-control border border-danger-200 bg-surface p-4 text-sm">
                            <span class="block text-xs font-semibold text-danger-700">Catatan dari Admin:</span>
                            <p class="mt-1 text-sm text-ink-800">{{ $latestApplication->review_note }}</p>
                        </div>
                    @endif

                    <p class="mt-3 text-xs text-ink-600">
                        Jangan berkecil hati. Kamu diperbolehkan mengajukan kembali dengan melengkapi data atau alasan yang lebih jelas.
                    </p>

                    <div class="mt-4" x-show="!showForm">
                        <x-button type="button" variant="secondary" icon="refresh-cw" x-on:click="showForm = true">
                            Ajukan Lagi
                        </x-button>
                    </div>
                </div>

                {{-- Tampilkan formulir saat tombol 'Ajukan Lagi' diklik --}}
                <div x-show="showForm" x-cloak class="mt-6 border-t border-danger-200/80 pt-6">
                    @include('applications.partials.form', ['availableOrganizations' => $availableOrganizations, 'proposedTypes' => $proposedTypes, 'faculties' => $faculties, 'studyPrograms' => $studyPrograms])
                </div>
            </div>
        @endif
    @endif

    {{-- Form Pengajuan Utama (Tampil bila tidak ada pengajuan pending) --}}
    @if (! $latestApplication || $latestApplication->status !== \App\Enums\ApplicationStatus::Pending)
        @if (! $latestApplication || $latestApplication->status === \App\Enums\ApplicationStatus::Approved)
            <div class="rounded-card border-[1.5px] border-surface-200 bg-surface p-6 shadow-card sm:p-8">
                <div class="border-b border-surface-200 pb-4">
                    <h2 class="font-heading text-lg font-bold text-ink-900">
                        {{ $latestApplication && $latestApplication->status === \App\Enums\ApplicationStatus::Approved ? 'Ajukan Organisasi Lain' : 'Formulir Pengajuan' }}
                    </h2>
                    <p class="mt-1 text-xs text-ink-600">
                        Isi formulir berikut dengan data organisasi yang valid. Tim kami akan meninjau pengajuanmu.
                    </p>
                </div>

                <div class="mt-6">
                    @include('applications.partials.form', ['availableOrganizations' => $availableOrganizations, 'proposedTypes' => $proposedTypes, 'faculties' => $faculties, 'studyPrograms' => $studyPrograms])
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
