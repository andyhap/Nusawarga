<?php

namespace App\Domain\Warga\Models;

use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Enums\DataChangeRequestStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $household_id
 * @property int|null $resident_id
 * @property int $requested_by
 * @property array<string, string|null> $changes
 * @property string|null $note
 * @property DataChangeRequestStatus $status
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $review_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read Resident|null $resident
 * @property-read User $requestedBy
 * @property-read User|null $reviewedBy
 */
#[Fillable([
    'public_id',
    'household_id',
    'resident_id',
    'requested_by',
    'changes',
    'note',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class DataChangeRequest extends Model implements HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    protected $table = 'data_change_requests';

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            $publicId = $request->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $request->public_id = (string) Str::ulid();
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
            'household_id' => 'integer',
            'resident_id' => 'integer',
            'requested_by' => 'integer',
            'reviewed_by' => 'integer',
            'changes' => 'array',
            'status' => DataChangeRequestStatus::class,
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'resident_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'resident_id' => $this->resident_id,
            'requested_by' => $this->requested_by,
            'changes' => $this->changes,
            'note' => $this->note,
            'status' => $this->status->value,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'review_note' => $this->review_note,
        ];
    }
}
