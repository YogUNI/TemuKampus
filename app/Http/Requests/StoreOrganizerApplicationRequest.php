<?php

namespace App\Http\Requests;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrganizerApplicationRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan berdasarkan OrganizerApplicationPolicy.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $user->can('create', OrganizerApplication::class);
    }

    /**
     * Sanitasi input sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('proposed_org_name') && is_string($this->proposed_org_name)) {
            $this->merge(['proposed_org_name' => trim($this->proposed_org_name)]);
        }

        if ($this->has('reason') && is_string($this->reason)) {
            $this->merge(['reason' => trim($this->reason)]);
        }
    }

    /**
     * Aturan validasi pengajuan penyelenggara (docs/05-FEATURE-SPECS-A.md §F-07).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $mode = (string) $this->input('mode');
        $proposedType = (string) $this->input('proposed_org_type');

        return [
            'mode' => ['required', 'string', 'in:existing,new'],
            'organization_id' => [
                Rule::requiredIf($mode === 'existing'),
                'nullable',
                'integer',
                Rule::exists('organizations', 'id')->where('status', OrganizationStatus::Active->value),
            ],
            'proposed_org_name' => [
                Rule::requiredIf($mode === 'new'),
                'nullable',
                'string',
                'min:3',
                'max:150',
            ],
            'proposed_org_type' => [
                Rule::requiredIf($mode === 'new'),
                'nullable',
                'string',
                Rule::enum(OrganizationType::class),
            ],
            'faculty_id' => [
                Rule::requiredIf($mode === 'new' && $proposedType === OrganizationType::BemFakultas->value),
                'nullable',
                'integer',
                Rule::exists('faculties', 'id'),
            ],
            'study_program_id' => [
                Rule::requiredIf($mode === 'new' && $proposedType === OrganizationType::Hima->value),
                'nullable',
                'integer',
                Rule::exists('study_programs', 'id'),
            ],
            'reason' => [
                'required',
                'string',
                'min:20',
                'max:1000',
            ],
        ];
    }

    /**
     * Hook validasi tambahan untuk aturan spesifik domain (F-07).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $mode = (string) $this->input('mode');
            $user = $this->user();

            if ($mode === 'existing' && $this->filled('organization_id') && $user) {
                $orgId = (int) $this->input('organization_id');
                $isAlreadyMember = OrganizationMember::query()
                    ->where('organization_id', $orgId)
                    ->where('user_id', $user->id)
                    ->exists();

                if ($isAlreadyMember) {
                    $v->errors()->add('organization_id', 'Kamu sudah menjadi anggota di organisasi ini.');
                }
            }

            if ($mode === 'new') {
                $proposedType = (string) $this->input('proposed_org_type');

                // Tipe Kampus hanya untuk Superadmin (F-07)
                if ($proposedType === OrganizationType::Kampus->value) {
                    $v->errors()->add('proposed_org_type', 'Tipe organisasi Kampus hanya dapat dibuat oleh Superadmin.');
                }

                // Cek keunikan case-insensitive terhadap nama organisasi terdaftar (F-07)
                if ($this->filled('proposed_org_name')) {
                    $proposedName = mb_strtolower(trim((string) $this->input('proposed_org_name')));
                    $nameExists = Organization::query()
                        ->whereRaw('LOWER(name) = ?', [$proposedName])
                        ->exists();

                    if ($nameExists) {
                        $v->errors()->add('proposed_org_name', 'Organisasi ini sudah terdaftar. Pilih dari daftar.');
                    }
                }
            }
        });
    }

    /**
     * Pesan validasi ramah pengguna dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'Pilih jenis permohonan pengajuan.',
            'mode.in' => 'Jenis permohonan tidak valid.',
            'organization_id.required' => 'Pilih organisasi kampus yang ingin kamu ikuti.',
            'organization_id.exists' => 'Organisasi yang dipilih tidak ditemukan atau sedang tidak aktif.',
            'proposed_org_name.required' => 'Nama organisasi baru wajib diisi.',
            'proposed_org_name.min' => 'Nama organisasi minimal :min karakter.',
            'proposed_org_name.max' => 'Nama organisasi maksimal :max karakter.',
            'proposed_org_type.required' => 'Tipe organisasi wajib dipilih.',
            'proposed_org_type.Illuminate\Validation\Rules\Enum' => 'Tipe organisasi tidak valid.',
            'faculty_id.required' => 'Fakultas naungan wajib dipilih untuk tipe BEM Fakultas.',
            'faculty_id.exists' => 'Fakultas yang dipilih tidak valid.',
            'study_program_id.required' => 'Program studi naungan wajib dipilih untuk tipe Himpunan Mahasiswa.',
            'study_program_id.exists' => 'Program studi yang dipilih tidak valid.',
            'reason.required' => 'Alasan dan perananmu di organisasi wajib diisi.',
            'reason.min' => 'Alasan minimal :min karakter.',
            'reason.max' => 'Alasan maksimal :max karakter.',
        ];
    }
}
