<?php

namespace App\Domain\Dokumen\Models;

use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Audit\HasSensitiveAuditFields;
use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $household_id
 * @property int $applicant_resident_id
 * @property int $document_type_id
 * @property DocumentRequestKind $kind
 * @property int|null $source_request_id
 * @property string $purpose
 * @property array<string, mixed> $field_values
 * @property array<string, mixed>|null $applicant_snapshot
 * @property DocumentRequestStatus $status
 * @property string|null $status_note
 * @property int|null $letter_year
 * @property int|null $letter_sequence
 * @property string|null $letter_number
 * @property int|null $template_id
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property int $printed_count
 * @property CarbonImmutable|null $forwarded_to_rw_at
 * @property string|null $forwarded_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read Resident $applicant
 * @property-read DocumentType $documentType
 * @property-read DocumentRequest|null $sourceRequest
 * @property-read DocumentTemplate|null $template
 * @property-read User|null $approver
 * @property-read Collection<int, DocumentRequestLog> $logs
 * @property-read Collection<int, DocumentAttachment> $attachments
 * @property-read Collection<int, WhatsAppMessage> $whatsappMessages
 */
class DocumentRequest extends Model implements HasSensitiveAuditFields, HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    protected $table = 'document_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'household_id',
        'applicant_resident_id',
        'document_type_id',
        'kind',
        'source_request_id',
        'purpose',
        'field_values',
        'applicant_snapshot',
        'status',
        'status_note',
        'letter_year',
        'letter_sequence',
        'letter_number',
        'template_id',
        'approved_by',
        'approved_at',
        'printed_count',
        'forwarded_to_rw_at',
        'forwarded_note',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            if (($request->getAttribute('public_id') ?? '') === '') {
                $request->public_id = (string) Str::ulid();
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
            'household_id' => 'integer',
            'applicant_resident_id' => 'integer',
            'document_type_id' => 'integer',
            'kind' => DocumentRequestKind::class,
            'source_request_id' => 'integer',
            'field_values' => 'array',
            'applicant_snapshot' => 'array',
            'status' => DocumentRequestStatus::class,
            'letter_year' => 'integer',
            'letter_sequence' => 'integer',
            'template_id' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'immutable_datetime',
            'printed_count' => 'integer',
            'forwarded_to_rw_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return array<string, 'mask_last4'|'redact'>
     */
    public static function sensitiveAuditFields(): array
    {
        return [
            'applicant_snapshot' => AuditLogger::REDACT,
            'nik_encrypted' => AuditLogger::REDACT,
            'kk_number_encrypted' => AuditLogger::REDACT,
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
     * @return BelongsTo<Resident, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'applicant_resident_id');
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function sourceRequest(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_request_id');
    }

    /**
     * @return BelongsTo<DocumentTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<DocumentRequestLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(DocumentRequestLog::class, 'request_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return HasMany<DocumentAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class, 'request_id')
            ->orderBy('id');
    }

    /**
     * @return MorphMany<WhatsAppMessage, $this>
     */
    public function whatsappMessages(): MorphMany
    {
        return $this->morphMany(WhatsAppMessage::class, 'related')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'applicant_resident_id' => $this->applicant_resident_id,
            'document_type_id' => $this->document_type_id,
            'kind' => $this->kind->value,
            'source_request_id' => $this->source_request_id,
            'purpose' => $this->purpose,
            'status' => $this->status->value,
            'status_note' => $this->status_note,
            'letter_year' => $this->letter_year,
            'letter_sequence' => $this->letter_sequence,
            'letter_number' => $this->letter_number,
            'template_id' => $this->template_id,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'printed_count' => $this->printed_count,
            'forwarded_to_rw_at' => $this->forwarded_to_rw_at?->toIso8601String(),
            'forwarded_note' => $this->forwarded_note,
        ];
    }
}
