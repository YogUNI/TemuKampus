@extends('layouts.panel')

@section('title', 'Detail Pengajuan #' . $application->id)

@section('content')
<div class="space-y-6">
    {{-- Navigasi Breadcrumbs --}}
    <nav aria-label="Breadcrumb" class="text-sm text-ink-500">
        <ol class="flex items-center gap-2">
            <li>
                <a href="{{ route('admin.dashboard') }}" class="hover:text-ink-900 transition-colors">Admin</a>
            </li>
            <li><x-icon name="chevron-right" :size="14" class="text-ink-400" /></li>
            <li>
                <a href="{{ route('admin.applications.index') }}" class="hover:text-ink-900 transition-colors">Pengajuan Penyelenggara</a>
            </li>
            <li><x-icon name="chevron-right" :size="14" class="text-ink-400" /></li>
            <li class="font-medium text-ink-900" aria-current="page">Pengajuan #{{ $application->id }}</li>
        </ol>
    </nav>

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Pengajuan Penyelenggara #{{ $application->id }}
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Diajukan pada {{ $application->created_at->translatedFormat('l, d F Y - H:i') }} WIB
            </p>
        </div>

        <div>
            @if ($application->status === \App\Enums\ApplicationStatus::Pending)
                <x-badge tone="amber" icon="clock">Menunggu Peninjauan</x-badge>
            @elseif ($application->status === \App\Enums\ApplicationStatus::Approved)
                <x-badge tone="mint" icon="check">Disetujui</x-badge>
            @else
                <x-badge tone="danger" icon="circle-x">Ditolak</x-badge>
            @endif
        </div>
    </div>

    {{-- Error Banner --}}
    @if ($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-900 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
            <div>
                <p class="font-semibold">Ada kendala dalam memproses aksi:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Banner Status Sudah Diproses --}}
    @if ($application->status !== \App\Enums\ApplicationStatus::Pending)
        <div class="rounded-control border-[1.5px] {{ $application->status === \App\Enums\ApplicationStatus::Approved ? 'border-mint-400 bg-mint-50/70 text-mint-950' : 'border-danger-400 bg-danger-50/70 text-danger-950' }} p-4">
            <div class="flex items-start gap-3">
                <x-icon :name="$application->status === \App\Enums\ApplicationStatus::Approved ? 'check-circle' : 'circle-x'" :size="20" class="{{ $application->status === \App\Enums\ApplicationStatus::Approved ? 'text-mint-700' : 'text-danger-700' }}" />
                <div class="space-y-1">
                    <p class="text-sm font-semibold">
                        Pengajuan ini telah {{ $application->status === \App\Enums\ApplicationStatus::Approved ? 'disetujui' : 'ditolak' }} oleh {{ $application->reviewer?->name ?? 'Admin' }} pada {{ $application->reviewed_at?->translatedFormat('d F Y - H:i') }} WIB.
                    </p>
                    @if ($application->review_note)
                        <div class="mt-2 rounded bg-surface p-3 text-xs text-ink-800 border border-ink-200">
                            <span class="block font-semibold text-danger-700">Catatan Peninjauan:</span>
                            <p class="mt-1">{{ $application->review_note }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Kolom Kiri / Utama: Data Permohonan (2 kolom) --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Data Organisasi --}}
            <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-card">
                <h2 class="font-heading text-base font-bold text-ink-900 border-b border-ink-200 pb-3">
                    Organisasi yang Dituju / Diusulkan
                </h2>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <span class="block text-xs font-medium text-ink-500">Jenis Permohonan:</span>
                        <span class="font-semibold text-ink-900">
                            {{ $application->organization ? 'Bergabung ke Organisasi Terdaftar' : 'Mengusulkan Organisasi Baru' }}
                        </span>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-ink-500">Tipe Organisasi:</span>
                        <span class="font-medium text-ink-900">
                            @if ($application->organization)
                                {{ $application->organization->type->label() }}
                            @else
                                {{ $application->proposed_org_type?->label() ?? 'Belum ditentukan' }}
                            @endif
                        </span>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="block text-xs font-medium text-ink-500">Nama Organisasi:</span>
                        <span class="text-base font-bold text-ink-900">
                            {{ $application->organization ? $application->organization->name : $application->proposed_org_name }}
                        </span>
                    </div>
                </div>

                <div class="mt-5 border-t border-ink-100 pt-4">
                    <span class="block text-xs font-medium text-ink-500">Alasan & Peran Pemohon di Organisasi:</span>
                    <div class="mt-2 rounded-control bg-surface-100 p-4 text-sm leading-relaxed text-ink-800 whitespace-pre-line border border-ink-200">
                        {{ $application->reason }}
                    </div>
                </div>
            </div>

            {{-- Riwayat Pengajuan Pemohon Sebelumnya --}}
            @if ($previousApplications->isNotEmpty())
                <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-card">
                    <h2 class="font-heading text-base font-bold text-ink-900 border-b border-ink-200 pb-3">
                        Riwayat Pengajuan Pemohon Sebelumnya
                    </h2>

                    <div class="mt-4 divide-y divide-ink-100">
                        @foreach ($previousApplications as $prev)
                            <div class="py-3 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-semibold text-ink-900">
                                        {{ $prev->organization ? $prev->organization->name : $prev->proposed_org_name }}
                                    </span>
                                    <span class="block text-ink-500">
                                        Diajukan pada {{ $prev->created_at->translatedFormat('d M Y') }}
                                    </span>
                                    @if ($prev->review_note)
                                        <p class="mt-1 text-danger-700 italic">"{{ $prev->review_note }}"</p>
                                    @endif
                                </div>
                                <div>
                                    @if ($prev->status === \App\Enums\ApplicationStatus::Approved)
                                        <x-badge tone="mint">Disetujui</x-badge>
                                    @elseif ($prev->status === \App\Enums\ApplicationStatus::Rejected)
                                        <x-badge tone="danger">Ditolak</x-badge>
                                    @else
                                        <x-badge tone="amber">Menunggu</x-badge>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Panel Tindakan Moderasi (Hanya bila status masih pending) --}}
            @if ($application->status === \App\Enums\ApplicationStatus::Pending)
                <div class="space-y-6" x-data="{ actionTab: 'approve', note: '' }">
                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-card">
                        <div class="border-b border-ink-200 pb-3 flex items-center justify-between">
                            <h2 class="font-heading text-base font-bold text-ink-900">
                                Keputusan Peninjauan Superadmin
                            </h2>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    x-on:click="actionTab = 'approve'"
                                    x-bind:class="actionTab === 'approve' ? 'bg-mint-600 text-white shadow-sticker' : 'bg-surface-200 text-ink-700 hover:bg-surface-300'"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 text-xs font-semibold transition-colors duration-150"
                                >
                                    <x-icon name="check" :size="16" /> Setujui
                                </button>
                                <button
                                    type="button"
                                    x-on:click="actionTab = 'reject'"
                                    x-bind:class="actionTab === 'reject' ? 'bg-danger-600 text-white shadow-sticker' : 'bg-surface-200 text-ink-700 hover:bg-surface-300'"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 text-xs font-semibold transition-colors duration-150"
                                >
                                    <x-icon name="x" :size="16" /> Tolak
                                </button>
                            </div>
                        </div>

                        {{-- Form Setujui --}}
                        <div x-show="actionTab === 'approve'" class="mt-6 space-y-5">
                            <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="space-y-5">
                                @csrf

                                @if (! $application->organization)
                                    <div class="rounded-control border border-cobalt-200 bg-cobalt-50/50 p-4 space-y-4">
                                        <div class="flex items-center gap-2 text-xs font-bold text-cobalt-900">
                                            <x-icon name="edit" :size="16" class="text-cobalt-600" />
                                            <span>Penyesuaian Data Organisasi Baru (Opsional)</span>
                                        </div>

                                        <div class="space-y-3">
                                            <x-select
                                                name="organization_id"
                                                label="Gabung ke organisasi yang sudah ada (opsional)"
                                                hint="Pilih organisasi aktif bila pengajuan ini hendak dilebur ke organisasi yang sudah berjalan. Pemohon akan menjadi staf, bukan owner."
                                            >
                                                <option value="">— Buat organisasi baru —</option>
                                                @foreach ($organizations as $org)
                                                    <option value="{{ $org->id }}" @selected((int) old('organization_id') === $org->id)>
                                                        {{ $org->name }} ({{ $org->type->label() }})
                                                    </option>
                                                @endforeach
                                            </x-select>

                                            <x-input
                                                name="name"
                                                label="Nama Resmi Organisasi"
                                                :value="old('name', $application->proposed_org_name)"
                                                hint="Dapat disesuaikan ejaan resminya sebelum diterbitkan."
                                            />

                                            <x-select
                                                name="type"
                                                label="Tipe Organisasi"
                                                hint="Pastikan kategori organisasi sesuai ketentuan."
                                            >
                                                @foreach ($proposedTypes as $t)
                                                    <option value="{{ $t->value }}" @selected(old('type', $application->proposed_org_type?->value) === $t->value)>
                                                        {{ $t->label() }}
                                                    </option>
                                                @endforeach
                                            </x-select>
                                        </div>
                                    </div>
                                @endif

                                <div class="rounded-control bg-surface-100 p-4 text-xs text-ink-700 border border-ink-200">
                                    <p>
                                        Dengan menyetujui pengajuan ini, akun <strong>{{ $application->user->name }}</strong> akan otomatis menjadi panitia (admin) dan terdaftar sebagai <strong>{{ $application->organization ? 'staf' : 'pemilik (owner)' }}</strong> di organisasi terkait. Notifikasi email M10 akan dikirimkan secara otomatis.
                                    </p>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <x-button type="submit" variant="primary" icon="check">
                                        Konfirmasi & Setujui Pengajuan
                                    </x-button>
                                </div>
                            </form>
                        </div>

                        {{-- Form Tolak --}}
                        <div x-show="actionTab === 'reject'" x-cloak class="mt-6 space-y-5">
                            <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="space-y-4">
                                @csrf

                                <div>
                                    <span class="block text-xs font-semibold text-ink-700 mb-1.5">
                                        Pilih Templat Alasan Cepat:
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            x-on:click="note = 'Data organisasi belum jelas. Harap lengkapi struktur kepengurusan dan kontak resmi.'"
                                            class="inline-flex min-h-11 items-center rounded-control border border-ink-300 bg-surface px-3 py-1.5 text-xs text-ink-700 hover:bg-surface-100"
                                        >
                                            Data organisasi belum jelas
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="note = 'Sudah ada organisasi serupa yang terdaftar. Silakan pilih opsi bergabung ke organisasi yang ada.'"
                                            class="inline-flex min-h-11 items-center rounded-control border border-ink-300 bg-surface px-3 py-1.5 text-xs text-ink-700 hover:bg-surface-100"
                                        >
                                            Sudah ada organisasi serupa
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="note = 'Perlu surat tugas pengurus atau SK organisasi resmi untuk membuktikan peranmu.'"
                                            class="inline-flex min-h-11 items-center rounded-control border border-ink-300 bg-surface px-3 py-1.5 text-xs text-ink-700 hover:bg-surface-100"
                                        >
                                            Perlu surat tugas pengurus
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <x-textarea
                                        name="review_note"
                                        label="Catatan Penolakan untuk Pemohon"
                                        rows="4"
                                        x-model="note"
                                        placeholder="Tuliskan alasan penolakan secara jelas (10–500 karakter)..."
                                        required
                                        hint="Catatan ini akan dikirimkan kepada pemohon melalui email dan ditampilkan pada halaman status."
                                        :error="$errors->first('review_note')"
                                    />
                                </div>

                                <div class="flex justify-end pt-2">
                                    <x-button type="submit" variant="danger" icon="x">
                                        Tolak Pengajuan
                                    </x-button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Profil Pemohon (1 kolom) --}}
        <div class="space-y-6">
            <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-card">
                <h2 class="font-heading text-base font-bold text-ink-900 border-b border-ink-200 pb-3">
                    Profil Pemohon
                </h2>

                <div class="mt-4 space-y-4 text-sm">
                    <div>
                        <span class="block text-xs font-medium text-ink-500">Nama Lengkap:</span>
                        <span class="font-bold text-ink-900">{{ $application->user->name }}</span>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-ink-500">Alamat Email:</span>
                        <a href="mailto:{{ $application->user->email }}" class="font-medium text-cobalt-600 hover:underline">
                            {{ $application->user->email }}
                        </a>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-ink-500">Nomor WhatsApp:</span>
                        @if ($application->user->phone)
                            @php
                                $cleanPhone = preg_replace('/[^0-9]/', '', $application->user->phone);
                                if (str_starts_with($cleanPhone, '0')) {
                                    $cleanPhone = '62' . substr($cleanPhone, 1);
                                }
                            @endphp
                            <a
                                href="https://wa.me/{{ $cleanPhone }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1.5 font-medium text-cobalt-600 hover:underline"
                            >
                                <span>{{ $application->user->phone }}</span>
                                <x-icon name="external-link" :size="14" />
                            </a>
                        @else
                            <span class="text-ink-400 italic">Belum diisi</span>
                        @endif
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-ink-500">Jenis Akun:</span>
                        <span class="font-medium text-ink-800">
                            {{ $application->user->isUmbStudent() ? 'Mahasiswa UMB' : 'Eksternal' }}
                        </span>
                    </div>

                    @if ($application->user->isUmbStudent())
                        <div>
                            <span class="block text-xs font-medium text-ink-500">NIM:</span>
                            <span class="font-mono font-bold text-ink-900">{{ $application->user->nim ?? '-' }}</span>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-ink-500">Program Studi:</span>
                            <span class="font-medium text-ink-800">
                                {{ $application->user->studyProgram?->name ?? 'Belum terdaftar' }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-ink-500">Fakultas:</span>
                            <span class="font-medium text-ink-800">
                                {{ $application->user->studyProgram?->faculty?->name ?? '-' }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-ink-500">Angkatan:</span>
                            <span class="font-medium text-ink-800">
                                {{ $application->user->cohort_year ?? '-' }}
                            </span>
                        </div>
                    @else
                        <div>
                            <span class="block text-xs font-medium text-ink-500">Institusi / Instansi:</span>
                            <span class="font-medium text-ink-800">
                                {{ $application->user->institution_name ?? '-' }}
                            </span>
                        </div>
                    @endif

                    <div class="border-t border-ink-100 pt-3 text-xs text-ink-500 space-y-1">
                        <div>Terdaftar sejak: {{ $application->user->created_at->translatedFormat('d F Y') }}</div>
                        <div class="flex items-center gap-1 text-mint-700 font-medium">
                            <x-icon name="check-circle" :size="14" />
                            <span>Email Terverifikasi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
