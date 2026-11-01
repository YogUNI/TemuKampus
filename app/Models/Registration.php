<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Carbon\CarbonInterface;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property RegistrationStatus $status
 * @property string $ticket_code
 * @property int $amount_due
 * @property int|null $unique_code
 * @property string|null $payment_proof_path
 * @property string|null $payment_proof_hash
 * @property CarbonInterface|null $proof_uploaded_at
 * @property CarbonInterface|null $verified_at
 * @property CarbonInterface|null $checked_in_at
 * @property CarbonInterface|null $cancelled_at
 * @property array<string, mixed>|null $answers
 * @property CarbonInterface|null $consent_at
 */
#[Fillable([
    'event_id',
    'user_id',
    'ticket_code',
    'amount_due',
    'unique_code',
    'payment_proof_path',
    'payment_proof_hash',
    'proof_uploaded_at',
    'answers',
    'consent_at',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    /**
     * Pendaftaran baru selalu dimulai sebagai `pending_verification`
     * (ARCH §6.1); kolom `status` tidak punya default di database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending_verification',
    ];

    /**
     * `status`, `review_note`, `verified_*`, `checked_in_*`, `cancelled_at`
     * tidak fillable: hanya diubah lewat Action dengan transisi yang sah.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'answers' => 'array',
            'consent_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'amount_due' => 'integer',
            'unique_code' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * @return HasMany<RegistrationStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RegistrationStatusLog::class)->orderBy('created_at');
    }

    /**
     * Catat riwayat transisi status pendaftaran (ARCHITECTURE §7.4).
     */
    public function logTransition(
        RegistrationStatus|string|null $from,
        RegistrationStatus|string $to,
        ?User $actor = null,
        ?string $note = null
    ): RegistrationStatusLog {
        $fromValue = $from instanceof RegistrationStatus ? $from->value : $from;
        $toValue = $to instanceof RegistrationStatus ? $to->value : $to;

        return $this->statusLogs()->create([
            'from_status' => $fromValue,
            'to_status' => $toValue,
            'actor_id' => $actor?->id,
            'note' => $note,
        ]);
    }

    /**
     * Status yang dihitung terhadap kuota (ARCH §6.1).
     */
    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', self::activeStatusValues());
    }

    /**
     * @return array<int, string>
     */
    public static function activeStatusValues(): array
    {
        return array_values(array_map(
            fn (RegistrationStatus $status): string => $status->value,
            array_filter(RegistrationStatus::cases(), fn (RegistrationStatus $status): bool => $status->isActive()),
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Tab "Tiket saya" (F-21)
    |--------------------------------------------------------------------------
    */

    /**
     * Pendaftaran terkonfirmasi sah (F-25, F-27).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->where('status', RegistrationStatus::Confirmed);
    }

    /**
     * Terkonfirmasi dan acaranya belum berakhir.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forUpcomingEvents(Builder $query): void
    {
        $query->where('status', RegistrationStatus::Confirmed)
            ->whereHas('event', fn (Builder $event) => $event->where('end_at', '>=', now()));
    }

    /**
     * Menunggu verifikasi panitia, termasuk yang diminta revisi.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingVerification(Builder $query): void
    {
        $query->whereIn('status', [
            RegistrationStatus::PendingVerification->value,
            RegistrationStatus::NeedsRevision->value,
        ]);
    }

    /**
     * Terkonfirmasi dan acaranya sudah berakhir.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forFinishedEvents(Builder $query): void
    {
        $query->where('status', RegistrationStatus::Confirmed)
            ->whereHas('event', fn (Builder $event) => $event->where('end_at', '<', now()));
    }

    /**
     * Dibatalkan peserta atau ditolak panitia.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cancelledOrRejected(Builder $query): void
    {
        $query->whereIn('status', [
            RegistrationStatus::Cancelled->value,
            RegistrationStatus::Rejected->value,
        ]);
    }

    /**
     * Peserta yang sudah check-in kehadiran (F-28).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function checkedIn(Builder $query): void
    {
        $query->whereNotNull('checked_in_at');
    }

    /**
     * Periksa apakah peserta sudah melakukan check-in kehadiran.
     */
    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    /**
     * Tentukan apakah pendaftaran ini dapat dibatalkan oleh peserta (BR-12, F-22).
     *
     * Syarat:
     * 1. Acara belum dimulai (event.start_at > now).
     * 2. Status pendaftaran adalah pending_verification, needs_revision, atau confirmed.
     */
    public function canBeCancelled(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if ($this->event === null || $this->event->start_at === null) {
            return false;
        }

        return $this->event->start_at->isAfter($now)
            && in_array($this->status, [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
                RegistrationStatus::Confirmed,
            ], true);
    }

    /**
     * Hitung berapa kali peserta telah melakukan pengiriman ulang bukti bayar (F-23).
     * Dihitung dari riwayat transisi `needs_revision` -> `pending_verification` di log.
     */
    public function resubmitCount(): int
    {
        return $this->statusLogs()
            ->where('from_status', RegistrationStatus::NeedsRevision->value)
            ->where('to_status', RegistrationStatus::PendingVerification->value)
            ->count();
    }

    /**
     * Tentukan apakah peserta masih dapat mengirim ulang bukti pembayaran (F-23).
     *
     * Syarat:
     * 1. Status pendaftaran adalah needs_revision.
     * 2. Belum mencapai batas maksimal 5 kali pengiriman ulang (E-38, F-23).
     */
    public function canResubmitProof(): bool
    {
        return $this->status === RegistrationStatus::NeedsRevision
            && $this->resubmitCount() < 5;
    }
}
