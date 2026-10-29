<?php

namespace App\Services;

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
}
