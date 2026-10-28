@extends('layouts.app')

@section('title', 'Pendaftaran')

@section('content')
    <div class="mx-auto w-full max-w-[760px] px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('events.show', $event->slug) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
            <x-icon name="arrow-left" :size="16" /> Kembali ke detail acara
        </a>

        <div class="mt-4">
            <x-empty-state
                title="Formulir pendaftaran segera hadir"
                body="Halaman ini menampilkan ringkasan acara, nominal transfer beserta kode unik, dan unggah bukti pembayaran pada fase pendaftaran (F-19)."
            >
                <x-slot:action>
                    <x-button href="{{ route('events.show', $event->slug) }}" variant="secondary" size="sm">
                        Lihat detail acara
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        </div>
    </div>
@endsection
