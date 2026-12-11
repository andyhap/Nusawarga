<?php

namespace App\Domain\Warga\Models;

use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $resident_id
 * @property int $household_id
 * @property PopulationEventType $type
 * @property CarbonImmutable $occurred_on
 * @property int|null $from_household_id
 * @property int|null $to_household_id
 * @property string|null $note
 * @property int $recorded_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Resident $resident
 * @property-read Household $household
 * @property-read Household|null $fromHousehold
 * @property-read Household|null $toHousehold
 * @property-read User $recordedBy
 */
#[Fillable([
    'resident_id',
    'household_id',
    'type',
    'occurred_on',
    'from_household_id',
    'to_household_id',
    'note',
    'recorded_by',
])]
class PopulationEvent extends Model implements HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    protected $table = 'population_events';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resident_id' => 'integer',
            'household_id' => 'integer',
            'type' => PopulationEventType::class,
            'occurred_on' => 'immutable_date',
            'from_household_id' => 'integer',
            'to_household_id' => 'integer',
            'recorded_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'resident_id');
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function fromHousehold(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'from_household_id');
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function toHousehold(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'to_household_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
