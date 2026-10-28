<?php

/**
 * Flatten a nested language array into dotted keys.
 *
 * @return array<string, string>
 */
function flattenLang(array $lines, string $prefix = ''): array
{
    $flat = [];

    foreach ($lines as $key => $value) {
        $dotted = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        if (is_array($value)) {
            $flat += flattenLang($value, $dotted);

            continue;
        }

        $flat[$dotted] = (string) $value;
    }

    return $flat;
}

it('uses Indonesian as the application locale', function () {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.fallback_locale'))->toBe('en')
        ->and(app()->getLocale())->toBe('id');
});

it('translates every built-in language line', function (string $file) {
    $english = flattenLang(require lang_path("en/{$file}.php"));
    $indonesian = flattenLang(require lang_path("id/{$file}.php"));

    // "custom" is an empty template in lang/id/validation.php; it holds no text to translate.
    $english = array_filter(
        $english,
        fn (string $key): bool => ! str_starts_with($key, 'custom.'),
        ARRAY_FILTER_USE_KEY,
    );

    $missing = array_diff(array_keys($english), array_keys($indonesian));

    expect($missing)->toBe([], "Kunci yang belum diterjemahkan di lang/id/{$file}.php: ".implode(', ', $missing));

    $untranslated = array_filter(
        array_keys($english),
        fn (string $key): bool => isset($indonesian[$key]) && $indonesian[$key] === $english[$key],
    );

    expect(array_values($untranslated))->toBe([], "Baris yang masih berbahasa Inggris di lang/id/{$file}.php: ".implode(', ', $untranslated));
})->with(['auth', 'passwords', 'pagination', 'validation']);

it('renders a validation error in Indonesian', function () {
    expect(__('validation.required', ['attribute' => __('validation.attributes.email')]))
        ->toBe('email wajib diisi.');

    expect(__('validation.max.string', ['attribute' => __('validation.attributes.title'), 'max' => 160]))
        ->toBe('judul event maksimal 160 karakter.');

    expect(__('validation.unique', ['attribute' => __('validation.attributes.nim')]))
        ->toBe('NIM sudah dipakai.');

    expect(__('validation.email', ['attribute' => __('validation.attributes.email')]))
        ->toBe('email harus berupa alamat email yang valid.');
});

it('maps every documented attribute name', function () {
    $expected = [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'konfirmasi password',
        'nim' => 'NIM',
        'phone' => 'nomor WhatsApp',
        'institution_name' => 'asal institusi',
        'title' => 'judul event',
        'summary' => 'ringkasan',
        'description' => 'deskripsi',
        'category_id' => 'kategori',
        'poster' => 'poster',
        'start_at' => 'waktu mulai',
        'end_at' => 'waktu selesai',
        'registration_open_at' => 'pembukaan pendaftaran',
        'registration_close_at' => 'penutupan pendaftaran',
        'quota' => 'kuota',
        'price' => 'harga',
        'payment_account_number' => 'nomor rekening',
        'payment_proof' => 'bukti bayar',
        'skp_points' => 'poin SKP',
        'wa_group_link' => 'link grup WhatsApp',
        'online_url' => 'link meeting',
        'reason' => 'alasan',
        'review_note' => 'catatan',
    ];

    foreach ($expected as $key => $label) {
        expect(__("validation.attributes.{$key}"))->toBe($label);
    }
});

it('has a message for every documented registration error code', function () {
    $codes = [
        'PROFILE_INCOMPLETE', 'EMAIL_UNVERIFIED', 'ACCOUNT_SUSPENDED', 'EVENT_NOT_PUBLISHED',
        'EVENT_HIDDEN', 'EVENT_CANCELLED', 'EVENT_ENDED', 'NOT_OPEN_YET', 'CLOSED',
        'NOT_ELIGIBLE', 'NOT_ELIGIBLE_UNKNOWN_PROGRAM', 'ALREADY_REGISTERED', 'REJECTED_FINAL',
        'FULL', 'PROOF_REQUIRED', 'PROOF_INVALID', 'CONSENT_REQUIRED', 'CANNOT_CANCEL_STARTED',
        'CANNOT_CANCEL_STATUS', 'RESUBMIT_NOT_ALLOWED', 'RESUBMIT_LIMIT', 'INVALID_TRANSITION',
        'ALREADY_PROCESSED', 'STORAGE_FAILED',
    ];

    $messages = require lang_path('id/registration.php');

    foreach ($codes as $code) {
        expect($messages['errors'])->toHaveKey($code);
        expect($messages['errors'][$code])->toBeString()->not->toBeEmpty();
    }
});

it('has a flash message for every documented action', function () {
    $keys = [
        'account_created', 'profile_saved', 'password_changed', 'verification_resent',
        'organizer_application_sent', 'event_draft_saved', 'event_published', 'event_cancelled',
        'registration_submitted', 'registration_confirmed', 'registration_cancelled',
        'proof_resubmitted', 'registration_approved', 'registration_revision',
        'registration_rejected', 'link_copied', 'account_suspended', 'account_activated',
        'event_hidden', 'event_unhidden', 'generic_error',
    ];

    foreach ($keys as $key) {
        expect(__("registration.flash.{$key}"))->toBeString()->not->toBeEmpty();
        expect(__("registration.flash.{$key}"))->not->toBe("registration.flash.{$key}");
    }
});
