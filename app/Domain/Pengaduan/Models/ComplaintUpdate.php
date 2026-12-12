<?php

namespace App\Domain\Pengaduan\Models;

use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $complaint_id
 * @property ComplaintStatus $from_status
 * @property ComplaintStatus $to_status
 * @property string $response
 * @property int|null $photo_id
 * @property int $actor_id
 * @property CarbonImmutable|null $created_at
 * @property-read Complaint $complaint
 * @property-read ComplaintPhoto|null $photo
 * @property-read User $actor
 */
#[Fillable([
    'public_id',
    'complaint_id',
    'from_status',
    'to_status',
    'response',
    'photo_id',
    'actor_id',
])]
class ComplaintUpdate extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'complaint_updates';

    protected static function booted(): void
    {
        static::creating(function (self $update): void {
            $publicId = $update->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $update->public_id = (string) Str::ulid();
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
            'from_status' => ComplaintStatus::class,
            'to_status' => ComplaintStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Complaint, $this>
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    /**
     * @return BelongsTo<ComplaintPhoto, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(ComplaintPhoto::class, 'photo_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
