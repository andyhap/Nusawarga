<?php

namespace App\Domain\Informasi\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $title
 * @property string|null $description
 * @property string $location
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 * @property-read Collection<int, EventRsvp> $rsvps
 * @property-read EventDocumentation|null $documentation
 */
#[Fillable([
    'public_id',
    'title',
    'description',
    'location',
    'starts_at',
    'ends_at',
    'created_by',
])]
class Event extends Model
{
    protected $table = 'events';

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $publicId = $event->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $event->public_id = (string) Str::ulid();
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
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<EventRsvp, $this>
     */
    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class, 'event_id');
    }

    /**
     * @return HasOne<EventDocumentation, $this>
     */
    public function documentation(): HasOne
    {
        return $this->hasOne(EventDocumentation::class, 'event_id');
    }

    public function hasStarted(?CarbonImmutable $now = null): bool
    {
        $moment = $now ?? Date::now();

        return $moment->greaterThanOrEqualTo($this->starts_at);
    }

    public function hasEnded(?CarbonImmutable $now = null): bool
    {
        $moment = $now ?? Date::now();

        return $moment->greaterThanOrEqualTo($this->ends_at);
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'title' => $this->title,
            'location' => $this->location,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
        ];
    }
}
