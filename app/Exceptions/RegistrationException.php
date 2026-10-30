<?php

namespace App\Exceptions;

use App\Enums\EventStatus;
use App\Models\Event;
use RuntimeException;
use Throwable;

/**
 * Pengecualian domain untuk proses pendaftaran event (ARCHITECTURE §7.4, docs/07 §2).
 *
 * Membawa pesan terjemahan bahasa Indonesia, kode galat domain, serta URL/Label tindakan UI yang relevan.
 */
class RegistrationException extends RuntimeException
{
    public function __construct(
        string $message,
        protected string $errorCode = 'REGISTRATION_ERROR',
        int $code = 0,
        ?Throwable $previous = null,
        protected ?string $actionUrl = null,
        protected ?string $actionLabel = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getActionUrl(): ?string
    {
        return $this->actionUrl;
    }

    public function getActionLabel(): ?string
    {
        return $this->actionLabel;
    }

    public static function profileIncomplete(?string $message = null): self
    {
        return new self(
            $message ?? 'Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.',
            'PROFILE_INCOMPLETE',
            actionUrl: route('profile.show'),
            actionLabel: 'Lengkapi profil'
        );
    }

    public static function emailUnverified(?string $message = null): self
    {
        return new self(
            $message ?? 'Verifikasi emailmu dulu untuk mendaftar event.',
            'EMAIL_UNVERIFIED',
            actionUrl: route('verification.notice'),
            actionLabel: 'Verifikasi email'
        );
    }

    public static function accountSuspended(?string $message = null): self
    {
        return new self(
            $message ?? 'Akunmu ditangguhkan, jadi belum bisa mendaftar.',
            'ACCOUNT_SUSPENDED'
        );
    }

    public static function closed(Event $event): self
    {
        $now = now();

        if ($event->status === EventStatus::Draft) {
            return new self('Event ini belum dibuka.', 'EVENT_NOT_PUBLISHED');
        }

        if ($event->status === EventStatus::Cancelled) {
            return new self('Event ini dibatalkan oleh penyelenggara.', 'EVENT_CANCELLED');
        }

        if ($event->hidden_at !== null) {
            return new self('Event ini sedang tidak tersedia.', 'EVENT_HIDDEN');
        }

        if ($event->hasEnded($now)) {
            return new self('Acara ini sudah selesai.', 'EVENT_ENDED');
        }

        $opensAt = $event->registrationOpensAt();
        if ($opensAt !== null && $now->lessThan($opensAt)) {
            $formattedDate = $opensAt->locale('id')->isoFormat('D MMMM Y, HH:mm');

            return new self("Pendaftaran dibuka pada {$formattedDate}.", 'NOT_OPEN_YET');
        }

        return new self('Pendaftaran sudah ditutup.', 'CLOSED');
    }

    public static function notEligible(string $reason): self
    {
        return new self(
            "Event ini khusus {$reason}.",
            'NOT_ELIGIBLE',
            actionUrl: route('events.index', ['cocok' => 1]),
            actionLabel: 'Lihat event yang cocok untukmu'
        );
    }

    public static function notEligibleUnknownProgram(): self
    {
        return new self(
            'Program studimu belum dikenali sistem. Hubungi admin lewat halaman Bantuan.',
            'NOT_ELIGIBLE_UNKNOWN_PROGRAM',
            actionUrl: route('legal.privacy'),
            actionLabel: 'Bantuan'
        );
    }

    public static function alreadyRegistered(): self
    {
        return new self(
            'Kamu sudah terdaftar di event ini.',
            'ALREADY_REGISTERED'
        );
    }

    public static function rejectedFinal(?string $orgName = null): self
    {
        $target = $orgName ? "panitia {$orgName}" : 'panitia';

        return new self(
            "Pendaftaranmu ditolak panitia. Hubungi {$target} kalau ini keliru.",
            'REJECTED_FINAL'
        );
    }

    public static function full(): self
    {
        return new self(
            'Kuota sudah penuh. Lihat event lain yang cocok untukmu.',
            'FULL',
            actionUrl: route('events.index'),
            actionLabel: 'Lihat event lain'
        );
    }

    public static function proofRequired(): self
    {
        return new self(
            'Unggah bukti bayar untuk menyelesaikan pendaftaran.',
            'PROOF_REQUIRED'
        );
    }

    public static function proofInvalid(?string $message = null): self
    {
        return new self(
            $message ?? 'Berkas harus berupa gambar JPG, PNG, atau WebP dan maksimal 4 MB.',
            'PROOF_INVALID'
        );
    }

    public static function consentRequired(): self
    {
        return new self(
            'Centang persetujuan penggunaan data untuk melanjutkan.',
            'CONSENT_REQUIRED'
        );
    }

    public static function cannotCancelStarted(): self
    {
        return new self(
            'Pendaftaran tidak bisa dibatalkan karena acara sudah dimulai.',
            'CANNOT_CANCEL_STARTED'
        );
    }

    public static function cannotCancelStatus(): self
    {
        return new self(
            'Pendaftaran dengan status ini tidak bisa dibatalkan.',
            'CANNOT_CANCEL_STATUS'
        );
    }

    public static function storageFailed(): self
    {
        return new self(
            'Gagal menyimpan berkas. Coba lagi.',
            'STORAGE_FAILED'
        );
    }
}
