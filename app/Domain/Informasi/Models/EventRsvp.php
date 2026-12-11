<?php

namespace App\Domain\Informasi\Models;

use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $event_id
 * @property int $household_id
 * @property bool $attending
 * @property int $headcount
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event $event
 * @property-read Household $household
 * @property-read User|null $updater
 */
#[Fillable([
    'event_id',
    'household_id',
    'attending',
    'headcount',
    'updated_by',
])]
class EventRsvp extends Model implements HouseholdOwned
{
    protected $table = 'event_rsvps';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'household_id' => 'integer',
            'attending' => 'boolean',
            'headcount' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function ownerHouseholdId(): ?int
    {
        return $this->household_id;
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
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
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'event_id' => $this->event_id,
            'household_id' => $this->household_id,
            'attending' => $this->attending,
            'headcount' => $this->headcount,
        ];
    }
}
