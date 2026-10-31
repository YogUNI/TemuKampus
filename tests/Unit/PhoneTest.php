<?php

use App\Support\Phone;

describe('Phone helper', function () {
    it('normalizes Indonesian phone numbers to E.164 format', function (string $input, string $expected) {
        expect(Phone::normalize($input))->toBe($expected);
    })->with([
        ['081234567890', '+6281234567890'],
        ['0812-3456-7890', '+6281234567890'],
        ['0812 3456 7890', '+6281234567890'],
        ['6281234567890', '+6281234567890'],
        ['+6281234567890', '+6281234567890'],
        ['+62 812-3456-7890', '+6281234567890'],
    ]);

    it('returns null for null or empty input', function () {
        expect(Phone::normalize(null))->toBeNull()
            ->and(Phone::normalize(''))->toBeNull()
            ->and(Phone::normalize('   '))->toBeNull();
    });

    it('validates Indonesian cell/WhatsApp numbers correctly', function (string $validPhone) {
        expect(Phone::isValid($validPhone))->toBeTrue();
    })->with([
        '0812 10 digit' => '0812345678',
        '0812 11 digit' => '08123456789',
        '0812 12 digit' => '081234567890',
        'with hyphens' => '0812-3456-7890',
        'with +62' => '+6281234567890',
        'with 62' => '6281234567890',
    ]);

    it('rejects invalid phone numbers', function (?string $invalidPhone) {
        expect(Phone::isValid($invalidPhone))->toBeFalse();
    })->with([
        'null' => null,
        'empty' => '',
        'too short' => '0812345',
        'too long' => '08123456789012345',
        'landline 021' => '0217654321',
        'invalid prefix' => '07123456789',
        'letters' => '0812ABCDEF',
    ]);

    it('generates WhatsApp link with country code and without plus sign', function (string $input, string $expected) {
        expect(Phone::waUrl($input))->toBe($expected);
    })->with([
        ['081234567890', 'https://wa.me/6281234567890'],
        ['+6281234567890', 'https://wa.me/6281234567890'],
        ['0812-3456-7890', 'https://wa.me/6281234567890'],
    ]);

    it('returns null waUrl for empty or null phone', function () {
        expect(Phone::waUrl(null))->toBeNull()
            ->and(Phone::waUrl(''))->toBeNull();
    });
});
