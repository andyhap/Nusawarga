<?php

namespace App\Domain\Dokumen\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $request_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property string $sha256
 * @property bool $is_encrypted
 * @property CarbonImmutable $created_at
 * @property-read DocumentRequest $request
 */
class DocumentAttachment extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_attachments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'request_id',
        'path',
        'original_name',
        'mime',
        'size_bytes',
        'sha256',
        'is_encrypted',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attachment): void {
            if (($attachment->getAttribute('public_id') ?? '') === '') {
                $attachment->public_id = (string) Str::ulid();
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
            'request_id' => 'integer',
            'size_bytes' => 'integer',
            'is_encrypted' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DocumentRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'request_id');
    }
}
