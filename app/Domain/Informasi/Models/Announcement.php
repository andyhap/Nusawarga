<?php

namespace App\Domain\Informasi\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $title
 * @property string $body_html
 * @property string|null $image_path
 * @property string|null $image_mime
 * @property string|null $image_original_name
 * @property bool $is_pinned
 * @property CarbonImmutable $published_at
 * @property CarbonImmutable|null $expires_at
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable([
    'public_id',
    'title',
    'body_html',
    'image_path',
    'image_mime',
    'image_original_name',
    'is_pinned',
    'published_at',
    'expires_at',
    'created_by',
])]
class Announcement extends Model
{
    protected $table = 'announcements';

    protected static function booted(): void
    {
        static::creating(function (self $announcement): void {
            $publicId = $announcement->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $announcement->public_id = (string) Str::ulid();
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
            'is_pinned' => 'boolean',
            'published_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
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
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query, ?CarbonImmutable $now = null): Builder
    {
        $moment = $now ?? Date::now();

        return $query
            ->where('published_at', '<=', $moment)
            ->where(function (Builder $builder) use ($moment): void {
                $builder->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $moment);
            });
    }

    public function isActive(?CarbonImmutable $now = null): bool
    {
        $moment = $now ?? Date::now();

        if ($this->published_at->greaterThan($moment)) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->greaterThan($moment);
    }

    /**
     * @return 'aktif'|'terjadwal'|'kedaluwarsa'
     */
    public function statusKey(?CarbonImmutable $now = null): string
    {
        $moment = $now ?? Date::now();

        if ($this->published_at->greaterThan($moment)) {
            return 'terjadwal';
        }

        if ($this->expires_at !== null && $this->expires_at->lessThanOrEqualTo($moment)) {
            return 'kedaluwarsa';
        }

        return 'aktif';
    }

    public function imageUrl(): ?string
    {
        if ($this->image_path === null || $this->image_path === '') {
            return null;
        }

        return '/files/pengumuman/'.$this->public_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'title' => $this->title,
            'has_image' => $this->image_path !== null,
            'is_pinned' => $this->is_pinned,
            'published_at' => $this->published_at->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
