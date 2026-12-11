<?php

namespace App\Domain\Bansos\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $program_id
 * @property string $label
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read BansosProgram $program
 */
#[Fillable([
    'public_id',
    'program_id',
    'label',
    'sort_order',
    'is_active',
])]
class BansosCriterion extends Model
{
    protected $table = 'bansos_criteria';

    protected static function booted(): void
    {
        static::creating(function (self $criterion): void {
            $publicId = $criterion->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $criterion->public_id = (string) Str::ulid();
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<BansosProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(BansosProgram::class, 'program_id');
    }

    /**
     * @return HasMany<HouseholdBansosCriterion, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(HouseholdBansosCriterion::class, 'criterion_id');
    }
}
