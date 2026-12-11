<?php

namespace App\Domain\Notifikasi\Models;

use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Warga\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $household_id
 * @property string|null $to_number
 * @property string $template_key
 * @property string $body
 * @property string|null $related_type
 * @property int|null $related_id
 * @property WhatsAppMessageStatus $status
 * @property int $attempts
 * @property string $provider
 * @property string|null $provider_message_id
 * @property string|null $last_error
 * @property CarbonImmutable|null $sent_at
 * @property int|null $resent_from_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read Model|null $related
 * @property-read WhatsAppMessage|null $resentFrom
 */
class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'household_id',
        'to_number',
        'template_key',
        'body',
        'related_type',
        'related_id',
        'status',
        'attempts',
        'provider',
        'provider_message_id',
        'last_error',
        'sent_at',
        'resent_from_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $message): void {
            if (($message->getAttribute('public_id') ?? '') === '') {
                $message->public_id = (string) Str::ulid();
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
            'related_id' => 'integer',
            'status' => WhatsAppMessageStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'immutable_datetime',
            'resent_from_id' => 'integer',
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
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function resentFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'resent_from_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'to_number' => $this->to_number,
            'template_key' => $this->template_key,
            'related_type' => $this->related_type,
            'related_id' => $this->related_id,
            'status' => $this->status->value,
            'attempts' => $this->attempts,
            'provider' => $this->provider,
            'provider_message_id' => $this->provider_message_id,
            'last_error' => $this->last_error,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'resent_from_id' => $this->resent_from_id,
        ];
    }
}
