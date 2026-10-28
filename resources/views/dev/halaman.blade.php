@extends('layouts.app')

@section('title', 'Katalog komponen halaman')

@section('content')
    <div class="mx-auto w-full max-w-[1200px] space-y-12 px-4 py-10 sm:px-6 lg:px-8">
        <header class="max-w-2xl">
            <h1 class="font-display text-2xl font-semibold tracking-tight">Komponen halaman (sub-step 3.2)</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-600">
                Semua contoh memakai data nyata dari seeder. Halaman ini hanya ada saat
                <code class="rounded bg-ink-100 px-1 py-0.5 text-[13px]">APP_ENV=local</code>.
            </p>
        </header>

        {{-- Kartu event --}}
        <section aria-labelledby="kartu-event">
            <h2 id="kartu-event" class="font-display text-lg font-semibold tracking-tight">Kartu event</h2>
            <p class="mt-1 text-sm text-ink-600">Poster 4:5, badge baris atas, judul dua baris. Kartu pertama memakai bayangan stiker (satu sorotan per layar).</p>

            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($events as $index => $event)
                    <li>
                        <x-event-card :event="$event" :featured="$index === 0" />
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Tiket --}}
        <section aria-labelledby="tiket">
            <h2 id="tiket" class="font-display text-lg font-semibold tracking-tight">Tiket peserta</h2>
            <p class="mt-1 text-sm text-ink-600">Takik di tepi, garis sobekan, dan stempel status. Bayangan stiker oranye menandai ini milik peserta.</p>

            <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div>
                    @if ($registration)
                        <x-ticket :registration="$registration" />
                    @else
                        <x-empty-state title="Belum ada pendaftaran" body="Jalankan seeder demo untuk melihat contoh tiket." />
                    @endif
                </div>

                <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                    <p class="text-sm font-medium text-ink-900">Stepper tiket</p>
                    <div class="mt-3">
                        <x-stepper :steps="['Terkirim', 'Diverifikasi', 'Terkonfirmasi', 'Hadir']" :current="2" />
                    </div>
                    <p class="mt-3 text-xs text-ink-500">Penomoran dipakai karena urutannya nyata.</p>
                </div>
            </div>
        </section>

        {{-- Statistik --}}
        <section aria-labelledby="statistik">
            <h2 id="statistik" class="font-display text-lg font-semibold tracking-tight">Kartu statistik</h2>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($stats as $index => $stat)
                    <x-stat
                        :label="$stat['label']"
                        :value="$stat['value']"
                        :hint="$stat['hint']"
                        :icon="$stat['icon']"
                        :tone="$index === 0 ? 'highlight' : 'default'"
                    />
                @endforeach
            </div>
        </section>

        {{-- Tabel --}}
        <section aria-labelledby="tabel">
            <h2 id="tabel" class="font-display text-lg font-semibold tracking-tight">Tabel pendaftar</h2>
            <p class="mt-1 text-sm text-ink-600">Di bawah 768 px tabel berubah menjadi daftar kartu dengan label per baris.</p>

            <div class="mt-4">
                <x-table
                    :columns="[['label' => 'Peserta'], ['label' => 'Acara'], ['label' => 'Status'], ['label' => 'Nominal', 'align' => 'right']]"
                    caption="Contoh pendaftar terbaru"
                >
                    @foreach ($registrations as $registration)
                        <tr>
                            <x-td label="Peserta">
                                <span class="font-medium text-ink-900">{{ $registration->user->name }}</span>
                            </x-td>
                            <x-td label="Acara">
                                <span class="line-clamp-1">{{ $registration->event->title }}</span>
                            </x-td>
                            <x-td label="Status">
                                <x-status-pill :status="$registration->status" />
                            </x-td>
                            <x-td label="Nominal" align="right">
                                {{ \App\Support\Rupiah::format($registration->amount_due) }}
                            </x-td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$registrations" />
                </div>
            </div>
        </section>

        {{-- Tabs --}}
        <section aria-labelledby="tabs">
            <h2 id="tabs" class="font-display text-lg font-semibold tracking-tight">Tabs</h2>
            <p class="mt-1 text-sm text-ink-600">Panah kiri/kanan, Home, dan End memindahkan tab saat fokus di tablist.</p>

            <div class="mt-4">
                <x-tabs :tabs="$tabs" default="menunggu" label="Filter status pendaftaran">
                    <x-tabs.panel id="semua">
                        <p class="text-sm text-ink-600">{{ $tabs[0]['count'] }} pendaftaran tercatat pada data demo.</p>
                    </x-tabs.panel>
                    <x-tabs.panel id="menunggu">
                        <p class="text-sm text-ink-600">{{ $tabs[1]['count'] }} pendaftaran menunggu verifikasi panitia.</p>
                    </x-tabs.panel>
                    <x-tabs.panel id="terkonfirmasi">
                        <p class="text-sm text-ink-600">{{ $tabs[2]['count'] }} pendaftaran sudah terkonfirmasi.</p>
                    </x-tabs.panel>
                </x-tabs>
            </div>
        </section>

        {{-- Chip filter --}}
        <section aria-labelledby="chip">
            <h2 id="chip" class="font-display text-lg font-semibold tracking-tight">Chip filter</h2>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-chip href="{{ url('/acara') }}" :active="true">Semua</x-chip>
                <x-chip href="{{ url('/acara?harga=gratis') }}">Gratis</x-chip>
                <x-chip href="{{ url('/acara?skp=1') }}">Ber-SKP</x-chip>
                <x-chip href="{{ url('/acara?waktu=minggu-ini') }}">Minggu ini</x-chip>
                <x-chip href="{{ url('/acara?kategori=lomba') }}">Lomba</x-chip>
            </div>
        </section>

        {{-- Form --}}
        <section aria-labelledby="form">
            <h2 id="form" class="font-display text-lg font-semibold tracking-tight">Field panjang</h2>

            <div class="mt-4 grid max-w-xl gap-4">
                <x-textarea
                    label="Deskripsi acara"
                    name="demo_deskripsi"
                    hint="Maksimal 5.000 karakter. Dukungan Markdown terbatas."
                    required
                    :value="null"
                >Tulis ringkasan acara di sini.</x-textarea>

                <x-textarea
                    label="Catatan untuk panitia"
                    name="demo_catatan"
                    error="Catatan maksimal 500 karakter."
                ></x-textarea>
            </div>
        </section>

        {{-- Skeleton --}}
        <section aria-labelledby="skeleton">
            <h2 id="skeleton" class="font-display text-lg font-semibold tracking-tight">Kerangka memuat</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <div class="skeleton aspect-[4/5] w-full"></div>
                        <div class="mt-3">
                            <x-skeleton :lines="3" />
                        </div>
                    </div>
                @endfor
            </div>
        </section>
    </div>
@endsection
