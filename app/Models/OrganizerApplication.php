<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationType;
use Database\Factories\OrganizerApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $organization_id
 * @property string|null $proposed_org_name
 * @property OrganizationType|null $proposed_org_type
 * @property string $reason
 * @property ApplicationStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Organization|null $organization
 * @property-read User|null $reviewer
 */
#[Fillable([
    'user_id',
    'organization_id',
    'proposed_org_name',
    'proposed_org_type',
    'reason',
])]
class OrganizerApplication extends Model
{
    /** @use HasFactory<OrganizerApplicationFactory> */
    use HasFactory;

    /**
     * `status` dan `reviewed_*` tidak fillable: hanya diubah aksi Superadmin.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'proposed_org_type' => OrganizationType::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', ApplicationStatus::Pending);
    }
}
