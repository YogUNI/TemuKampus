<?php

use App\Enums\RegistrationStatus;
use Illuminate\Support\Facades\Blade;

it('renders every button variant with its token classes', function (string $variant, string $class) {
    $html = Blade::render("<x-button variant=\"{$variant}\">Aksi</x-button>");

    expect($html)->toContain($class)->toContain('min-h-11');
})->with([
    ['primary', 'bg-cobalt-500'],
    ['secondary', 'border-ink-900'],
    ['ghost', 'text-cobalt-600'],
    ['danger', 'text-danger-600'],
]);

it('shows a loading label and blocks double clicks while loading', function () {
    $html = Blade::render('<x-button loading>Kirim pendaftaran</x-button>');

    expect($html)
        ->toContain('Mengirim…')
        ->toContain('aria-busy="true"')
        ->toContain('disabled')
        ->toContain('sr-only">Kirim pendaftaran');
});

it('renders a link when href is given', function () {
    $html = Blade::render('<x-button href="/e/contoh" variant="secondary">Lihat event</x-button>');

    expect($html)->toContain('<a href="/e/contoh"');
});

it('renders an input with label, hint and error wiring', function () {
    $html = Blade::render(
        '<x-input name="email" label="Email" hint="Pakai email aktif." error="email harus berupa alamat email yang valid." />'
    );

    expect($html)
        ->toContain('for="email"')
        ->toContain('id="email"')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="email-hint email-error"')
        ->toContain('id="email-hint"')
        ->toContain('id="email-error"')
        ->toContain('email harus berupa alamat email yang valid.')
        ->toContain('text-base');
});

it('renders a select with a label and a chevron icon', function () {
    $html = Blade::render('<x-select name="kategori" label="Kategori"><option>Seminar</option></x-select>');

    expect($html)
        ->toContain('for="kategori"')
        ->toContain('<select')
        ->toContain('appearance-none')
        ->toContain('<svg');
});

it('renders every badge tone', function (string $tone, string $class) {
    $html = Blade::render("<x-badge tone=\"{$tone}\">Label</x-badge>");

    expect($html)->toContain($class)->toContain('rounded-[8px]')->toContain('h-6');
})->with([
    ['mint', 'border-mint-700'],
    ['ink', 'bg-ink-900'],
    ['cobalt', 'bg-cobalt-500'],
    ['signal', 'bg-signal-500'],
    ['danger', 'bg-danger-100'],
    ['outline', 'border-ink-900'],
    ['neutral', 'text-ink-600'],
]);

it('renders a status pill for every registration status using the enum label and colour', function (RegistrationStatus $status) {
    $html = Blade::render('<x-status-pill :status="$status" />', ['status' => $status]);

    expect($html)
        ->toContain($status->label())
        ->toContain('data-status="'.$status->value.'"')
        ->toContain('rounded-chip')
        ->toContain('<svg');
})->with(RegistrationStatus::cases());

it('accepts a status string as well as an enum', function () {
    $html = Blade::render('<x-status-pill status="confirmed" />');

    expect($html)->toContain('Terkonfirmasi')->toContain('bg-mint-100');
});

it('renders a static card without shadow and a highlighted card with the signal sticker', function () {
    $plain = Blade::render('<x-card>Isi</x-card>');
    $highlight = Blade::render('<x-card :highlight="true">Isi</x-card>');

    expect($plain)->toContain('border-ink-200')->toContain('rounded-card')
        ->and($plain)->not->toContain('shadow-sticker-signal')
        ->and($highlight)->toContain('shadow-sticker-signal');
});

it('renders a modal as an accessible dialog', function () {
    $html = Blade::render(
        '<x-modal name="demo" title="Batalkan?" description="Bisa daftar lagi.">Isi modal</x-modal>'
    );

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-labelledby="demo-title"')
        ->toContain('aria-describedby="demo-description"')
        ->toContain('id="demo-title"')
        ->toContain('x-ref="panel"')
        ->toContain('trapTab($event)')
        ->toContain('rounded-t-sheet');
});

it('wires the modal trigger inside the Alpine scope', function () {
    // Regresi: tombol pemicu di luar x-data tidak pernah diinisialisasi Alpine
    // sehingga modal tidak pernah terbuka (ditemukan lewat uji browser).
    // Dirender dari berkas view, bukan Blade::render(), karena string-compiled
    // view dengan slot meninggalkan output buffer terbuka (tes jadi "risky").
    $html = view()->file(base_path('tests/Fixtures/views/modal-trigger.blade.php'))->render();

    expect($html)->toContain('x-data="modal"');
    expect($html)->toContain('x-on:click="show()"');

    $triggerPosition = strpos($html, 'x-on:click="show()"');
    $dialogPosition = strpos($html, 'role="dialog"');

    expect($triggerPosition)->toBeLessThan($dialogPosition);
});

it('keeps every button size at least 44px tall on mobile', function (string $size, string $expected) {
    $html = Blade::render("<x-button size=\"{$size}\">Aksi</x-button>");

    expect($html)->toContain($expected);
})->with([
    ['sm', 'min-h-11 px-3 text-sm sm:min-h-9'],
    ['md', 'min-h-11 px-4'],
    ['lg', 'min-h-12 px-6'],
]);

it('renders a live-region toast per type', function (string $type, string $class) {
    $html = Blade::render("<x-toast type=\"{$type}\">Pesan</x-toast>");

    expect($html)
        ->toContain('role="status"')
        ->toContain('aria-live="polite"')
        ->toContain($class);
})->with([
    ['success', 'bg-mint-100'],
    ['error', 'bg-danger-100'],
    ['info', 'bg-surface'],
]);

it('renders an empty state with title, body and action', function () {
    $html = Blade::render(
        '<x-empty-state title="Belum ada tiket" body="Cari event dulu."><x-slot:action><x-button>Cari event</x-button></x-slot:action></x-empty-state>'
    );

    expect($html)
        ->toContain('Belum ada tiket')
        ->toContain('Cari event dulu.')
        ->toContain('Cari event')
        ->toContain('<svg');
});

it('renders an icon from the single icon set', function () {
    $html = Blade::render('<x-icon name="ticket" :size="24" />');

    expect($html)
        ->toContain('<svg')
        ->toContain('width="24"')
        ->toContain('stroke-width="1.75"')
        ->toContain('aria-hidden="true"');
});

it('renders sidebar toggle panel-left icons', function (string $iconName) {
    $html = Blade::render("<x-icon name=\"{$iconName}\" />");

    expect($html)
        ->toContain('<svg')
        ->toContain('viewBox="0 0 24 24"');
})->with(['panel-left', 'panel-left-close', 'panel-left-open']);

it('keeps the component catalog out of non-local environments', function () {
    $this->get('/_dev/komponen')->assertNotFound();
});

it('renders the component catalog without errors', function () {
    $this->withoutVite()
        ->view('dev.komponen')
        ->assertSee('Katalog komponen')
        ->assertSee('Terkonfirmasi')
        ->assertSee('Menunggu verifikasi')
        ->assertSee('aria-modal', false)
        ->assertSee('role="status"', false);
});

it('never hard-codes a hex colour in views', function () {
    $offenders = [];

    /** @var SplFileInfo $file */
    foreach (File::allFiles(resource_path('views')) as $file) {
        // welcome.blade.php is untouched Laravel scaffolding with an inline Tailwind
        // dump; it is replaced by our own layout in sub-step 3.1/3.3.
        if ($file->getRelativePathname() === 'welcome.blade.php') {
            continue;
        }

        // Tema email (resources/views/vendor/mail/...) adalah aset pihak ketiga
        // yang dipublikasikan dari framework. Klien email membuang variabel CSS,
        // jadi stylesheet-nya WAJIB berisi hex; aturan ini menyasar view kita
        // sendiri, bukan aset vendor.
        if (str_starts_with($file->getRelativePathname(), 'vendor'.DIRECTORY_SEPARATOR)) {
            continue;
        }

        if (preg_match('/#[0-9a-fA-F]{3,8}\b/', $file->getContents(), $matches)) {
            $offenders[] = $file->getRelativePathname().' → '.$matches[0];
        }
    }

    expect($offenders)->toBe([], 'Hex ditemukan di view: '.implode(', ', $offenders));
});
