<?php

namespace App\Domain\Dokumen\Models;

use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $document_type_id
 * @property string $key
 * @property string $label
 * @property DocumentFieldInputType $input_type
 * @property list<string>|null $options
 * @property bool $is_required
 * @property int|null $max_length
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DocumentType $documentType
 */
class DocumentTypeField extends Model
{
    protected $table = 'document_type_fields';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'document_type_id',
        'key',
        'label',
        'input_type',
        'options',
        'is_required',
        'max_length',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_type' => DocumentFieldInputType::class,
            'options' => 'array',
            'is_required' => 'boolean',
            'max_length' => 'integer',
            'sort_order' => 'integer',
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
     * @return array<string, mixed>
     */
    public function toSnapshotArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'input_type' => $this->input_type->value,
            'options' => $this->options,
            'is_required' => $this->is_required,
            'max_length' => $this->max_length,
            'sort_order' => $this->sort_order,
        ];
    }
}
