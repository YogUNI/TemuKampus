<?php

namespace App\Services;

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Models\Event;

class EventPublishValidator
{
    /**
     * Periksa semua syarat kelengkapan publikasi event (F-14, BR-19, BR-21, BR-31).
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     step: int,
     *     step_name: string,
     *     passed: bool,
     *     message: string|null,
     * }>
     */
    public function checklist(Event $event): array
    {
        $items = [];

        // 1. Judul (Langkah 1)
        $title = trim((string) $event->title);
        $titlePassed = mb_strlen($title) >= 5 && mb_strlen($title) <= 160;
        $items['title'] = [
            'key' => 'title',
            'label' => 'Judul acara 5–160 karakter',
            'step' => 1,
            'step_name' => 'Informasi Utama',
            'passed' => $titlePassed,
            'message' => $titlePassed ? null : 'Judul acara wajib diisi minimal 5 karakter.',
        ];

        // 2. Kategori (Langkah 1)
        $categoryPassed = $event->category_id !== null;
        $items['category'] = [
            'key' => 'category',
            'label' => 'Kategori acara dipilih',
            'step' => 1,
            'step_name' => 'Informasi Utama',
            'passed' => $categoryPassed,
            'message' => $categoryPassed ? null : 'Kategori acara wajib dipilih.',
        ];

        // 3. Deskripsi (Langkah 1, Errata #2: 30-10.000 karakter)
        $desc = trim((string) $event->description);
        $descPassed = mb_strlen($desc) >= 30 && mb_strlen($desc) <= 10000;
        $items['description'] = [
            'key' => 'description',
            'label' => 'Deskripsi acara minimal 30 karakter',
            'step' => 1,
            'step_name' => 'Informasi Utama',
            'passed' => $descPassed,
            'message' => $descPassed ? null : 'Deskripsi acara wajib diisi minimal 30 karakter sebelum publikasi.',
        ];

        // 4. Poster (Langkah 1, BR-31 / Errata #5: wajib saat publish)
        $posterPassed = ! empty($event->poster_path);
        $items['poster'] = [
            'key' => 'poster',
            'label' => 'Poster acara sudah diunggah',
            'step' => 1,
            'step_name' => 'Informasi Utama',
            'passed' => $posterPassed,
            'message' => $posterPassed ? null : 'Poster acara wajib diunggah sebelum dipublikasikan.',
        ];

        // 5. Lokasi / Tautan Online (Langkah 2)
        $locationPassed = true;
        $locationMessage = null;
        if ($event->format === EventFormat::Offline || $event->format === EventFormat::Hybrid) {
            $loc = trim((string) $event->location_name);
            if (mb_strlen($loc) < 3) {
                $locationPassed = false;
                $locationMessage = 'Nama lokasi tatap muka wajib diisi minimal 3 karakter.';
            }
        }
        if ($event->format === EventFormat::Online || $event->format === EventFormat::Hybrid) {
            $onlineUrl = trim((string) $event->online_url);
            if ($onlineUrl === '' || filter_var($onlineUrl, FILTER_VALIDATE_URL) === false) {
                $locationPassed = false;
                $locationMessage = $locationMessage
                    ? $locationMessage.' Tautan meeting daring wajib berupa URL valid (http/https).'
                    : 'Tautan meeting daring wajib berupa URL valid (http/https).';
            }
        }
        $items['location'] = [
            'key' => 'location',
            'label' => 'Tempat / tautan meeting sesuai format',
            'step' => 2,
            'step_name' => 'Waktu & Tempat',
            'passed' => $locationPassed,
            'message' => $locationMessage,
        ];

        // 6. Jadwal Acara (Langkah 2, BR-21: masa depan, end > start, durasi <= 14 hari)
        $schedulePassed = true;
        $scheduleMessage = null;
        if ($event->start_at === null || $event->end_at === null) {
            $schedulePassed = false;
            $scheduleMessage = 'Waktu mulai dan selesai acara wajib diisi.';
        } elseif ($event->start_at->isPast()) {
            $schedulePassed = false;
            $scheduleMessage = 'Waktu mulai acara harus berada di masa depan.';
        } elseif ($event->end_at->lessThanOrEqualTo($event->start_at)) {
            $schedulePassed = false;
            $scheduleMessage = 'Waktu selesai acara harus setelah waktu mulai.';
        } elseif ($event->start_at->diffInDays($event->end_at) > 14) {
            $schedulePassed = false;
            $scheduleMessage = 'Durasi acara maksimal 14 hari berturut-turut.';
        } elseif ($event->registration_close_at && $event->registration_close_at->greaterThan($event->end_at)) {
            $schedulePassed = false;
            $scheduleMessage = 'Batas akhir pendaftaran tidak boleh melebihi waktu selesai acara.';
        } elseif ($event->registration_open_at && $event->registration_close_at && $event->registration_open_at->greaterThan($event->registration_close_at)) {
            $schedulePassed = false;
            $scheduleMessage = 'Batas akhir pendaftaran harus setelah waktu pembukaan pendaftaran.';
        }
        $items['schedule'] = [
            'key' => 'schedule',
            'label' => 'Jadwal valid dan di masa depan (maksimal 14 hari)',
            'step' => 2,
            'step_name' => 'Waktu & Tempat',
            'passed' => $schedulePassed,
            'message' => $scheduleMessage,
        ];

        // 7. Kuota (Langkah 3, BR-21: jika diisi >= 1)
        $quotaPassed = true;
        $quotaMessage = null;
        if ($event->quota !== null && $event->quota < 1) {
            $quotaPassed = false;
            $quotaMessage = 'Kuota peserta bila diisi minimal 1.';
        }
        $items['quota'] = [
            'key' => 'quota',
            'label' => 'Kuota peserta valid',
            'step' => 3,
            'step_name' => 'Peserta & Tiket',
            'passed' => $quotaPassed,
            'message' => $quotaMessage,
        ];

        // 8. Kriteria Peserta / Eligibility (Langkah 3, BR-04)
        $eligibilityPassed = true;
        $eligibilityMessage = null;
        if ($event->cohort_min !== null && $event->cohort_max !== null && $event->cohort_min > $event->cohort_max) {
            $eligibilityPassed = false;
            $eligibilityMessage = 'Angkatan awal tidak boleh lebih besar dari angkatan akhir.';
        } elseif ($event->audience === Audience::Restricted) {
            $hasFaculties = $event->faculties()->exists();
            $hasPrograms = $event->studyPrograms()->exists();
            $hasCohort = $event->cohort_min !== null || $event->cohort_max !== null;

            if (! $hasFaculties && ! $hasPrograms && ! $hasCohort) {
                $eligibilityPassed = false;
                $eligibilityMessage = 'Untuk sasaran terbatas, tentukan minimal salah satu kriteria (fakultas, program studi, atau rentang angkatan).';
            }
        }
        $items['eligibility'] = [
            'key' => 'eligibility',
            'label' => 'Kriteria sasaran peserta lengkap',
            'step' => 3,
            'step_name' => 'Peserta & Tiket',
            'passed' => $eligibilityPassed,
            'message' => $eligibilityMessage,
        ];

        // 9. Pengaturan Pembayaran (Langkah 4, BR-19, I5)
        $paymentPassed = true;
        $paymentMessage = null;
        if ($event->is_paid) {
            if ($event->price < 1000) {
                $paymentPassed = false;
                $paymentMessage = 'Harga tiket untuk acara berbayar minimal Rp 1.000.';
            } else {
                $hasBank = ! empty($event->payment_bank_name)
                    && ! empty($event->payment_account_number)
                    && ! empty($event->payment_account_name);
                $hasQris = ! empty($event->payment_qris_path);

                if (! $hasBank && ! $hasQris) {
                    $paymentPassed = false;
                    $paymentMessage = 'Acara berbayar wajib memiliki rekening transfer lengkap atau QRIS (BR-19).';
                }
            }
        }
        $items['payment'] = [
            'key' => 'payment',
            'label' => 'Pengaturan pembayaran lengkap (rekening atau QRIS)',
            'step' => 4,
            'step_name' => 'Pembayaran',
            'passed' => $paymentPassed,
            'message' => $paymentMessage,
        ];

        return $items;
    }

    /**
     * Tentukan apakah semua syarat publikasi terpenuhi.
     */
    public function passes(Event $event): bool
    {
        foreach ($this->checklist($event) as $item) {
            if (! $item['passed']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kumpulkan pesan galat untuk item yang belum terpenuhi.
     *
     * @return array<string, string>
     */
    public function errors(Event $event): array
    {
        $errors = [];

        foreach ($this->checklist($event) as $key => $item) {
            if (! $item['passed'] && $item['message'] !== null) {
                $errors[$key] = $item['message'];
            }
        }

        return $errors;
    }
}
