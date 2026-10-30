<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationGateState;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Service evaluasi panel CTA pendaftaran pada detail event (F-17, docs/01-PRD.md §7.4.1).
 *
 * Urutan evaluasi bersifat deterministik (1 s.d. 11) dan dipakai ulang pada server
 * saat pengiriman form pendaftaran (POST /e/{slug}/daftar) agar tombol antarmuka
 * dan aturan otorisasi server tidak pernah berbeda.
 */
class RegistrationGate
{
    public function __construct(
        protected EligibilityChecker $eligibilityChecker = new EligibilityChecker,
    ) {}

    /**
     * Jalankan evaluasi 11 state pendaftaran untuk pengguna pada event tertentu.
     */
    public function check(Event $event, ?User $user = null, ?CarbonInterface $now = null): RegistrationGateResult
    {
        $now ??= now();

        // 1. Event dibatalkan -> banner "Event dibatalkan", tanpa CTA (PRD §7.4.1 #1)
        if ($event->status === EventStatus::Cancelled) {
            $existingRegistration = $user !== null ? $this->findUserRegistration($event, $user) : null;

            return new RegistrationGateResult(
                state: RegistrationGateState::EventCancelled,
                canRegister: false,
                label: null,
                message: 'Event ini dibatalkan oleh penyelenggara.',
                actionUrl: null,
                registration: $existingRegistration,
            );
        }

        // 2. Event sudah berakhir -> "Pendaftaran ditutup (acara selesai)" (PRD §7.4.1 #2)
        if ($event->hasEnded($now)) {
            $existingRegistration = $user !== null ? $this->findUserRegistration($event, $user) : null;

            return new RegistrationGateResult(
                state: RegistrationGateState::EventEnded,
                canRegister: false,
                label: 'Pendaftaran ditutup (acara selesai)',
                message: 'Acara ini sudah selesai.',
                actionUrl: null,
                registration: $existingRegistration,
            );
        }

        // 3. Belum login -> tombol "Masuk untuk daftar" (PRD §7.4.1 #3)
        if ($user === null) {
            return new RegistrationGateResult(
                state: RegistrationGateState::Guest,
                canRegister: false,
                label: 'Masuk untuk daftar',
                message: 'Masuk dengan akunmu untuk mendaftar event ini.',
                actionUrl: route('login', ['redirect' => url('/e/'.$event->slug)]),
            );
        }

        // 4. Email belum terverifikasi -> "Verifikasi email dulu" (PRD §7.4.1 #4)
        if (! $user->hasVerifiedEmail()) {
            return new RegistrationGateResult(
                state: RegistrationGateState::UnverifiedEmail,
                canRegister: false,
                label: 'Verifikasi email dulu',
                message: 'Verifikasi emailmu dulu untuk mendaftar event.',
                actionUrl: route('verification.notice'),
            );
        }

        // 5. Profil belum lengkap -> "Lengkapi profil" (PRD §7.4.1 #5, BR-02)
        if (! $user->isProfileComplete()) {
            return new RegistrationGateResult(
                state: RegistrationGateState::IncompleteProfile,
                canRegister: false,
                label: 'Lengkapi profil',
                message: 'Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.',
                actionUrl: route('profile.show'),
            );
        }

        // 6. Sudah punya tiket aktif -> tombol "Lihat tiket" + status (PRD §7.4.1 #6, BR-07)
        $existingRegistration = $this->findUserRegistration($event, $user);
        if ($existingRegistration !== null) {
            $isRejected = $existingRegistration->status === RegistrationStatus::Rejected;
            $orgName = $event->organization->name;

            $message = $isRejected
                ? "Pendaftaranmu ditolak panitia. Hubungi {$orgName} kalau ini keliru."
                : 'Kamu sudah terdaftar di event ini.';

            return new RegistrationGateResult(
                state: RegistrationGateState::AlreadyRegistered,
                canRegister: false,
                label: 'Lihat tiket',
                message: $message,
                actionUrl: route('tickets.show', $existingRegistration->ticket_code),
                registration: $existingRegistration,
            );
        }

        // 7. Tidak eligible -> pesan alasan spesifik (PRD §7.4.1 #7, BR-04)
        $ineligibilityReason = $this->checkEligibility($event, $user);
        if ($ineligibilityReason !== null) {
            return new RegistrationGateResult(
                state: RegistrationGateState::NotEligible,
                canRegister: false,
                label: 'Tidak memenuhi syarat',
                message: $ineligibilityReason,
                actionUrl: route('events.index', ['cocok' => 1]),
                reason: $ineligibilityReason,
            );
        }

        // 8. Pendaftaran belum dibuka -> "Dibuka pada <tanggal>" (PRD §7.4.1 #8, BR-05)
        $opensAt = $event->registrationOpensAt();
        if ($opensAt !== null && $now->lessThan($opensAt)) {
            $dateLabel = $opensAt->translatedFormat('j M Y, H.i');

            return new RegistrationGateResult(
                state: RegistrationGateState::NotOpenYet,
                canRegister: false,
                label: 'Dibuka pada '.$opensAt->translatedFormat('j M'),
                message: "Pendaftaran dibuka pada {$dateLabel} WIB.",
                actionUrl: null,
            );
        }

        // 9. Pendaftaran ditutup -> "Pendaftaran ditutup" (PRD §7.4.1 #9, BR-05)
        $closesAt = $event->registrationClosesAt();
        if ($closesAt !== null && $now->greaterThanOrEqualTo($closesAt)) {
            return new RegistrationGateResult(
                state: RegistrationGateState::RegistrationClosed,
                canRegister: false,
                label: 'Pendaftaran ditutup',
                message: 'Pendaftaran sudah ditutup.',
                actionUrl: null,
            );
        }

        // 10. Kuota penuh -> "Kuota penuh" (PRD §7.4.1 #10, BR-06)
        if ($event->quota !== null && $event->registrationsCount >= $event->quota) {
            return new RegistrationGateResult(
                state: RegistrationGateState::QuotaFull,
                canRegister: false,
                label: 'Kuota penuh',
                message: 'Kuota sudah penuh. Lihat event lain yang cocok untukmu.',
                actionUrl: route('events.index'),
            );
        }

        // 11. Selain itu -> tombol "Daftar" (berbayar: "Daftar & bayar") (PRD §7.4.1 #11)
        $label = $event->is_paid ? 'Daftar & bayar' : 'Daftar';

        return new RegistrationGateResult(
            state: RegistrationGateState::Open,
            canRegister: true,
            label: $label,
            message: null,
            actionUrl: route('registrations.create', $event->slug),
        );
    }

    /**
     * Temukan registrasi pengguna yang relevan (aktif atau ditolak secara final).
     */
    protected function findUserRegistration(Event $event, User $user): ?Registration
    {
        if ($event->relationLoaded('registrations')) {
            /** @var Registration|null $loaded */
            $loaded = $event->registrations
                ->where('user_id', $user->id)
                ->first(fn (Registration $r): bool => $r->status->isActive() || $r->status === RegistrationStatus::Rejected);

            return $loaded;
        }

        return Registration::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where(function (Builder $query): void {
                $query->whereIn('status', Registration::activeStatusValues())
                    ->orWhere('status', RegistrationStatus::Rejected);
            })
            ->first();
    }

    /**
     * Evaluasi eligibilitas peserta sesuai aturan BR-04 dan Arch §7.2 via EligibilityChecker.
     */
    protected function checkEligibility(Event $event, User $user): ?string
    {
        return $this->eligibilityChecker->summaryReason($user, $event);
    }
}
