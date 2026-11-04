<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;

class EventPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar acara panitia (F-24).
     */
    public function viewAny(User $user): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return in_array($user->role, [Role::Admin, Role::Superadmin], true);
    }

    /**
     * Tentukan apakah pengguna (atau tamu publik) dapat melihat detail acara (docs/02-ARCHITECTURE.md §11).
     *
     * Acara yang visible() (terbit dan tidak disembunyikan) dapat dilihat oleh siapa pun.
     * Acara draft, hidden, atau cancelled tanpa pendaftar hanya dapat dilihat oleh
     * anggota organisasi pemilik acara atau Superadmin.
     */
    public function view(?User $user, Event $event): bool
    {
        // Jika organisasi ditangguhkan, acara tidak dapat dilihat publik
        if ($event->organization->isSuspended()) {
            return $user !== null
                && $user->isActive()
                && ($user->role === Role::Superadmin || $user->isMemberOf($event->organization));
        }

        // Acara publik yang terbit dan tidak disembunyikan
        if ($event->status === EventStatus::Published && $event->hidden_at === null) {
            return true;
        }

        // Acara dibatalkan: tetap dapat dilihat oleh peserta yang telah terdaftar
        if ($event->status === EventStatus::Cancelled && $user !== null) {
            $isParticipant = $event->registrations()
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed,
                    RegistrationStatus::PendingVerification,
                    RegistrationStatus::NeedsRevision,
                ])
                ->exists();

            if ($isParticipant) {
                return true;
            }
        }

        if (! $user || ! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat melihat halaman pratinjau panitia (F-14).
     * Wajib: anggota organisasi pemilik acara atau Superadmin (bahkan bila acara sudah terbit).
     */
    public function preview(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat membuat acara baru (docs/02-ARCHITECTURE.md §11).
     * Wajib: role admin atau superadmin, dan menjadi anggota di organisasi aktif.
     */
    public function create(User $user, ?Organization $organization = null): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($user->role !== Role::Admin) {
            return false;
        }

        if ($organization !== null) {
            return $user->isMemberOf($organization) && $organization->isActive();
        }

        return $user->organizations()
            ->where('organizations.status', OrganizationStatus::Active)
            ->exists();
    }

    /**
     * Tentukan apakah pengguna dapat mengubah data acara (BR-14, BR-15, ARCHITECTURE §11).
     * Wajib: anggota organisasi pemilik acara, event tidak disembunyikan oleh Superadmin.
     */
    public function update(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        // BR-15: Acara disembunyikan Superadmin mengunci tombol ubah bagi panitia
        if ($event->hidden_at !== null) {
            return false;
        }

        // Pembatalan bersifat permanen (BR-15): event yang dibatalkan tidak bisa diedit lagi
        if ($event->status === EventStatus::Cancelled) {
            return false;
        }

        if ($event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat mempublikasikan acara (F-14, BR-15).
     */
    public function publish(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->hidden_at !== null || $event->status === EventStatus::Cancelled || $event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan publikasi kembali ke draf (BR-28).
     * Hanya diizinkan bila jumlah pendaftaran aktif = 0.
     */
    public function unpublish(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($event->status !== EventStatus::Published) {
            return false;
        }

        // BR-28: Event published tidak boleh kembali ke draf jika sudah ada pendaftaran aktif
        if ($event->registrations()->active()->exists()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->hidden_at !== null || $event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan acara (F-14, BR-15).
     */
    public function cancel(User $user, Event $event): bool
    {
        if (! $user->isActive() || $event->status === EventStatus::Cancelled) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->hidden_at !== null || $event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat menggandakan acara (F-14).
     */
    public function duplicate(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat menghapus acara (FR-EVT-008, F-14).
     * Hanya acara berstatus draf tanpa pendaftaran apa pun yang boleh dihapus.
     */
    public function delete(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($event->status !== EventStatus::Draft || $event->registrations()->exists()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($event->organization->isSuspended()) {
            return false;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat melihat daftar pendaftar acara (F-24, ARCHITECTURE §11).
     * Mencegah IDOR: hanya anggota organisasi pemilik acara atau Superadmin.
     */
    public function viewRegistrants(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        return $user->isMemberOf($event->organization);
    }

    /**
     * Tentukan apakah pengguna dapat mengekspor rekap pendaftar acara (F-24, ARCHITECTURE §11).
     */
    public function exportSheet(User $user, Event $event): bool
    {
        return $this->viewRegistrants($user, $event);
    }

    /**
     * Tentukan apakah pengguna dapat menyembunyikan acara dari katalog publik (BR-15, ARCHITECTURE §11).
     * Hanya Superadmin.
     */
    public function hide(User $user, Event $event): bool
    {
        return $user->isActive()
            && $user->role === Role::Superadmin
            && $event->hidden_at === null;
    }

    /**
     * Tentukan apakah pengguna dapat menampilkan kembali acara yang disembunyikan (BR-15).
     * Hanya Superadmin.
     */
    public function unhide(User $user, Event $event): bool
    {
        return $user->isActive()
            && $user->role === Role::Superadmin
            && $event->hidden_at !== null;
    }

    /**
     * Tentukan apakah pengguna berhak melihat link WA grup dan URL meeting online (BR-13).
     * Hanya untuk:
     * 1. Pemilik pendaftaran yang berstatus confirmed
     * 2. Anggota organisasi pemilik acara (panitia)
     * 3. Superadmin
     */
    public function viewSensitiveDetails(User $user, Event $event): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($user->isMemberOf($event->organization)) {
            return true;
        }

        return $event->registrations()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->exists();
    }
}
