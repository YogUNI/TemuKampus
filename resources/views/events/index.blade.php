@extends('layouts.app')

@section('title', !empty(request('q')) ? 'Pencarian: ' . request('q') : 'Katalog Acara')

@if ($noIndex ?? false)
    @section('robots', 'noindex, follow')
@endif

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">
        {{-- Header Halaman --}}
        <header class="max-w-2xl">
            <h1 class="font-display text-2xl font-bold tracking-tight sm:text-3xl text-ink-900">
                Jelajahi Acara Kampus
            </h1>
            <p class="mt-2 text-sm text-ink-600 sm:text-base leading-relaxed">
                Temukan seminar, workshop, kompetisi, dan kegiatan organisasi mahasiswa di Universitas Mercu Buana.
            </p>
        </header>

        <livewire:catalog-filters />
    </div>
@endsection
