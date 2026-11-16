<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Penyelenggara acara (dipakai di kartu katalog & detail).
 *
 * @mixin \App\Models\Organization
 */
class OrganizationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_url' => $this->logo_path
                ? Storage::disk('public')->url($this->logo_path)
                : null,
            // Field tambahan untuk direktori organisasi. Null pada payload kartu
            // acara (relasi tidak dimuat), terisi di endpoint /organizations.
            'type' => $this->type?->value ?? $this->type,
            'type_label' => $this->type?->label(),
            'description' => $this->description,
            'instagram' => $this->instagram,
            'contact_email' => $this->contact_email,
            'faculty' => $this->whenLoaded('faculty', fn () => $this->faculty ? [
                'id' => $this->faculty->id,
                'name' => $this->faculty->name,
            ] : null),
            'study_program' => $this->whenLoaded('studyProgram', fn () => $this->studyProgram ? [
                'id' => $this->studyProgram->id,
                'code' => $this->studyProgram->code,
                'name' => $this->studyProgram->name,
            ] : null),
            'upcoming_events_count' => $this->whenCounted('upcoming_events_count'),
        ];
    }
}
