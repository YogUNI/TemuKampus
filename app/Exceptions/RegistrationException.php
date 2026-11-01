<?php

namespace App\Exceptions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Facades\Route;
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
        $actionUrl = Route::has('profile.show') ? route('profile.show') : url('/profil');

        return new self(
            $message ?? 'Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.',
            'PROFILE_INCOMPLETE',
            actionUrl: $actionUrl,
            actionLabel: 'Lengkapi profil'
        );
    }

    public static function emailUnverified(?string $message = null): self
    {
        $actionUrl = Route::has('verification.notice') ? route('verification.notice') : url('/email/verify');

        return new self(
            $message ?? 'Verifikasi emailmu dulu untuk mendaftar event.',
            'EMAIL_UNVERIFIED',
            actionUrl: $actionUrl,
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
        $message = str_starts_with($reason, 'Event ini ') ? $reason : "Event ini khusus {$reason}.";
        $actionUrl = Route::has('events.index')
            ? route('events.index', ['cocok' => 1])
            : url('/acara?cocok=1');

        return new self(
            $message,
            'NOT_ELIGIBLE',
            actionUrl: $actionUrl,
            actionLabel: 'Lihat event yang cocok untukmu'
        );
    }

    public static function notEligibleUnknownProgram(): self
    {
        $actionUrl = Route::has('legal.privacy')
            ? route('legal.privacy')
            : url('/bantuan');

        return new self(
            'Program studimu belum dikenali sistem. Hubungi admin lewat halaman Bantuan.',
            'NOT_ELIGIBLE_UNKNOWN_PROGRAM',
            actionUrl: $actionUrl,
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
        $actionUrl = Route::has('events.index') ? route('events.index') : url('/acara');

        return new self(
            'Kuota sudah penuh. Lihat event lain yang cocok untukmu.',
            'FULL',
            actionUrl: $actionUrl,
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

    public static function resubmitNotAllowed(?string $message = null): self
    {
        return new self(
            $message ?? 'Bukti baru hanya bisa dikirim ketika panitia meminta revisi.',
            'RESUBMIT_NOT_ALLOWED'
        );
    }

    public static function resubmitLimit(?string $message = null): self
    {
        return new self(
            $message ?? 'Batas pengiriman ulang bukti tercapai. Hubungi panitia.',
            'RESUBMIT_LIMIT'
        );
    }

    public static function storageFailed(): self
    {
        return new self(
            'Gagal menyimpan berkas. Coba lagi.',
            'STORAGE_FAILED'
        );
    }

    public static function invalidTransition(?string $message = null): self
    {
        return new self(
            $message ?? 'Status pendaftaran ini sudah berubah. Muat ulang halaman.',
            'INVALID_TRANSITION'
        );
    }

    public static function alreadyProcessed(?string $name = null): self
    {
        $message = $name
            ? "Sudah diproses oleh {$name}. Daftar diperbarui."
            : 'Pendaftaran ini sudah diproses panitia lain. Daftar diperbarui.';

        return new self(
            $message,
            'ALREADY_PROCESSED'
        );
    }

    public static function notConfirmedForCheckIn(): self
    {
        return new self(
            'Hanya pendaftaran dengan status Terkonfirmasi yang dapat melakukan check-in.',
            'NOT_CONFIRMED_FOR_CHECKIN'
        );
    }

    public static function alreadyCheckedIn(string $time, ?string $actorName = null): self
    {
        $by = $actorName ? " oleh {$actorName}" : '';

        return new self(
            "Peserta sudah check-in pada pukul {$time} WIB{$by}.",
            'ALREADY_CHECKED_IN'
        );
    }

    public static function notCheckedIn(): self
    {
        return new self(
            'Pendaftaran ini belum melakukan check-in.',
            'NOT_CHECKED_IN'
        );
    }
}
