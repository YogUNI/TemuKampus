@extends('layouts.auth')

@section('title', 'Masuk ke TemuKampus')
@section('subtitle', 'Pratinjau layout autentikasi (sub-step 3.1). Form ini belum terhubung ke Fortify.')

@section('content')
    <form class="space-y-4">
        <x-input label="Email" name="email" type="email" placeholder="nama@mahasiswa.mercubuana.ac.id" hint="Gunakan email kampus bila punya." />
        <x-input label="Kata sandi" name="password" type="password" placeholder="••••••••" />

        <div class="flex items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" class="h-4 w-4 rounded border-ink-300 text-cobalt-500 focus:ring-cobalt-500">
                Ingat saya
            </label>

            <a href="{{ url('/forgot-password') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
                Lupa kata sandi?
            </a>
        </div>

        <x-button type="submit" class="w-full">Masuk</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        Belum punya akun?
        <a href="{{ url('/register') }}" class="inline-flex min-h-11 items-center font-medium text-cobalt-600 hover:text-cobalt-700">Daftar</a>
    </p>
@endsection
