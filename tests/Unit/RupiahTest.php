<?php

use App\Support\Rupiah;

it('formats rupiah with dots as thousand separators', function (int $amount, string $expected) {
    expect(Rupiah::format($amount))->toBe($expected);
})->with([
    [0, 'Rp 0'],
    [5_000, 'Rp 5.000'],
    [25_137, 'Rp 25.137'],
    [1_250_000, 'Rp 1.250.000'],
]);

it('labels zero as gratis', function () {
    expect(Rupiah::label(0))->toBe('Gratis')
        ->and(Rupiah::label(25_000))->toBe('Rp 25.000');
});
