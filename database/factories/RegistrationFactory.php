<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Factories\Concerns\FillsProtectedColumns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    use FillsProtectedColumns;

    /**
     * Kode tiket yang sudah dipakai dalam proses ini (kolom unik).
     *
     * @var array<string, true>
     */
    protected static array $usedTicketCodes = [];

    /**
     * Tanpa karakter ambigu: 0/O dan 1/I tidak dipakai.
     */
    protected const TICKET_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'ticket_code' => $this->ticketCode(),
            'amount_due' => 0,
            'consent_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->withProtected([
            'status' => RegistrationStatus::PendingVerification->value,
        ]);
    }

    public function pending(): static
    {
        return $this->withProtected(['status' => RegistrationStatus::PendingVerification->value]);
    }

    public function confirmed(): static
    {
        return $this->withProtected([
            'status' => RegistrationStatus::Confirmed->value,
            'verified_at' => now(),
        ]);
    }

    public function needsRevision(?string $note = null): static
    {
        return $this->withProtected([
            'status' => RegistrationStatus::NeedsRevision->value,
            'review_note' => $note ?? 'Bukti transfer buram, mohon unggah ulang.',
        ]);
    }

    public function rejected(): static
    {
        return $this->withProtected([
            'status' => RegistrationStatus::Rejected->value,
            'review_note' => 'Bukti transfer bukan untuk acara ini.',
        ]);
    }

    public function cancelled(): static
    {
        return $this->withProtected([
            'status' => RegistrationStatus::Cancelled->value,
            'cancelled_at' => now(),
        ]);
    }

    public function withProof(?string $path = null): static
    {
        return $this->afterMaking(function (Registration $registration) use ($path): void {
            $path ??= 'proofs/2026/11/'.Str::uuid().'.jpg';

            $registration->forceFill([
                'payment_proof_path' => $path,
                'payment_proof_hash' => hash('sha256', $path),
                'proof_uploaded_at' => now(),
            ]);
        });
    }

    public function checkedIn(): static
    {
        return $this->confirmed()->withProtected([
            'checked_in_at' => now(),
        ]);
    }

    protected function ticketCode(): string
    {
        $alphabet = self::TICKET_ALPHABET;
        $max = strlen($alphabet) - 1;

        do {
            $code = 'TK-';

            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
        } while (isset(static::$usedTicketCodes[$code]));

        static::$usedTicketCodes[$code] = true;

        return $code;
    }
}
