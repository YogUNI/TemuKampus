<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk JSON acara untuk aplikasi mobile.
 *
 * Kunci-kunci di sini adalah kontrak dengan `EventModel.fromJson()` di
 * `temukampus_mobile` (docs/03-API-CONTRACT.md) — jangan diganti namanya tanpa
 * memperbarui aplikasi.
 *
 * @mixin \App\Models\Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Sama persis dengan perhitungan web (Public\EventController::remainingSeats).
        $registered = (int) $this->registrations_count;
        $remaining = $this->quota === null ? null : max(0, (int) $this->quota - $registered);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'description' => $this->description,

            // Poster: satu master 4:5 + varian ukuran untuk setiap kanvas.
            'poster_url' => $this->posterUrl(),
            'poster' => [
                'original' => $this->posterUrl(),
                'hero' => $this->posterVariantUrl(1200),
                'medium' => $this->posterVariantUrl(800),
                'card' => $this->posterCardUrl(),
                'thumb' => $this->posterThumbUrl(),
            ],

            'format' => $this->format?->value ?? $this->format,
            'start_at' => $this->start_at?->toIso8601String(),
            'end_at' => $this->end_at?->toIso8601String(),
            'registration_open_at' => $this->registrationOpensAt()?->toIso8601String(),
            'registration_close_at' => $this->registrationClosesAt()?->toIso8601String(),

            'location' => $this->location_name,
            'location_address' => $this->location_address,
            'is_online' => $this->format?->value === 'online',

            'is_paid' => (bool) $this->is_paid,
            'price' => (int) $this->price,
            'formatted_price' => $this->is_paid ? \App\Support\Rupiah::format((int) $this->price) : 'Gratis',

            'skp_points' => (int) ($this->skp_points ?? 0),
            'has_certificate' => (bool) $this->certificate_provided,
            'audience' => $this->audience?->value ?? $this->audience,

            'quota' => $this->quota,
            'registered_count' => $registered,
            'remaining_quota' => $remaining,
            'is_full' => $this->quota !== null && $remaining === 0,

            'organization' => new OrganizationResource($this->whenLoaded('organization')),
            'category' => $this->category?->name,
            'category_slug' => $this->category?->slug,

            'bank_name' => $this->is_paid ? $this->payment_bank_name : null,
            'bank_account_number' => $this->is_paid ? $this->payment_account_number : null,
            'bank_account_name' => $this->is_paid ? $this->payment_account_name : null,
            'qris_image_url' => $this->is_paid ? $this->qrisUrl() : null,

            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
