<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\DuesPaymentMethod;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $household_id
 * @property CarbonImmutable $paid_on
 * @property DuesPaymentMethod $method
 * @property string|null $note
 * @property int $total_amount
 * @property int $recorded_by
 * @property bool $is_self_household
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read User $recorder
 * @property-read Collection<int, DuesPayment> $payments
 * @property-read Collection<int, CashEntry> $cashEntries
 */
#[Fillable([
    'public_id',
    'household_id',
    'paid_on',
    'method',
    'note',
    'total_amount',
    'recorded_by',
    'is_self_household',
])]
class DuesPaymentBatch extends Model
{
    protected $table = 'dues_payment_batches';

    protected static function booted(): void
    {
        static::creating(function (self $batch): void {
            $publicId = $batch->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $batch->public_id = (string) Str::ulid();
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
            'paid_on' => 'immutable_date',
            'method' => DuesPaymentMethod::class,
            'total_amount' => 'integer',
            'is_self_household' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return HasMany<DuesPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(DuesPayment::class, 'batch_id');
    }

    /**
     * @return HasMany<CashEntry, $this>
     */
    public function cashEntries(): HasMany
    {
        return $this->hasMany(CashEntry::class, 'dues_payment_batch_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'paid_on' => $this->paid_on->toDateString(),
            'method' => $this->method->value,
            'note' => $this->note,
            'total_amount' => $this->total_amount,
            'recorded_by' => $this->recorded_by,
            'is_self_household' => $this->is_self_household,
        ];
    }
}
