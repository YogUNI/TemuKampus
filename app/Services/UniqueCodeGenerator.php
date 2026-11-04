<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Cache;

/**
 * Service pemesanan dan pengelolaan kode unik pembayaran (1–999) (BR-09, ARCHITECTURE §7.3, F-19).
 *
 * Menggunakan Cache atomik (database cache store) untuk pemesanan sementara tanpa menahan kuota tiket (D-04).
 * Dipakai saat peserta membuka form pendaftaran (reserve) dan saat pendaftaran disubmit (claim).
 */
class UniqueCodeGenerator
{
    /**
     * Jumlah percobaan maksimal mencari kode unik yang belum terpakai sebelum menyerah.
     */
    protected const MAX_ATTEMPTS = 30;

    /**
     * Pesan kode unik acak untuk pengguna pada event tertentu (dipanggil saat GET form pendaftaran).
     *
     * Bersifat idempoten: membuka form dua kali menghasilkan kode unik yang sama selama TTL berlaku.
     * Tidak mengurangi atau menahan kuota pendaftaran (D-04).
     *
     * @return int Mengembalikan angka 1–999, atau 0 bila event gratis / tidak memakai kode unik / slot kode habis.
     */
    public function reserve(Event $event, User $user): int
    {
        if (! $event->is_paid || ! $event->use_unique_code) {
            return 0;
        }

        $userKey = $this->userKey($event, $user);

        // 1. Cek apakah pengguna sudah memiliki kode aktif yang dipesan sebelumnya di cache
        if (Cache::has($userKey)) {
            $existingCode = (int) Cache::get($userKey);

            if ($existingCode > 0) {
                // Pastikan kode tersebut belum terlanjur dipakai pendaftaran aktif lain di DB
                $isUsedInDb = $this->isCodeUsedInDb($event, $existingCode);

                if (! $isUsedInDb) {
                    return $existingCode;
                }

                // Jika bentrok di DB, bersihkan key lama
                $this->release($event, $existingCode, $user);
            }
        }

        // 2. Ambil seluruh kode unik yang saat ini sedang aktif di DB untuk event ini
        $usedInDb = $this->getActiveCodesInDb($event);

        $ttlMinutes = (int) config('temukampus.unique_code_ttl_minutes', 120);
        $maxCode = (int) config('temukampus.unique_code_max', 999);

        // 3. Coba dapatkan kode acak 1–999 yang belum dipakai di DB maupun di Cache
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $candidate = random_int(1, $maxCode);

            if (in_array($candidate, $usedInDb, true)) {
                continue;
            }

            $codeKey = $this->codeKey($event, $candidate);

            // Cache::add bersifat atomik; bernilai true hanya jika key belum pernah ada
            if (Cache::add($codeKey, $user->id, now()->addMinutes($ttlMinutes))) {
                Cache::put($userKey, $candidate, now()->addMinutes($ttlMinutes));

                return $candidate;
            }
        }

        // Jika setelah percobaan semua slot kode bentrok, kembalikan 0 (nominal tanpa kode unik)
        return 0;
    }

    /**
     * Klaim kode unik resmi di dalam transaksi DB saat RegisterToEvent diproses.
     *
     * Event harus sudah terkunci (lockForUpdate).
     * Jika kode reservasi masih valid dan belum dipakai orang lain, pakai dan bersihkan cache.
     * Jika sudah kedaluwarsa atau bentrok, cari kode baru secara langsung.
     *
     * @return int Mengembalikan kode unik (1–999) atau 0 jika tidak ada kode unik.
     */
    public function claim(Event $event, User $user, ?int $preferredCode = null): int
    {
        if (! $event->is_paid || ! $event->use_unique_code) {
            return 0;
        }

        // Kode yang ditampilkan di form (hidden field) diutamakan: peserta sudah
        // melihat nominal itu, jadi jangan diam-diam ganti kode saat submit.
        if ($preferredCode !== null && $preferredCode > 0 && ! $this->isCodeUsedInDb($event, $preferredCode)) {
            $this->release($event, $preferredCode, $user);

            return $preferredCode;
        }

        $userKey = $this->userKey($event, $user);
        $cachedCode = Cache::has($userKey) ? (int) Cache::get($userKey) : null;

        if ($cachedCode !== null && $cachedCode > 0) {
            $isUsedInDb = $this->isCodeUsedInDb($event, $cachedCode);

            if (! $isUsedInDb) {
                // Bersihkan cache karena kode ini sekarang resmi masuk ke tabel registrations di DB
                $this->release($event, $cachedCode, $user);

                return $cachedCode;
            }
        }

        // Kedaluwarsa atau bentrok: generate kode baru secara langsung
        $newCode = $this->reserve($event, $user);

        if ($newCode > 0) {
            $this->release($event, $newCode, $user);
        }

        return $newCode;
    }

    /**
     * Lepaskan kunci cache untuk kode unik dan/atau user tertentu.
     * Dipanggil saat registrasi berhasil diclaim, dibatalkan, atau kedaluwarsa.
     */
    public function release(Event $event, ?int $uniqueCode = null, ?User $user = null): void
    {
        if ($uniqueCode !== null && $uniqueCode > 0) {
            Cache::forget($this->codeKey($event, $uniqueCode));
        }

        if ($user !== null) {
            Cache::forget($this->userKey($event, $user));
        }
    }

    /**
     * Ambil kode unik yang sedang dipesan user saat ini jika ada (tanpa membuat baru).
     */
    public function getReservedCode(Event $event, User $user): ?int
    {
        $code = Cache::get($this->userKey($event, $user));

        return $code !== null ? (int) $code : null;
    }

    /**
     * Hitung total nominal transfer yang harus dibayar (harga dasar + kode unik).
     */
    public function calculateAmountDue(Event $event, int $uniqueCode): int
    {
        return $event->price + max(0, $uniqueCode);
    }

    /**
     * Format teks instruksi transfer ramah untuk form pendaftaran.
     */
    public function transferInstruction(Event $event, int $uniqueCode): string
    {
        $total = $this->calculateAmountDue($event, $uniqueCode);
        $formatted = Rupiah::format($total);

        if ($uniqueCode > 0) {
            return "Transfer persis {$formatted} agar panitia lebih cepat memverifikasi.";
        }

        return "Transfer sebesar {$formatted} ke rekening atau QRIS tertera.";
    }

    /**
     * Ambil array seluruh unique_code aktif di DB untuk event ini.
     *
     * @return array<int, int>
     */
    protected function getActiveCodesInDb(Event $event): array
    {
        return $event->registrations()
            ->active()
            ->whereNotNull('unique_code')
            ->pluck('unique_code')
            ->map(fn ($code): int => (int) $code)
            ->all();
    }

    /**
     * Periksa apakah suatu kode sudah terpakai di DB oleh pendaftaran aktif.
     */
    protected function isCodeUsedInDb(Event $event, int $code): bool
    {
        return $event->registrations()
            ->active()
            ->where('unique_code', $code)
            ->exists();
    }

    /**
     * Key cache untuk pencatatan kode unik -> user: paycode:{event_id}:{code}
     */
    public function codeKey(Event $event, int $code): string
    {
        return "paycode:{$event->id}:{$code}";
    }

    /**
     * Key cache untuk pencatatan user -> kode unik: paycode:user:{event_id}:{user_id}
     */
    public function userKey(Event $event, User $user): string
    {
        return "paycode:user:{$event->id}:{$user->id}";
    }
}
