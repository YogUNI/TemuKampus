@extends('layouts.panel')

@section('title', 'Pengajuan Penyelenggara')

@section('content')
<div class="space-y-6">
    {{-- Header Halaman --}}
    <div>
        <h1 class="font-heading text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
            Pengajuan Penyelenggara
        </h1>
        <p class="mt-1 text-sm text-ink-600">
            Tinjau dan verifikasi permohonan mahasiswa untuk mempublikasikan dan mengelola acara kampus di TemuKampus.
        </p>
    </div>

    {{-- Flash Notifications --}}
    @if (session('status'))
        <div role="status" class="flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-100 p-4 text-sm text-mint-900 shadow-sticker">
            <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
            <p class="font-medium">{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-900 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
            <div>
                <p class="font-semibold">Terjadi kendala saat memproses permohonan:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Navigasi Tab Status --}}
    <div class="border-b border-ink-200">
        <nav class="flex space-x-2 sm:space-x-4" aria-label="Tab Pengajuan">
            <a
                href="{{ route('admin.applications.index', ['tab' => 'pending']) }}"
                class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition-colors duration-150 {{ $currentTab === 'pending' ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
            >
                <span>Menunggu</span>
                @if ($pendingCount > 0)
                    <span class="inline-flex items-center justify-center rounded-full bg-signal-500 px-2 py-0.5 text-xs font-bold text-ink-900">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>

            <a
                href="{{ route('admin.applications.index', ['tab' => 'approved']) }}"
                class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition-colors duration-150 {{ $currentTab === 'approved' ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
            >
                <span>Disetujui</span>
                <span class="inline-flex items-center justify-center rounded-full bg-surface-200 px-2 py-0.5 text-xs font-medium text-ink-600">
                    {{ $approvedCount }}
                </span>
            </a>

            <a
                href="{{ route('admin.applications.index', ['tab' => 'rejected']) }}"
                class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition-colors duration-150 {{ $currentTab === 'rejected' ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
            >
                <span>Ditolak</span>
                <span class="inline-flex items-center justify-center rounded-full bg-surface-200 px-2 py-0.5 text-xs font-medium text-ink-600">
                    {{ $rejectedCount }}
                </span>
            </a>
        </nav>
    </div>

    {{-- Konten Daftar Pengajuan --}}
    @if ($applications->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="inbox" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                {{ $currentTab === 'pending' ? 'Tidak ada pengajuan' : 'Belum ada data' }}
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $currentTab === 'pending' ? 'Semua pengajuan penyelenggara sudah selesai ditinjau.' : 'Belum ada riwayat pengajuan dengan status ini.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            {{-- Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Pemohon</th>
                            <th scope="col" class="px-6 py-3.5">Organisasi Tujuan</th>
                            <th scope="col" class="px-6 py-3.5">
                                {{ $currentTab === 'pending' ? 'Tanggal Pengajuan' : 'Ditinjau Pada' }}
                            </th>
                            <th scope="col" class="px-6 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-surface text-ink-800">
                        @foreach ($applications as $app)
                            <tr class="hover:bg-surface-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink-900">{{ $app->user->name }}</div>
                                    <div class="text-xs text-ink-500">{{ $app->user->email }}</div>
                                    @if ($app->user->isUmbStudent())
                                        <div class="mt-0.5 text-xs text-cobalt-700 font-mono">
                                            NIM: {{ $app->user->nim ?? '-' }}
                                            @if ($app->user->studyProgram)
                                                ({{ $app->user->studyProgram->name }})
                                            @endif
                                        </div>
                                    @else
                                        <div class="mt-0.5 text-xs text-ink-500">
                                            {{ $app->user->institution_name ?? 'Eksternal' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink-900">
                                        {{ $app->organization ? $app->organization->name : $app->proposed_org_name }}
                                    </div>
                                    <div class="mt-1 flex items-center gap-1.5">
                                        @if ($app->organization)
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[11px] font-medium bg-ink-100 text-ink-700">
                                                Ada ({{ $app->organization->type->label() }})
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[11px] font-medium bg-cobalt-100 text-cobalt-800">
                                                Usulan Baru ({{ $app->proposed_org_type?->label() ?? 'Organisasi' }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-ink-600">
                                    @if ($currentTab === 'pending')
                                        <div>{{ $app->created_at->translatedFormat('d M Y') }}</div>
                                        <div class="text-ink-400">{{ $app->created_at->format('H:i') }} WIB</div>
                                    @else
                                        <div>{{ $app->reviewed_at?->translatedFormat('d M Y') ?? '-' }}</div>
                                        <div class="text-ink-400">Oleh {{ $app->reviewer?->name ?? 'Admin' }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if ($app->status === \App\Enums\ApplicationStatus::Pending)
                                        <x-badge tone="amber" icon="clock">Menunggu</x-badge>
                                    @elseif ($app->status === \App\Enums\ApplicationStatus::Approved)
                                        <x-badge tone="mint" icon="check">Disetujui</x-badge>
                                    @else
                                        <x-badge tone="danger" icon="circle-x">Ditolak</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a
                                        href="{{ route('admin.applications.show', $app) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition-colors duration-150 hover:bg-surface-100"
                                    >
                                        Tinjau
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile --}}
            <div class="divide-y divide-ink-200 md:hidden">
                @foreach ($applications as $app)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-ink-900">{{ $app->user->name }}</h4>
                                <p class="text-xs text-ink-500">{{ $app->user->email }}</p>
                            </div>
                            @if ($app->status === \App\Enums\ApplicationStatus::Pending)
                                <x-badge tone="amber">Menunggu</x-badge>
                            @elseif ($app->status === \App\Enums\ApplicationStatus::Approved)
                                <x-badge tone="mint">Disetujui</x-badge>
                            @else
                                <x-badge tone="danger">Ditolak</x-badge>
                            @endif
                        </div>

                        <div class="text-xs">
                            <span class="text-ink-500">Organisasi:</span>
                            <span class="font-semibold text-ink-900">
                                {{ $app->organization ? $app->organization->name : $app->proposed_org_name }}
                            </span>
                            <span class="text-ink-500">
                                ({{ $app->organization ? 'Organisasi Terdaftar' : 'Usulan Baru' }})
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs text-ink-500">
                                {{ $app->created_at->translatedFormat('d M Y') }}
                            </span>
                            <a
                                href="{{ route('admin.applications.show', $app) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-ink-200 bg-surface px-4 py-1 text-xs font-semibold text-ink-800 shadow-sticker hover:bg-surface-100"
                            >
                                Tinjau
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Paginasi --}}
            @if ($applications->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
