<?php

namespace App\Services;

use App\Enums\RegistrationGateState;
use App\Models\Registration;

/**
 * Nilai hasil evaluasi RegistrationGate (F-17, PRD §7.4.1).
 *
 * @property-read string|null $action_url
 * @property-read bool $can_register
 */
final readonly class RegistrationGateResult
{
    /**
     * @param  RegistrationGateState  $state  Salah satu dari 11 status evaluasi CTA
     * @param  bool  $canRegister  Apakah pengguna dapat membuka halaman pendaftaran
     * @param  string|null  $label  Label tombol CTA (misal: "Daftar", "Masuk untuk daftar")
     * @param  string|null  $message  Pesan keterangan atau alasan penolakan
     * @param  string|null  $actionUrl  URL tujuan saat tombol CTA diklik
     * @param  Registration|null  $registration  Data registrasi aktif milik user bila sudah terdaftar
     * @param  string|null  $reason  Alasan spesifik ineligibilitas bila state NotEligible
     */
    public function __construct(
        public RegistrationGateState $state,
        public bool $canRegister,
        public ?string $label,
        public ?string $message,
        public ?string $actionUrl,
        public ?Registration $registration = null,
        public ?string $reason = null,
    ) {}

    public function is(RegistrationGateState $state): bool
    {
        return $this->state === $state;
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'action_url' => $this->actionUrl,
            'can_register' => $this->canRegister,
            default => null,
        };
    }

    public function __isset(string $name): bool
    {
        return in_array($name, ['action_url', 'can_register'], true);
    }
}
