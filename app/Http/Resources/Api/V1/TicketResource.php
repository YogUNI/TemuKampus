<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\RegistrationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tiket peserta untuk aplikasi mobile.
 *
 * Kuncinya adalah kontrak dengan `TicketModel.fromJson()` di `temukampus_mobile`.
 * Link grup WhatsApp & tautan rapat hanya dikirim bila status **confirmed**
 * (BR-13) — sama seperti halaman web.
 *
 * @mixin \App\Models\Registration
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status?->value ?? $this->status;
        $isConfirmed = $this->status === RegistrationStatus::Confirmed;

        $event = $this->relationLoaded('event') ? $this->event : null;
        $user = $this->relationLoaded('user') ? $this->user : null;

        return [
            'ticket_code' => $this->ticket_code,
            'status' => $status,
            'status_label' => $this->status?->label(),

            'participant' => [
                'name' => $user?->name ?? 'Peserta',
                'nim' => $user?->nim,
                'study_program' => $user?->studyProgram?->name,
                'cohort_year' => $user?->cohort_year,
            ],

            'event' => $event === null ? null : [
                'title' => $event->title,
                'slug' => $event->slug,
                'poster_url' => $event->posterUrl(),
                'start_at' => $event->start_at?->toIso8601String(),
                'end_at' => $event->end_at?->toIso8601String(),
                'location' => $event->location_name,
                'format' => $event->format?->value ?? $event->format,
                'wa_group_url' => $isConfirmed ? $event->wa_group_link : null,
                'meeting_url' => $isConfirmed ? $event->online_url : null,
                'can_access_links' => $isConfirmed,
            ],

            // Struktur terpisah agar aplikasi bisa membaca akses tanpa event penuh.
            'unlocked_access' => [
                'can_access_links' => $isConfirmed,
                'wa_group_url' => $isConfirmed ? $event?->wa_group_link : null,
                'meeting_url' => $isConfirmed ? $event?->online_url : null,
            ],

            'amount_paid' => (int) $this->amount_due,
            'amount_due' => (int) $this->amount_due,
            'unique_code' => (int) ($this->unique_code ?? 0),
            'revision_notes' => $this->review_note,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'registered_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
