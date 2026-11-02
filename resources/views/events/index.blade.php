@extends('layouts.app')

@section('title', ! empty(request('q')) ? 'Pencarian: '.request('q') : 'Katalog Acara')

@if ($noIndex ?? false)
    @section('robots', 'noindex, follow')
@endif

@section('content')
    {{--
        Seluruh kepala halaman (judul, jumlah hasil, kolom cari) ada di dalam
        komponen Livewire supaya angka hasil ikut berubah saat filter dipakai.
    --}}
    <div class="mx-auto w-full max-w-[1200px] px-4 pb-12 pt-2 sm:px-6 lg:px-8">
        <livewire:catalog-filters />
    </div>
@endsection
