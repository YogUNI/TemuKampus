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
     * Baca atribut tanpa meledak bila relasi dimuat dengan kolom terbatas.
     *
     * EventResource memuat `organization` memakai `with('organization:id,...,')`
     * pada sebagian query; mengakses kolom yang tidak ikut terambil akan
     * melempar MissingAttributeException dan membuat endpoint 500.
     */
    private function attr(string $key): mixed
    {
        return array_key_exists($key, $this->resource->getAttributes())
            ? $this->resource->getAttribute($key)
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->attr('type');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_url' => $this->attr('logo_path')
                ? Storage::disk('public')->url($this->attr('logo_path'))
                : null,
            // Field tambahan untuk direktori organisasi. Bernilai null pada
            // payload kartu acara yang hanya mengambil kolom ringkas.
            'type' => $type instanceof \BackedEnum ? $type->value : $type,
            'type_label' => $type instanceof \App\Enums\OrganizationType ? $type->label() : null,
            'description' => $this->attr('description'),
            'instagram' => $this->attr('instagram'),
            'contact_email' => $this->attr('contact_email'),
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
