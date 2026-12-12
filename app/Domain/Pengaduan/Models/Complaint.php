<?php

namespace App\Domain\Pengaduan\Models;

use App\Domain\Pengaduan\Enums\ComplaintCategory;
use App\Domain\Pengaduan\Enums\ComplaintPhotoKind;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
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
 * @property int $household_id
 * @property int $reporter_user_id
 * @property ComplaintCategory $category
 * @property string $title
 * @property string $description
 * @property string $location
 * @property ComplaintStatus $status
 * @property bool $is_public
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read User $reporter
 * @property-read Collection<int, ComplaintPhoto> $photos
 * @property-read Collection<int, ComplaintPhoto> $reportPhotos
 * @property-read Collection<int, ComplaintUpdate> $updates
 */
#[Fillable([
    'public_id',
    'household_id',
    'reporter_user_id',
    'category',
    'title',
    'description',
    'location',
    'status',
    'is_public',
])]
class Complaint extends Model implements HouseholdOwned
{
    protected $table = 'complaints';

    protected static function booted(): void
    {
        static::creating(function (self $complaint): void {
            $publicId = $complaint->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $complaint->public_id = (string) Str::ulid();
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'status' => ComplaintStatus::class,
            'is_public' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    /**
     * @return HasMany<ComplaintPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ComplaintPhoto::class, 'complaint_id')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ComplaintPhoto, $this>
     */
    public function reportPhotos(): HasMany
    {
        return $this->hasMany(ComplaintPhoto::class, 'complaint_id')
            ->where('kind', ComplaintPhotoKind::Laporan->value)
            ->orderBy('id');
    }

    /**
     * @return HasMany<ComplaintUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class, 'complaint_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'reporter_user_id' => $this->reporter_user_id,
            'category' => $this->category->value,
            'title' => $this->title,
            'location' => $this->location,
            'status' => $this->status->value,
            'is_public' => $this->is_public,
        ];
    }
}
