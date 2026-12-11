<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property CarbonImmutable $entry_date
 * @property CashDirection $direction
 * @property int $amount
 * @property int|null $dues_type_id
 * @property int|null $category_id
 * @property string $description
 * @property string|null $receipt_path
 * @property CashEntrySource $source
 * @property int|null $dues_payment_batch_id
 * @property int|null $reverses_entry_id
 * @property int|null $voided_dues_payment_id
 * @property int $recorded_by
 * @property CarbonImmutable $created_at
 * @property-read DuesType|null $duesType
 * @property-read CashCategory|null $category
 * @property-read DuesPaymentBatch|null $duesPaymentBatch
 * @property-read User $recorder
 */
#[Fillable([
    'public_id',
    'entry_date',
    'direction',
    'amount',
    'dues_type_id',
    'category_id',
    'description',
    'receipt_path',
    'source',
    'dues_payment_batch_id',
    'reverses_entry_id',
    'voided_dues_payment_id',
    'recorded_by',
])]
class CashEntry extends Model
{
    public const ?string UPDATED_AT = null;

    protected $table = 'cash_entries';

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            $publicId = $entry->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $entry->public_id = (string) Str::ulid();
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
            'entry_date' => 'immutable_date',
            'direction' => CashDirection::class,
            'amount' => 'integer',
            'source' => CashEntrySource::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DuesType, $this>
     */
    public function duesType(): BelongsTo
    {
        return $this->belongsTo(DuesType::class, 'dues_type_id');
    }

    /**
     * @return BelongsTo<CashCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CashCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<DuesPaymentBatch, $this>
     */
    public function duesPaymentBatch(): BelongsTo
    {
        return $this->belongsTo(DuesPaymentBatch::class, 'dues_payment_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
