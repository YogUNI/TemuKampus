<?php

namespace App\Actions\Organization;

use App\Models\Organization;
use App\Services\LogoProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UpdateOrganizationProfile
{
    public function __construct(
        protected LogoProcessor $logoProcessor
    ) {}

    /**
     * Perbarui profil organisasi oleh owner (F-09).
     *
     * Catatan: `slug`, `type`, `faculty_id`, dan `study_program_id` tidak dapat diubah
     * oleh owner demi integritas tautan publik dan struktur organisasi.
     *
     * @param  array{
     *     name: string,
     *     description?: string|null,
     *     instagram?: string|null,
     *     contact_email?: string|null,
     * }  $data
     */
    public function handle(Organization $organization, array $data, ?UploadedFile $logo = null): Organization
    {
        return DB::transaction(function () use ($organization, $data, $logo): Organization {
            $updateData = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'instagram' => isset($data['instagram']) && $data['instagram'] !== ''
                    ? ltrim(trim($data['instagram']), '@')
                    : null,
                'contact_email' => $data['contact_email'] ?? null,
            ];

            if ($logo instanceof UploadedFile) {
                $oldLogo = $organization->logo_path;
                $updateData['logo_path'] = $this->logoProcessor->process($logo, $oldLogo);
            }

            $organization->update($updateData);

            return $organization->fresh() ?? $organization;
        });
    }
}
