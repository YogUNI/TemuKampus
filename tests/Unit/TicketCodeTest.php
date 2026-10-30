<?php

use App\Models\Registration;
use App\Support\TicketCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('TicketCode generates valid code with default TK prefix and 6 random characters', function () {
    $code = TicketCode::generate();

    expect($code)->toStartWith('TK-')
        ->and(strlen($code))->toBe(9) // 'TK-' (3) + 6 random chars = 9
        ->and(TicketCode::isValid($code))->toBeTrue();
});

test('TicketCode charset strictly excludes ambiguous characters 0, O, 1, I, and L', function () {
    $charset = TicketCode::charset();

    expect($charset)->not->toContain('0')
        ->and($charset)->not->toContain('O')
        ->and($charset)->not->toContain('1')
        ->and($charset)->not->toContain('I')
        ->and($charset)->not->toContain('L')
        ->and(strlen($charset))->toBe(31);
});

test('TicketCode random produces string of requested length using allowed characters only', function () {
    $random6 = TicketCode::random(6);
    $random10 = TicketCode::random(10);

    expect(strlen($random6))->toBe(6)
        ->and(strlen($random10))->toBe(10);

    $allowedRegex = '/^['.TicketCode::CHARSET.']+$/';
    expect((bool) preg_match($allowedRegex, $random6))->toBeTrue()
        ->and((bool) preg_match($allowedRegex, $random10))->toBeTrue();
});

test('TicketCode isValid validates correct and rejects ambiguous or malformed formats', function () {
    // Valid cases
    expect(TicketCode::isValid('TK-7F3KQ9'))->toBeTrue()
        ->and(TicketCode::isValid('TK-D9K49Q'))->toBeTrue()
        ->and(TicketCode::isValid('TK-234567'))->toBeTrue()
        ->and(TicketCode::isValid('tk-7f3kq9'))->toBeTrue(); // case-insensitive check

    // Invalid: contains 0, O, 1, I, L
    expect(TicketCode::isValid('TK-703KQ9'))->toBeFalse() // contains '0'
        ->and(TicketCode::isValid('TK-7O3KQ9'))->toBeFalse() // contains 'O'
        ->and(TicketCode::isValid('TK-713KQ9'))->toBeFalse() // contains '1'
        ->and(TicketCode::isValid('TK-7I3KQ9'))->toBeFalse() // contains 'I'
        ->and(TicketCode::isValid('TK-7L3KQ9'))->toBeFalse(); // contains 'L'

    // Invalid: wrong length or malformed
    expect(TicketCode::isValid('TK-12345'))->toBeFalse()
        ->and(TicketCode::isValid('TK-1234567'))->toBeFalse()
        ->and(TicketCode::isValid('XX-7F3KQ9'))->toBeFalse()
        ->and(TicketCode::isValid('TK7F3KQ9'))->toBeFalse()
        ->and(TicketCode::isValid(''))->toBeFalse()
        ->and(TicketCode::isValid(null))->toBeFalse();
});

test('TicketCode normalize trims whitespace and converts to uppercase', function () {
    expect(TicketCode::normalize('  tk-7f3kq9  '))->toBe('TK-7F3KQ9')
        ->and(TicketCode::normalize(null))->toBe('');
});

test('TicketCode generate avoids collision with existing registrations in database', function () {
    // Create a known registration with specific code using factory
    $existingCode = 'TK-7F3KQ9';
    Registration::factory()->create([
        'ticket_code' => $existingCode,
    ]);

    // Generate 20 new codes and ensure none collide with the existing one
    for ($i = 0; $i < 20; $i++) {
        $newCode = TicketCode::generate();
        expect($newCode)->not->toBe($existingCode)
            ->and(TicketCode::isValid($newCode))->toBeTrue();
    }
});
