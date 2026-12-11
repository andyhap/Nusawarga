<?php

namespace App\Domain\Dokumen\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $document_type_id
 * @property int $version
 * @property string $body_html
 * @property list<array<string, mixed>> $field_snapshot
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read DocumentType $documentType
 * @property-read User|null $creator
 */
class DocumentTemplate extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'document_type_id',
        'version',
        'body_html',
        'field_snapshot',
        'created_by',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Templat surat bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Templat surat bersifat immutable dan tidak dapat dihapus.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'field_snapshot' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
