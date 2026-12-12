<?php

namespace App\Domain\Inventaris\Models;

use App\Domain\Inventaris\Enums\InventoryCondition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string|null $description
 * @property int $total_units
 * @property InventoryCondition $condition
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, InventoryLoan> $loans
 */
class InventoryItem extends Model
{
    protected $table = 'inventory_items';

    protected $fillable = [
        'public_id',
        'name',
        'description',
        'total_units',
        'condition',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_units' => 'integer',
            'condition' => InventoryCondition::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if (blank($item->getAttribute('public_id'))) {
                $item->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return HasMany<InventoryLoan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class, 'item_id');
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
            'total_units' => $this->total_units,
            'condition' => $this->condition->value,
            'is_active' => $this->is_active,
        ];
    }
}
