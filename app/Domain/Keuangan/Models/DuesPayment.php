<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $batch_id
 * @property int $household_id
 * @property int $dues_type_id
 * @property CarbonImmutable $period_month
 * @property int $amount
 * @property DuesPaymentKind $kind
 * @property string|null $note
 * @property DuesPaymentStatus $status
 * @property int|null $voided_by
 * @property CarbonImmutable|null $voided_at
 * @property string|null $void_reason
 * @property int|null $replaces_payment_id
 * @property int $recorded_by
 * @property bool $is_self_household
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DuesPaymentBatch $batch
 * @property-read Household $household
 * @property-read DuesType $duesType
 * @property-read User $recorder
 * @property-read User|null $voider
 * @property-read DuesPayment|null $replacesPayment
 * @property-read CashEntry|null $reversalCashEntry
 */
#[Fillable([
    'public_id',
    'batch_id',
    'household_id',
    'dues_type_id',
    'period_month',
    'amount',
    'kind',
    'note',
    'status',
    'voided_by',
    'voided_at',
    'void_reason',
    'replaces_payment_id',
    'recorded_by',
    'is_self_household',
])]
class DuesPayment extends Model implements HouseholdOwned
{
    protected $table = 'dues_payments';

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            $publicId = $payment->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $payment->public_id = (string) Str::ulid();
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
            'period_month' => 'immutable_date',
            'amount' => 'integer',
            'kind' => DuesPaymentKind::class,
            'status' => DuesPaymentStatus::class,
            'voided_at' => 'immutable_datetime',
            'is_self_household' => 'boolean',
        ];
    }

    public function ownerHouseholdId(): ?int
    {
        return $this->household_id;
    }

    /**
     * @return BelongsTo<DuesPaymentBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DuesPaymentBatch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return BelongsTo<DuesType, $this>
     */
    public function duesType(): BelongsTo
    {
        return $this->belongsTo(DuesType::class, 'dues_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @return BelongsTo<DuesPayment, $this>
     */
    public function replacesPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_payment_id');
    }

    /**
     * @return HasOne<CashEntry, $this>
     */
    public function reversalCashEntry(): HasOne
    {
        return $this->hasOne(CashEntry::class, 'voided_dues_payment_id');
    }

    public function isActive(): bool
    {
        return $this->status === DuesPaymentStatus::Aktif;
    }

    public function isVoided(): bool
    {
        return $this->status === DuesPaymentStatus::Dibatalkan;
    }

    public function periodMonthString(): string
    {
        return $this->period_month->format('Y-m');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'batch_id' => $this->batch_id,
            'household_id' => $this->household_id,
            'dues_type_id' => $this->dues_type_id,
            'period_month' => $this->period_month->toDateString(),
            'amount' => $this->amount,
            'kind' => $this->kind->value,
            'note' => $this->note,
            'status' => $this->status->value,
            'voided_by' => $this->voided_by,
            'voided_at' => $this->voided_at?->toIso8601String(),
            'void_reason' => $this->void_reason,
            'replaces_payment_id' => $this->replaces_payment_id,
            'recorded_by' => $this->recorded_by,
            'is_self_household' => $this->is_self_household,
        ];
    }
}
