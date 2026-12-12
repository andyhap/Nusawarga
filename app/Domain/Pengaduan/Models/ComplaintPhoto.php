<?php

namespace App\Domain\Pengaduan\Models;

use App\Domain\Pengaduan\Enums\ComplaintPhotoKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $complaint_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property int|null $width
 * @property int|null $height
 * @property ComplaintPhotoKind $kind
 * @property CarbonImmutable|null $created_at
 * @property-read Complaint $complaint
 */
#[Fillable([
    'public_id',
    'complaint_id',
    'path',
    'original_name',
    'mime',
    'size_bytes',
    'width',
    'height',
    'kind',
])]
class ComplaintPhoto extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'complaint_photos';

    protected static function booted(): void
    {
        static::creating(function (self $photo): void {
            $publicId = $photo->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $photo->public_id = (string) Str::ulid();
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
            'kind' => ComplaintPhotoKind::class,
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Complaint, $this>
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function url(): string
    {
        return route('files.show', [
            'module' => 'pengaduan',
            'publicId' => $this->public_id,
        ], false);
    }
}
