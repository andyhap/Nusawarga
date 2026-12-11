<?php

namespace App\Domain\Bansos\Models;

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
 * @property-read Collection<int, BansosCriterion> $criteria
 * @property-read Collection<int, BansosCriterion> $activeCriteria
 * @property-read Collection<int, HouseholdBansos> $householdBansos
 */
#[Fillable([
    'public_id',
    'name',
    'description',
    'is_active',
])]
class BansosProgram extends Model
{
    protected $table = 'bansos_programs';

    protected static function booted(): void
    {
        static::creating(function (self $program): void {
            $publicId = $program->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $program->public_id = (string) Str::ulid();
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
     * @return HasMany<BansosCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(BansosCriterion::class, 'program_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<BansosCriterion, $this>
     */
    public function activeCriteria(): HasMany
    {
        return $this->criteria()->where('is_active', true);
    }

    /**
     * @return HasMany<HouseholdBansos, $this>
     */
    public function householdBansos(): HasMany
    {
        return $this->hasMany(HouseholdBansos::class, 'program_id');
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
            'criteria' => $this->criteria()
                ->get()
                ->map(static fn (BansosCriterion $criterion): array => [
                    'public_id' => $criterion->public_id,
                    'label' => $criterion->label,
                    'sort_order' => $criterion->sort_order,
                    'is_active' => $criterion->is_active,
                ])
                ->all(),
        ];
    }
}
