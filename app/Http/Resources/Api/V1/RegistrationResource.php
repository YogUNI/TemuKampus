<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Hasil pendaftaran untuk aplikasi mobile.
 *
 * Kuncinya adalah kontrak dengan `RegistrationResultModel.fromJson()` di
 * `temukampus_mobile` — jangan diubah tanpa memperbarui aplikasi.
 *
 * @mixin \App\Models\Registration
 */
class RegistrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'ticket_code' => $this->ticket_code,
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->status?->label(),
            'amount_due' => (int) $this->amount_due,
            'unique_code' => (int) ($this->unique_code ?? 0),
            'registered_at' => $this->created_at?->toIso8601String(),
            'payment_proof_path' => $this->payment_proof_path,
            'event' => $this->whenLoaded('event', fn () => [
                'id' => $this->event->id,
                'title' => $this->event->title,
                'slug' => $this->event->slug,
                'poster_url' => $this->event->posterUrl(),
                'start_at' => $this->event->start_at?->toIso8601String(),
                'location' => $this->event->location_name,
            ]),
        ];
    }
}
