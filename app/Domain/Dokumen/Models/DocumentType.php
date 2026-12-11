<?php

namespace App\Domain\Dokumen\Models;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property AttachmentPolicy $attachment_policy
 * @property bool $is_active
 * @property int|null $current_template_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DocumentTemplate|null $currentTemplate
 * @property-read Collection<int, DocumentTypeField> $fields
 * @property-read Collection<int, DocumentTemplate> $templates
 */
class DocumentType extends Model
{
    protected $table = 'document_types';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'code',
        'name',
        'description',
        'attachment_policy',
        'is_active',
        'current_template_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $documentType): void {
            if (($documentType->getAttribute('public_id') ?? '') === '') {
                $documentType->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachment_policy' => AttachmentPolicy::class,
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<DocumentTemplate, $this>
     */
    public function currentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'current_template_id');
    }

    /**
     * @return HasMany<DocumentTypeField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(DocumentTypeField::class, 'document_type_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<DocumentTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(DocumentTemplate::class, 'document_type_id')
            ->orderByDesc('version');
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'attachment_policy' => $this->attachment_policy->value,
            'is_active' => $this->is_active,
            'current_template_id' => $this->current_template_id,
        ];
    }
}
