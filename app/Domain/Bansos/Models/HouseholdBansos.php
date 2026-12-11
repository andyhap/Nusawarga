<?php

namespace App\Domain\Bansos\Models;

use App\Domain\Bansos\Enums\BansosStatus;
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
 * @property int $program_id
 * @property BansosStatus $status
 * @property string|null $note
 * @property int $decided_by
 * @property CarbonImmutable $decided_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read BansosProgram $program
 * @property-read User $decider
 * @property-read Collection<int, HouseholdBansosCriterion> $criterionChecks
 */
#[Fillable([
    'public_id',
    'household_id',
    'program_id',
    'status',
    'note',
    'decided_by',
    'decided_at',
])]
class HouseholdBansos extends Model
{
    protected $table = 'household_bansos';

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            $publicId = $record->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $record->public_id = (string) Str::ulid();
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
            'status' => BansosStatus::class,
            'decided_at' => 'immutable_datetime',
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
     * @return BelongsTo<BansosProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(BansosProgram::class, 'program_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return HasMany<HouseholdBansosCriterion, $this>
     */
    public function criterionChecks(): HasMany
    {
        return $this->hasMany(HouseholdBansosCriterion::class, 'household_bansos_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        $this->loadMissing(['household:id,public_id', 'program:id,public_id,name', 'criterionChecks.criterion:id,public_id,label']);

        return [
            'public_id' => $this->public_id,
            'household_public_id' => $this->household->public_id,
            'program_public_id' => $this->program->public_id,
            'program_name' => $this->program->name,
            'status' => $this->status->value,
            'note' => $this->note,
            'decided_by' => $this->decided_by,
            'decided_at' => $this->decided_at->toIso8601String(),
            'criteria' => $this->criterionChecks
                ->sortBy('criterion_id')
                ->values()
                ->map(static fn (HouseholdBansosCriterion $check): array => [
                    'criterion_public_id' => $check->criterion->public_id,
                    'is_met' => $check->is_met,
                ])
                ->all(),
        ];
    }
}
