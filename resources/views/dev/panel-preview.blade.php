@extends('layouts.panel')

@section('title', 'Ringkasan')
@section('context', 'Pratinjau layout')

@section('content')
    <div class="rounded-card border-[1.5px] border-dashed border-ink-200 bg-surface p-6">
        <h2 class="font-display text-lg font-semibold">Pratinjau layout panel</h2>
        <p class="mt-2 max-w-prose text-sm leading-relaxed text-ink-600">
            Halaman ini hanya ada di lingkungan lokal (sub-step 3.1). Sidebar berubah otomatis mengikuti
            role pengguna: panitia melihat menu acara, superadmin melihat menu moderasi.
            Di layar &lt; 1024 px sidebar berubah menjadi drawer yang dibuka tombol menu.
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            @foreach ([['Acara aktif', '6'], ['Menunggu verifikasi', '58'], ['Pendaftar bulan ini', '300']] as [$label, $value])
                <div class="rounded-control border-[1.5px] border-ink-200 p-4">
                    <p class="text-sm text-ink-500">{{ $label }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold tabular">{{ $value }}</p>
                </div>
            @endforeach
        </div>
    </div>
@endsection
