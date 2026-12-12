<?php

namespace App\Domain\Informasi\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $event_id
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event $event
 * @property-read User|null $creator
 * @property-read User|null $updater
 * @property-read Collection<int, EventDocumentationPhoto> $photos
 */
#[Fillable([
    'public_id',
    'event_id',
    'notes',
    'created_by',
    'updated_by',
])]
class EventDocumentation extends Model
{
    protected $table = 'event_documentations';

    protected static function booted(): void
    {
        static::creating(function (self $documentation): void {
            $publicId = $documentation->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $documentation->public_id = (string) Str::ulid();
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
            'event_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<EventDocumentationPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(EventDocumentationPhoto::class, 'documentation_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        $photosCount = $this->relationLoaded('photos')
            ? $this->photos->count()
            : $this->photos()->count();

        return [
            'public_id' => $this->public_id,
            'event_id' => $this->event_id,
            'notes' => $this->notes,
            'photos_count' => $photosCount,
        ];
    }
}
