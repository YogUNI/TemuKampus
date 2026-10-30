<?php

namespace App\Actions\Events;

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Models\Event;
use App\Models\User;
use App\Services\PosterProcessor;
use App\Services\QrisProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateEvent
{
    public function __construct(
        protected PosterProcessor $posterProcessor,
        protected QrisProcessor $qrisProcessor
    ) {}

    /**
     * Perbarui data event (F-10, BR-14, BR-19..21, BR-25, BR-26).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(User $user, Event $event, array $data): Event
    {
        return DB::transaction(function () use ($event, $data): Event {
            // BR-14: Batasan edit event setelah ada pendaftaran aktif
            $activeRegistrationsCount = $event->registrations()->active()->count();

            if ($activeRegistrationsCount > 0) {
                if (isset($data['is_paid']) && (bool) $data['is_paid'] !== (bool) $event->is_paid) {
                    throw ValidationException::withMessages([
                        'is_paid' => 'Jenis acara tidak dapat diubah setelah ada pendaftaran aktif.',
                    ]);
                }

                if (isset($data['price']) && (int) $data['price'] !== (int) $event->price) {
                    throw ValidationException::withMessages([
                        'price' => 'Harga tiket tidak dapat diubah setelah ada pendaftaran aktif.',
                    ]);
                }

                if (! empty($data['quota']) && (int) $data['quota'] < $activeRegistrationsCount) {
                    throw ValidationException::withMessages([
                        'quota' => "Kuota tidak boleh kurang dari jumlah pendaftaran aktif ({$activeRegistrationsCount}).",
                    ]);
                }
            }

            // Errata #6 & BR-25: Slug tidak boleh diubah jika acara sudah pernah dipublikasikan
            if ($event->wasEverPublished()) {
                $slug = $event->slug;
            } else {
                $slug = $this->resolveSlug($data['slug'] ?? null, (string) ($data['title'] ?? $event->title), $event->id);
            }

            // F-11: Penanganan unggahan poster baru atau penghapusan poster lama
            $oldPosterPath = $event->poster_path;
            $posterPathUpdated = false;
            $newPosterPath = null;

            if (isset($data['poster']) && $data['poster'] instanceof UploadedFile) {
                $newPosterPath = $this->posterProcessor->process($data['poster']);
                $posterPathUpdated = true;
            } elseif (! empty($data['remove_poster'])) {
                $newPosterPath = null;
                $posterPathUpdated = true;
            }

            if ($posterPathUpdated && $oldPosterPath && $oldPosterPath !== $newPosterPath) {
                DB::afterCommit(function () use ($oldPosterPath) {
                    $this->posterProcessor->deleteVariants($oldPosterPath);
                });
            }

            // BR-26: Sanitasi Markdown: buang tag script beserta isinya dan tag HTML mentah
            $cleanDescription = array_key_exists('description', $data)
                ? (isset($data['description']) && $data['description'] !== ''
                    ? strip_tags((string) preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', (string) $data['description']))
                    : null)
                : $event->description;

            $summary = array_key_exists('summary', $data)
                ? (isset($data['summary']) && trim((string) $data['summary']) !== ''
                    ? trim((string) $data['summary'])
                    : ($cleanDescription !== null ? Str::limit(trim((string) preg_replace('/\s+/', ' ', $cleanDescription)), 160, '') : null))
                : $event->summary;

            $isPaid = (bool) ($data['is_paid'] ?? $event->is_paid);
            $format = isset($data['format'])
                ? ($data['format'] instanceof EventFormat ? $data['format'] : EventFormat::from((string) $data['format']))
                : $event->format;

            $audience = isset($data['audience'])
                ? ($data['audience'] instanceof Audience ? $data['audience'] : Audience::from((string) $data['audience']))
                : $event->audience;

            // BR-20: Event gratis membersihkan data pembayaran di server
            $price = $isPaid ? (int) ($data['price'] ?? $event->price) : 0;
            $useUniqueCode = $isPaid && (bool) ($data['use_unique_code'] ?? $event->use_unique_code);
            $bankName = $isPaid ? ($data['payment_bank_name'] ?? $event->payment_bank_name) : null;
            $accountNumber = $isPaid ? ($data['payment_account_number'] ?? $event->payment_account_number) : null;
            $accountName = $isPaid ? ($data['payment_account_name'] ?? $event->payment_account_name) : null;
            $instructions = $isPaid ? ($data['payment_instructions'] ?? $event->payment_instructions) : null;

            // F-13: Penanganan unggahan QRIS baru atau penghapusan QRIS lama
            $oldQrisPath = $event->payment_qris_path;
            $qrisPathUpdated = false;
            $newQrisPath = null;

            if (! $isPaid) {
                // BR-20: Event gratis membersihkan seluruh data pembayaran termasuk QRIS
                $newQrisPath = null;
                $qrisPathUpdated = true;
            } elseif (isset($data['payment_qris']) && $data['payment_qris'] instanceof UploadedFile) {
                $newQrisPath = $this->qrisProcessor->process($data['payment_qris']);
                $qrisPathUpdated = true;
            } elseif (! empty($data['remove_qris'])) {
                $newQrisPath = null;
                $qrisPathUpdated = true;
            }

            if ($qrisPathUpdated && $oldQrisPath && $oldQrisPath !== $newQrisPath) {
                DB::afterCommit(function () use ($oldQrisPath) {
                    $this->qrisProcessor->delete($oldQrisPath);
                });
            }

            // Format lokasi / online
            $locationName = $format !== EventFormat::Online ? ($data['location_name'] ?? $event->location_name) : null;
            $locationAddress = $format !== EventFormat::Online ? ($data['location_address'] ?? $event->location_address) : null;
            $onlineUrl = $format !== EventFormat::Offline ? ($data['online_url'] ?? $event->online_url) : null;

            // Audience & Batasan
            if ($audience === Audience::Restricted) {
                $cohortMin = array_key_exists('cohort_min', $data)
                    ? ($data['cohort_min'] !== null && $data['cohort_min'] !== '' ? (int) $data['cohort_min'] : null)
                    : $event->cohort_min;
                $cohortMax = array_key_exists('cohort_max', $data)
                    ? ($data['cohort_max'] !== null && $data['cohort_max'] !== '' ? (int) $data['cohort_max'] : null)
                    : $event->cohort_max;
            } else {
                $cohortMin = null;
                $cohortMax = null;
            }

            $updatePayload = [
                'title' => trim((string) ($data['title'] ?? $event->title)),
                'slug' => $slug,
                'category_id' => $data['category_id'] ?? $event->category_id,
                'summary' => $summary,
                'description' => $cleanDescription,
                'format' => $format,
                'location_name' => $locationName,
                'location_address' => $locationAddress,
                'online_url' => $onlineUrl,
                'start_at' => $data['start_at'] ?? $event->start_at,
                'end_at' => $data['end_at'] ?? $event->end_at,
                'registration_open_at' => array_key_exists('registration_open_at', $data) ? $data['registration_open_at'] : $event->registration_open_at,
                'registration_close_at' => array_key_exists('registration_close_at', $data) ? $data['registration_close_at'] : $event->registration_close_at,
                'quota' => array_key_exists('quota', $data) ? (! empty($data['quota']) ? (int) $data['quota'] : null) : $event->quota,
                'is_paid' => $isPaid,
                'price' => $price,
                'use_unique_code' => $useUniqueCode,
                'payment_bank_name' => $bankName,
                'payment_account_number' => $accountNumber,
                'payment_account_name' => $accountName,
                'payment_instructions' => $instructions,
                'skp_points' => array_key_exists('skp_points', $data) ? (! empty($data['skp_points']) ? (int) $data['skp_points'] : null) : $event->skp_points,
                'certificate_provided' => array_key_exists('certificate_provided', $data) ? (bool) $data['certificate_provided'] : (bool) $event->certificate_provided,
                'audience' => $audience,
                'cohort_min' => $cohortMin,
                'cohort_max' => $cohortMax,
                'wa_group_link' => $data['wa_group_link'] ?? $event->wa_group_link,
            ];

            if ($posterPathUpdated) {
                $updatePayload['poster_path'] = $newPosterPath;
            }

            if ($qrisPathUpdated) {
                $updatePayload['payment_qris_path'] = $newQrisPath;
            }

            $event->update($updatePayload);

            // Sinkronisasi pivot fakultas & prodi
            if ($audience === Audience::Restricted) {
                $event->faculties()->sync($data['faculty_ids'] ?? []);
                $event->studyPrograms()->sync($data['study_program_ids'] ?? []);
            } else {
                $event->faculties()->detach();
                $event->studyPrograms()->detach();
            }

            return $event->fresh(['faculties', 'studyPrograms', 'category', 'organization']) ?? $event;
        });
    }

    /**
     * Resolusi slug unik (BR-25) dengan mengabaikan ID event saat ini.
     */
    protected function resolveSlug(?string $customSlug, string $title, int $ignoreId): string
    {
        $base = trim((string) ($customSlug ?: $title));
        $slug = Str::slug($base);

        if ($slug === '') {
            $slug = 'event';
        }

        $original = $slug;
        $counter = 1;

        while (Event::query()->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $counter++;
            $slug = $original.'-'.$counter;
        }

        return $slug;
    }
}
