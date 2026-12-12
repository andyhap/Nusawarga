<?php

namespace App\Domain\Inventaris\Models;

use App\Domain\Inventaris\Enums\InventoryCondition;
use App\Domain\Inventaris\Enums\InventoryLoanStatus;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $item_id
 * @property int $household_id
 * @property int $requested_by
 * @property int $quantity
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property string $purpose
 * @property InventoryLoanStatus $status
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property string|null $decision_note
 * @property CarbonImmutable|null $borrowed_at
 * @property CarbonImmutable|null $returned_at
 * @property InventoryCondition|null $return_condition
 * @property string|null $return_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read InventoryItem $item
 * @property-read Household $household
 * @property-read User $requester
 * @property-read User|null $decider
 */
class InventoryLoan extends Model implements HouseholdOwned
{
    protected $table = 'inventory_loans';

    protected $fillable = [
        'public_id',
        'item_id',
        'household_id',
        'requested_by',
        'quantity',
        'start_date',
        'end_date',
        'purpose',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
        'borrowed_at',
        'returned_at',
        'return_condition',
        'return_note',
    ];

    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'household_id' => 'integer',
            'requested_by' => 'integer',
            'quantity' => 'integer',
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => InventoryLoanStatus::class,
            'decided_by' => 'integer',
            'decided_at' => 'immutable_datetime',
            'borrowed_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
            'return_condition' => InventoryCondition::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $loan): void {
            if (blank($loan->getAttribute('public_id'))) {
                $loan->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function ownerHouseholdId(): int
    {
        return (int) $this->household_id;
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'item_id' => $this->item_id,
            'household_id' => $this->household_id,
            'quantity' => $this->quantity,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'purpose' => $this->purpose,
            'status' => $this->status->value,
            'decided_by' => $this->decided_by,
            'decision_note' => $this->decision_note,
            'borrowed_at' => $this->borrowed_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'return_condition' => $this->return_condition?->value,
            'return_note' => $this->return_note,
        ];
    }
}
