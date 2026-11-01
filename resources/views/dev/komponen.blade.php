<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog komponen — TemuKampus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data class="min-h-screen bg-paper px-4 py-8 sm:px-6 lg:px-8">
    <header class="mx-auto mb-8 max-w-5xl">
        <p class="text-sm text-ink-500">Internal, hanya tampil di environment local</p>
        <h1 class="mt-1 font-display text-3xl font-semibold text-ink-900">Katalog komponen</h1>
        <p class="mt-2 max-w-prose text-base text-ink-600">
            Semua varian dan state wajib terlihat di sini sebelum komponen dipakai di halaman.
            Token desain ada di <code class="rounded-badge bg-ink-100 px-1.5 py-0.5 text-sm">resources/css/app.css</code>.
        </p>
    </header>

    <main class="mx-auto max-w-5xl space-y-8">

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Warna &amp; tipografi</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-card border-[1.5px] border-ink-200 bg-cobalt-500 p-4 text-white">cobalt-500</div>
                <div class="rounded-card border-[1.5px] border-ink-200 bg-ink-900 p-4 text-white">ink-900</div>
                <div class="rounded-card border-[1.5px] border-ink-200 bg-signal-500 p-4 text-ink-900">signal-500</div>
                <div class="rounded-card border-[1.5px] border-ink-200 bg-mint-500 p-4 text-white">mint-500</div>
            </div>
            <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 sm:p-6">
                <p class="font-display text-2xl font-semibold">Display — Bricolage Grotesque</p>
                <p class="mt-1 text-base">Body — Plus Jakarta Sans. Angka tabular: <span class="tabular">Rp 25.137</span></p>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Tombol</h2>
            <x-card>
                <div class="flex flex-wrap items-center gap-3">
                    <x-button>Daftar</x-button>
                    <x-button variant="secondary">Simpan draf</x-button>
                    <x-button variant="ghost">Batalkan</x-button>
                    <x-button variant="danger">Tolak</x-button>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-button size="sm">Kecil</x-button>
                    <x-button size="lg">Besar</x-button>
                    <x-button loading>Kirim</x-button>
                    <x-button disabled>Nonaktif</x-button>
                    <x-button href="#katalog" variant="secondary">Tautan</x-button>
                </div>
            </x-card>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Form</h2>
            <x-card>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="demo_nama" label="Nama lengkap" hint="Sesuai KTM." required />
                    <x-input name="demo_nim" label="NIM" inputmode="numeric" hint="11 digit." required />
                    <x-input name="demo_email" type="email" label="Email" value="bukan-email" error="email harus berupa alamat email yang valid." />
                    <x-input name="demo_nonaktif" label="Nonaktif" value="Tidak bisa diubah" disabled />
                    <x-select name="demo_kategori" label="Kategori" required>
                        <option value="">Pilih kategori</option>
                        <option>Seminar</option>
                        <option>Workshop</option>
                    </x-select>
                    <x-select name="demo_kategori_error" label="Kategori" error="kategori wajib diisi.">
                        <option value="">Pilih kategori</option>
                    </x-select>
                    <x-password-input name="demo_password" label="Password" hint="Minimal 8 karakter." checklist required />
                    <x-password-input name="demo_password_error" label="Password" error="password minimal 8 karakter dengan huruf dan angka." required />
                </div>

                <div class="mt-6 max-w-sm space-y-3">
                    <x-checkbox name="demo_remember" label="Ingat saya" checked />
                    <x-checkbox name="demo_terms" label="Saya setuju dengan syarat dan kebijakan privasi." />
                </div>
            </x-card>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Badge &amp; status</h2>
            <x-card>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge tone="mint">Gratis</x-badge>
                    <x-badge tone="ink">Rp 25.000</x-badge>
                    <x-badge tone="cobalt">SKP 2</x-badge>
                    <x-badge tone="outline">Khusus TI</x-badge>
                    <x-badge tone="signal">Sisa 12</x-badge>
                    <x-badge tone="danger">Penuh</x-badge>
                    <x-badge tone="neutral">Ditutup</x-badge>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach (\App\Enums\RegistrationStatus::cases() as $status)
                        <x-status-pill :status="$status" />
                    @endforeach
                </div>
            </x-card>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Kartu</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-card>
                    <h3 class="font-display text-xl font-semibold">Kartu diam</h3>
                    <p class="mt-1 text-sm text-ink-500">Border 1.5px, tanpa bayangan.</p>
                </x-card>
                <x-card :highlight="true">
                    <h3 class="font-display text-xl font-semibold">Kartu sorotan</h3>
                    <p class="mt-1 text-sm text-ink-500">Bayangan stiker oranye, maksimal satu per layar.</p>
                </x-card>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Toast</h2>
            <div class="space-y-3">
                <x-toast type="success" :duration="0">Dipublikasikan.</x-toast>
                <x-toast type="error" :duration="0">Berkas harus berupa gambar JPG, PNG, atau WebP dan maksimal 4 MB.</x-toast>
                <x-toast type="info" :duration="0">Pendaftaran terkirim. Tunggu verifikasi panitia.</x-toast>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Modal</h2>
            <x-card>
                <x-modal name="demo" title="Batalkan pendaftaran?" description="Kamu bisa daftar lagi selama pendaftaran masih dibuka.">
                    <x-slot:trigger>
                        <x-button>Buka modal</x-button>
                    </x-slot:trigger>

                    <p class="text-sm text-ink-600">
                        Ini contoh isi modal. Fokus keyboard masuk ke panel, Tab berputar di dalam, Esc menutup.
                    </p>

                    <x-slot:footer>
                        <x-button variant="secondary" x-on:click="close()">Kembali</x-button>
                        <x-button variant="danger" x-on:click="close()">Batalkan pendaftaran</x-button>
                    </x-slot:footer>
                </x-modal>
            </x-card>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Empty state</h2>
            <x-empty-state title="Belum ada tiket" body="Cari event yang seru dulu, tiketnya akan muncul di sini.">
                <x-slot:action>
                    <x-button>Cari event</x-button>
                </x-slot:action>
            </x-empty-state>
        </section>

        <section class="space-y-4">
            <h2 class="font-display text-2xl font-semibold text-ink-900">Ikon</h2>
            <x-card>
                <div class="flex flex-wrap items-center gap-4 text-ink-700">
                    @foreach (['search', 'ticket', 'calendar', 'map-pin', 'x', 'check', 'triangle-alert', 'info', 'chevron-down', 'arrow-left', 'users', 'clock', 'copy', 'upload', 'plus'] as $icon)
                        <span class="flex items-center gap-1.5 text-sm">
                            <x-icon :name="$icon" />
                            {{ $icon }}
                        </span>
                    @endforeach
                </div>
            </x-card>
        </section>

    </main>
</body>
</html>
