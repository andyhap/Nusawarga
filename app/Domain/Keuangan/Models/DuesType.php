<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\DuesRateStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, DuesRate> $rates
 */
#[Fillable([
    'public_id',
    'name',
    'description',
    'is_active',
])]
class DuesType extends Model
{
    protected $table = 'dues_types';

    protected static function booted(): void
    {
        static::creating(function (self $duesType): void {
            $publicId = $duesType->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $duesType->public_id = (string) Str::ulid();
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<DuesRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(DuesRate::class, 'dues_type_id')
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    /**
     * Tarif disetujui yang berlaku pada bulan M (tanggal 1).
     */
    public function effectiveRateForMonth(CarbonImmutable $month): ?DuesRate
    {
        $firstOfMonth = $month->startOfMonth()->toDateString();

        /** @var DuesRate|null $rate */
        $rate = $this->rates()
            ->where('status', DuesRateStatus::Disetujui->value)
            ->whereDate('effective_from', '<=', $firstOfMonth)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return $rate;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];
    }
}
