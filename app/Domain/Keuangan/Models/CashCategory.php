<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\CashDirection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property CashDirection $direction
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'public_id',
    'name',
    'direction',
    'is_active',
])]
class CashCategory extends Model
{
    protected $table = 'cash_categories';

    protected static function booted(): void
    {
        static::creating(function (self $category): void {
            $publicId = $category->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $category->public_id = (string) Str::ulid();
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
            'direction' => CashDirection::class,
            'is_active' => 'boolean',
        ];
    }
}
