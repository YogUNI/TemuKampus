<?php

namespace App\Actions\Events;

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use App\Services\PosterProcessor;
use App\Services\QrisProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateEvent
{
    public function __construct(
        protected PosterProcessor $posterProcessor,
        protected QrisProcessor $qrisProcessor
    ) {}

    /**
     * Buat draf event baru (F-10, F-11, BR-14, BR-19..21, BR-25, BR-26).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, Organization $organization, array $data): Event
    {
        return DB::transaction(function () use ($user, $organization, $data): Event {
            $slug = $this->resolveSlug($data['slug'] ?? null, (string) $data['title']);

            // F-11: Proses unggahan poster jika ada
            $posterPath = null;
            if (isset($data['poster']) && $data['poster'] instanceof UploadedFile) {
                $posterPath = $this->posterProcessor->process($data['poster']);
            }

            // BR-26: Sanitasi Markdown: buang tag script beserta isinya dan tag HTML mentah
            $cleanDescription = isset($data['description']) && $data['description'] !== ''
                ? strip_tags((string) preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', (string) $data['description']))
                : null;

            // F-10: Jika ringkasan kosong, isi dari 160 karakter pertama deskripsi
            $summary = isset($data['summary']) && trim((string) $data['summary']) !== ''
                ? trim((string) $data['summary'])
                : ($cleanDescription !== null ? Str::limit(trim((string) preg_replace('/\s+/', ' ', $cleanDescription)), 160, '') : null);

            $isPaid = (bool) ($data['is_paid'] ?? false);
            $format = $data['format'] instanceof EventFormat ? $data['format'] : EventFormat::from((string) $data['format']);
            $audience = $data['audience'] instanceof Audience ? $data['audience'] : Audience::from((string) ($data['audience'] ?? Audience::UmbOnly->value));

            // BR-20: Event gratis membersihkan seluruh data pembayaran di server
            $price = $isPaid ? (int) ($data['price'] ?? 0) : 0;
            $useUniqueCode = $isPaid && (bool) ($data['use_unique_code'] ?? true);
            $bankName = $isPaid ? ($data['payment_bank_name'] ?? null) : null;
            $accountNumber = $isPaid ? ($data['payment_account_number'] ?? null) : null;
            $accountName = $isPaid ? ($data['payment_account_name'] ?? null) : null;
            $instructions = $isPaid ? ($data['payment_instructions'] ?? null) : null;

            // F-13: Unggah QRIS jika berbayar
            $qrisPath = null;
            if ($isPaid && isset($data['payment_qris']) && $data['payment_qris'] instanceof UploadedFile) {
                $qrisPath = $this->qrisProcessor->process($data['payment_qris']);
            }

            // Format lokasi / online
            $locationName = $format !== EventFormat::Online ? ($data['location_name'] ?? null) : null;
            $locationAddress = $format !== EventFormat::Online ? ($data['location_address'] ?? null) : null;
            $onlineUrl = $format !== EventFormat::Offline ? ($data['online_url'] ?? null) : null;

            // Audience & Batasan
            $cohortMin = $audience === Audience::Restricted ? ($data['cohort_min'] ?? null) : null;
            $cohortMax = $audience === Audience::Restricted ? ($data['cohort_max'] ?? null) : null;

            $event = new Event([
                'organization_id' => $organization->id,
                'created_by' => $user->id,
                'category_id' => $data['category_id'] ?? null,
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'poster_path' => $posterPath,
                'summary' => $summary,
                'description' => $cleanDescription,
                'format' => $format,
                'location_name' => $locationName,
                'location_address' => $locationAddress,
                'online_url' => $onlineUrl,
                'start_at' => $data['start_at'] ?? null,
                'end_at' => $data['end_at'] ?? null,
                'registration_open_at' => $data['registration_open_at'] ?? null,
                'registration_close_at' => $data['registration_close_at'] ?? null,
                'quota' => ! empty($data['quota']) ? (int) $data['quota'] : null,
                'is_paid' => $isPaid,
                'price' => $price,
                'use_unique_code' => $useUniqueCode,
                'payment_bank_name' => $bankName,
                'payment_account_number' => $accountNumber,
                'payment_account_name' => $accountName,
                'payment_qris_path' => $qrisPath,
                'payment_instructions' => $instructions,
                'skp_points' => ! empty($data['skp_points']) ? (int) $data['skp_points'] : null,
                'certificate_provided' => (bool) ($data['certificate_provided'] ?? false),
                'audience' => $audience,
                'cohort_min' => $cohortMin !== null && $cohortMin !== '' ? (int) $cohortMin : null,
                'cohort_max' => $cohortMax !== null && $cohortMax !== '' ? (int) $cohortMax : null,
                'wa_group_link' => $data['wa_group_link'] ?? null,
            ]);
            $event->status = EventStatus::Draft;
            $event->save();

            // Sinkronisasi pivot fakultas & program studi jika restricted
            if ($audience === Audience::Restricted) {
                if (! empty($data['faculty_ids']) && is_array($data['faculty_ids'])) {
                    $event->faculties()->sync($data['faculty_ids']);
                }
                if (! empty($data['study_program_ids']) && is_array($data['study_program_ids'])) {
                    $event->studyPrograms()->sync($data['study_program_ids']);
                }
            }

            return $event->fresh(['faculties', 'studyPrograms', 'category', 'organization']) ?? $event;
        });
    }

    /**
     * Resolusi slug unik (BR-25).
     */
    protected function resolveSlug(?string $customSlug, string $title): string
    {
        $base = trim((string) ($customSlug ?: $title));
        $slug = Str::slug($base);

        if ($slug === '') {
            $slug = 'event';
        }

        $original = $slug;
        $counter = 1;

        while (Event::query()->where('slug', $slug)->exists()) {
            $counter++;
            $slug = $original.'-'.$counter;
        }

        return $slug;
    }
}
