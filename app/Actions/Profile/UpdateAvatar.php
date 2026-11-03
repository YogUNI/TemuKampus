<?php

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kelola foto profil pengguna (disk public `avatars`, nama file acak).
 *
 * Crop/zoom dilakukan di klien (kanvas 512×512); aksi ini hanya menerima
 * gambar akhir, menyimpannya, dan membersihkan foto lama.
 */
final class UpdateAvatar
{
    public const MAX_KB = 4096;

    public const EXPORT_SIZE = 512;

    public function update(User $user, UploadedFile $file): string
    {
        $previous = $user->avatar_path;

        // Nama acak tanpa ekstensi asli: paksa penyajian lewat Storage::url
        // (tipe MIME tetap valid karena ditulis dari stream file asli).
        $path = $file->storeAs('avatars', Str::random(40).'.'.$file->guessExtension(), 'public');

        if ($path === false) {
            throw new \RuntimeException('Gagal menyimpan foto profil.');
        }

        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous !== null && $previous !== $path) {
            Storage::disk('public')->delete($previous);
        }

        return $path;
    }

    public function remove(User $user): void
    {
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => null])->save();

        if ($previous !== null) {
            Storage::disk('public')->delete($previous);
        }
    }
}
