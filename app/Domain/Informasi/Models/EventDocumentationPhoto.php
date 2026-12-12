<?php

namespace App\Domain\Informasi\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $documentation_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property int|null $width
 * @property int|null $height
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property-read EventDocumentation $documentation
 */
#[Fillable([
    'public_id',
    'documentation_id',
    'path',
    'original_name',
    'mime',
    'size_bytes',
    'width',
    'height',
    'sort_order',
])]
class EventDocumentationPhoto extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'event_documentation_photos';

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
            'documentation_id' => 'integer',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<EventDocumentation, $this>
     */
    public function documentation(): BelongsTo
    {
        return $this->belongsTo(EventDocumentation::class, 'documentation_id');
    }

    public function url(): string
    {
        return route('files.show', [
            'module' => 'dokumentasi',
            'publicId' => $this->public_id,
        ], false);
    }
}
