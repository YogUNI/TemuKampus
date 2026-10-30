<?php

namespace App\Services;

/**
 * Hasil evaluasi kelayakan peserta (BR-04, ARCHITECTURE §7.2).
 */
readonly class EligibilityResult
{
    public function __construct(
        public bool $ok,
        public ?string $reason = null,
    ) {}

    public static function allowed(): self
    {
        return new self(true, null);
    }

    public static function denied(string $reason): self
    {
        return new self(false, $reason);
    }

    public function isAllowed(): bool
    {
        return $this->ok;
    }

    public function isDenied(): bool
    {
        return ! $this->ok;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }
}
