@extends('layouts.app')

@section('title', 'Acara')

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="font-display text-2xl font-semibold tracking-tight">Acara kampus</h1>

        <div class="mt-6">
            <x-empty-state
                title="Katalog dengan filter segera hadir"
                body="Daftar acara, pencarian, dan filter (kategori, waktu, harga, SKP, format) dibangun pada sub-step 3.3."
            />
        </div>
    </div>
@endsection
