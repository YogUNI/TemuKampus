<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Satu baris peserta untuk panel panitia di aplikasi.
 *
 * Memuat identitas peserta, status pendaftaran, bukti transfer, dan status
 * kehadiran — informasi yang sama dengan tabel peserta di web.
 *
 * @mixin \App\Models\Registration
 */
class RegistrantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource->relationLoaded('user') ? $this->user : null;

        return [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->status?->label(),
            'amount_due' => (int) $this->amount_due,
            'unique_code' => (int) ($this->unique_code ?? 0),
            'total_transfer' => (int) $this->amount_due + (int) ($this->unique_code ?? 0),
            'registered_at' => $this->created_at?->toIso8601String(),
            'review_note' => $this->review_note,
            'has_proof' => filled($this->payment_proof_path),
            'proof_url' => filled($this->payment_proof_path)
                ? Storage::disk('public')->url($this->payment_proof_path)
                : null,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'is_checked_in' => filled($this->checked_in_at),
            'participant' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'nim' => $user->nim,
                'email' => $user->email,
                'phone' => $user->phone,
                'study_program' => $user->relationLoaded('studyProgram')
                    ? $user->studyProgram?->name
                    : null,
            ] : null,
        ];
    }
}
