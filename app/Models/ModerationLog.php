<?php

namespace App\Models;

use App\Support\ModerationAction;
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
 * @property-read User|null $actor
 */
#[WithoutTimestamps]
#[Fillable(['actor_id', 'action', 'target_type', 'target_id', 'reason', 'meta', 'created_at'])]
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

    /**
     * Label bahasa Indonesia untuk aksi moderasi.
     */
    public function actionLabel(): string
    {
        return ModerationAction::label($this->action);
    }

    /**
     * Tone warna badge untuk aksi moderasi.
     */
    public function actionTone(): string
    {
        return ModerationAction::tone($this->action);
    }

    /**
     * Label jenis target dalam bahasa Indonesia.
     */
    public function targetTypeLabel(): string
    {
        return ModerationAction::targetTypeLabel($this->target_type);
    }

    /**
     * Judul atau nama deskriptif objek target dari meta atau fallback ID.
     */
    public function targetTitle(): string
    {
        $meta = $this->meta ?? [];

        return match ($this->target_type) {
            'event' => (string) ($meta['event_title'] ?? "Acara #{$this->target_id}"),
            'user' => isset($meta['user_name']) ? (string) ($meta['user_name'].(isset($meta['nim']) ? " ({$meta['nim']})" : '')) : "Pengguna #{$this->target_id}",
            'organization' => (string) ($meta['organization_name'] ?? "Organisasi #{$this->target_id}"),
            'organizer_application' => isset($meta['organization_name']) ? "Pengajuan: {$meta['organization_name']}" : "Pengajuan #{$this->target_id}",
            'faculty' => isset($meta['faculty_name']) ? (string) ($meta['faculty_name'].(isset($meta['faculty_code']) ? " ({$meta['faculty_code']})" : '')) : "Fakultas #{$this->target_id}",
            'study_program' => isset($meta['name']) ? (string) ($meta['name'].(isset($meta['code']) ? " ({$meta['code']})" : '')) : "Prodi #{$this->target_id}",
            'category' => isset($meta['name']) ? "Kategori: {$meta['name']}" : "Kategori #{$this->target_id}",
            default => ucfirst(str_replace('_', ' ', $this->target_type))." #{$this->target_id}",
        };
    }

    /**
     * Tautan URL menuju detail atau daftar target jika tersedia.
     */
    public function targetUrl(): ?string
    {
        $meta = $this->meta ?? [];

        return match ($this->target_type) {
            'event' => isset($meta['event_title']) ? url('/admin/acara?q='.urlencode((string) $meta['event_title'])) : url('/admin/acara'),
            'user' => isset($meta['user_email']) ? url('/admin/pengguna?q='.urlencode((string) $meta['user_email'])) : (isset($meta['user_name']) ? url('/admin/pengguna?q='.urlencode((string) $meta['user_name'])) : url('/admin/pengguna')),
            'organization' => isset($meta['organization_slug']) ? url('/o/'.$meta['organization_slug']) : (isset($meta['organization_name']) ? url('/admin/organisasi?q='.urlencode((string) $meta['organization_name'])) : url('/admin/organisasi')),
            'organizer_application' => url('/admin/pengajuan/'.$this->target_id),
            'faculty' => url('/admin/master/fakultas'.(isset($meta['faculty_code']) ? '?q='.urlencode((string) $meta['faculty_code']) : '')),
            'study_program' => url('/admin/master/prodi'.(isset($meta['code']) ? '?q='.urlencode((string) $meta['code']) : '')),
            'category' => url('/admin/master/kategori'.(isset($meta['name']) ? '?q='.urlencode((string) $meta['name']) : '')),
            default => null,
        };
    }
}
