<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $dues_type_id
 * @property int $amount
 * @property CarbonImmutable $effective_from
 * @property DuesRateStatus $status
 * @property int $proposed_by
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property string|null $decision_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DuesType $duesType
 * @property-read User $proposer
 * @property-read User|null $approver
 */
#[Fillable([
    'public_id',
    'dues_type_id',
    'amount',
    'effective_from',
    'status',
    'proposed_by',
    'approved_by',
    'approved_at',
    'decision_note',
])]
class DuesRate extends Model
{
    protected $table = 'dues_rates';

    protected static function booted(): void
    {
        static::creating(function (self $rate): void {
            $publicId = $rate->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $rate->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'effective_from' => 'immutable_date',
            'status' => DuesRateStatus::class,
            'approved_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DuesType, $this>
     */
    public function duesType(): BelongsTo
    {
        return $this->belongsTo(DuesType::class, 'dues_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === DuesRateStatus::Draf;
    }

    public function isApproved(): bool
    {
        return $this->status === DuesRateStatus::Disetujui;
    }

    public function isRejected(): bool
    {
        return $this->status === DuesRateStatus::Ditolak;
    }

    public function effectiveMonth(): string
    {
        return $this->effective_from->format('Y-m');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'dues_type_id' => $this->dues_type_id,
            'amount' => $this->amount,
            'effective_from' => $this->effective_from->toDateString(),
            'status' => $this->status->value,
            'proposed_by' => $this->proposed_by,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
        ];
    }
}
