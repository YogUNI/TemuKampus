<?php

namespace App\Models;

use Database\Factories\ModerationLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only: hanya `created_at`, tanpa `updated_at`.
 * `target_type`/`target_id` polimorfik tanpa foreign key (keputusan 1.3 #8).
 *
 * @property int $id
 * @property int $actor_id
 * @property string $action
 * @property string $target_type
 * @property int $target_id
 * @property string|null $reason
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 */
#[WithoutTimestamps]
#[Fillable(['actor_id', 'action', 'target_type', 'target_id', 'reason', 'meta'])]
class ModerationLog extends Model
{
    /** @use HasFactory<ModerationLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
            'target_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
