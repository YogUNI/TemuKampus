<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Profil pengguna untuk aplikasi mobile.
 *
 * Kuncinya adalah kontrak dengan `UserModel.fromJson()` di
 * `temukampus_mobile` — jangan diubah tanpa memperbarui aplikasi.
 *
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->role?->value ?? $this->role;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $role,
            'account_type' => $this->account_type?->value ?? $this->account_type,
            'nim' => $this->nim,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_path
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
            'institution_name' => $this->institution_name,

            'study_program' => $this->study_program_id ? [
                'id' => $this->study_program_id,
                'code' => $this->studyProgram?->code,
                'name' => $this->studyProgram?->name,
            ] : null,

            'cohort_year' => $this->cohort_year,
            'email_verified' => $this->email_verified_at !== null,
            'is_organizer' => in_array($role, [Role::Admin->value, Role::Superadmin->value], true),

            'managed_organizations' => $this->whenLoaded(
                'organizations',
                fn () => $this->organizations->map(fn ($organization): array => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => $organization->slug,
                    'logo_url' => $organization->logo_path
                        ? Storage::disk('public')->url($organization->logo_path)
                        : null,
                    'role_in_org' => $organization->pivot?->role?->value ?? $organization->pivot?->role,
                ])->values()->all(),
                [],
            ),

            'status' => $this->status?->value ?? $this->status,
            'suspension_reason' => $this->suspended_reason,
        ];
    }
}
