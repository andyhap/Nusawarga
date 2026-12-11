<?php

namespace App\Domain\Bansos\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $household_bansos_id
 * @property int $criterion_id
 * @property bool $is_met
 * @property-read HouseholdBansos $householdBansos
 * @property-read BansosCriterion $criterion
 */
#[Fillable([
    'household_bansos_id',
    'criterion_id',
    'is_met',
])]
class HouseholdBansosCriterion extends Model
{
    protected $table = 'household_bansos_criteria';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_met' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<HouseholdBansos, $this>
     */
    public function householdBansos(): BelongsTo
    {
        return $this->belongsTo(HouseholdBansos::class, 'household_bansos_id');
    }

    /**
     * @return BelongsTo<BansosCriterion, $this>
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(BansosCriterion::class, 'criterion_id');
    }
}
