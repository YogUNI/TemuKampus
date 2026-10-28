@extends('layouts.app')

@section('title', 'Pratinjau layout')

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="font-display text-2xl font-semibold tracking-tight">Pratinjau layout (sub-step 3.1)</h1>
        <p class="mt-2 max-w-prose text-sm leading-relaxed text-ink-600">
            Halaman internal, hanya tersedia saat <code class="rounded bg-ink-100 px-1 py-0.5 text-[13px]">APP_ENV=local</code>.
            Tiga layout wajib ada: publik, panel, dan autentikasi.
        </p>

        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            <li>
                <a href="{{ url('/') }}" class="flex h-full flex-col gap-1 rounded-card border-[1.5px] border-ink-200 bg-surface p-5 hover:border-cobalt-500">
                    <span class="font-display text-lg font-semibold">Layout publik (tamu)</span>
                    <span class="text-sm text-ink-600">Header logo + pencarian + Masuk/Daftar, footer, tanpa tab bar.</span>
                </a>
            </li>
            <li>
                <a href="{{ url('/_dev/layout/panel') }}" class="flex h-full flex-col gap-1 rounded-card border-[1.5px] border-ink-200 bg-surface p-5 hover:border-cobalt-500">
                    <span class="font-display text-lg font-semibold">Layout panel</span>
                    <span class="text-sm text-ink-600">Sidebar desktop, drawer mobile, header konteks.</span>
                </a>
            </li>
            <li>
                <a href="{{ url('/_dev/layout/auth') }}" class="flex h-full flex-col gap-1 rounded-card border-[1.5px] border-ink-200 bg-surface p-5 hover:border-cobalt-500">
                    <span class="font-display text-lg font-semibold">Layout autentikasi</span>
                    <span class="text-sm text-ink-600">Kartu terbelah: panel merek + formulir.</span>
                </a>
            </li>
            <li>
                <a href="{{ url('/_dev/halaman') }}" class="flex h-full flex-col gap-1 rounded-card border-[1.5px] border-ink-200 bg-surface p-5 hover:border-cobalt-500">
                    <span class="font-display text-lg font-semibold">Komponen halaman</span>
                    <span class="text-sm text-ink-600">Kartu event, tiket, stepper, statistik, tabel, tabs, paginasi (sub-step 3.2).</span>
                </a>
            </li>
            <li>
                <a href="{{ url('/_dev/komponen') }}" class="flex h-full flex-col gap-1 rounded-card border-[1.5px] border-ink-200 bg-surface p-5 hover:border-cobalt-500">
                    <span class="font-display text-lg font-semibold">Katalog komponen</span>
                    <span class="text-sm text-ink-600">Tombol, input, badge, modal, toast (sub-step 2.8).</span>
                </a>
            </li>
        </ul>

        <div class="mt-8 rounded-card border-[1.5px] border-dashed border-ink-200 bg-surface p-5 text-sm text-ink-600">
            <p class="font-medium text-ink-900">Cek manual cepat</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                <li>Lebar 360 px: header ringkas, tab bar bawah (setelah login), tidak ada scroll horizontal.</li>
                <li>Lebar 1440 px: navigasi desktop, pencarian di header, footer empat kolom tautan.</li>
                <li>Tab dari keyboard: tautan “Lewati ke konten” muncul paling awal, semua target ≥ 44 px.</li>
            </ul>
        </div>
    </div>
@endsection
