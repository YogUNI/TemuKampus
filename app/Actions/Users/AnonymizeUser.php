<?php

namespace App\Actions\Users;

use App\Enums\OrganizationRole;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\ModerationLog;
use App\Models\OrganizationMember;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Anonimisasi akun atas permintaan pengguna, dieksekusi oleh Superadmin
 * (NFR-02, docs/06 "Prosedur penghapusan akun").
 *
 * users: name → "Pengguna dihapus", email → "deleted-{id}@invalid",
 * nim/phone/institution_name/null, avatar dihapus, status suspended,
 * password acak; keanggotaan organisasi dihapus (BR-18); bukti bayar
 * dihapus segera; pendaftaran dipertahankan tanpa PII.
 */
class AnonymizeUser
{
    /**
     * @throws DomainException
     */
    public function handle(User $target, User $superadmin): User
    {
        if ($target->id === $superadmin->id) {
            throw new DomainException('Anda tidak dapat menganonimkan akun Anda sendiri.');
        }

        if ($target->role === Role::Superadmin) {
            throw new DomainException('Akun superadmin tidak dapat dianonimkan.');
        }

        if (Str::startsWith($target->email ?? '', 'deleted-')) {
            throw new DomainException('Akun ini sudah dianonimkan sebelumnya.');
        }

        /** @var OrganizationMember|null $ownership */
        $ownership = OrganizationMember::query()
            ->where('user_id', $target->id)
            ->where('role', OrganizationRole::Owner)
            ->with('organization')
            ->first();

        if ($ownership !== null) {
            throw new DomainException(
                "Akun ini masih menjadi pemilik '{$ownership->organization->name}'. Pindahkan kepemilikan atau bekukan organisasi tersebut terlebih dahulu."
            );
        }

        return DB::transaction(function () use ($target, $superadmin): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            // Hapus avatar publik & bukti bayar (PII) — file dihapus, baris tetap.
            if ($locked->avatar_path !== null) {
                Storage::disk('public')->delete($locked->avatar_path);
            }

            $proofPaths = $locked->registrations()
                ->whereNotNull('payment_proof_path')
                ->pluck('payment_proof_path');

            foreach ($proofPaths as $path) {
                Storage::disk('proofs')->delete((string) $path);
            }

            $locked->registrations()
                ->whereNotNull('payment_proof_path')
                ->update([
                    'payment_proof_path' => null,
                    'payment_proof_hash' => null,
                    'proof_uploaded_at' => null,
                ]);

            // Hapus keanggotaan organisasi (BR-18)
            OrganizationMember::query()
                ->where('user_id', $locked->id)
                ->delete();

            $locked->forceFill([
                'name' => 'Pengguna dihapus',
                'email' => 'deleted-'.$locked->id.'@invalid',
                'nim' => null,
                'phone' => null,
                'institution_name' => null,
                'avatar_path' => null,
                'status' => UserStatus::Suspended,
                'suspended_at' => now(),
                'suspended_reason' => 'Akun dihapus atas permintaan pemilik data. (anonimisasi)',
                'password' => Hash::make((string) Str::uuid()),
                // BR-18: role admin hanya sah bila masih menjadi anggota ≥ 1 organisasi
                'role' => $locked->role === Role::Admin ? Role::User : $locked->role,
            ])->save();

            ModerationLog::create([
                'actor_id' => $superadmin->id,
                'action' => 'user.anonymize',
                'target_type' => 'user',
                'target_id' => $locked->id,
                'reason' => 'Permintaan penghapusan akun (NFR-02).',
                'meta' => [
                    'deleted_email' => $target->email,
                    'proof_files_removed' => $proofPaths->count(),
                ],
            ]);

            return $locked;
        });
    }
}
