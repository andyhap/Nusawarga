<?php

namespace App\Domain\Inventaris\Enums;

enum InventoryCondition: string
{
    case Baik = 'baik';
    case RusakRingan = 'rusak_ringan';
    case RusakBerat = 'rusak_berat';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $condition): string => $condition->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::RusakRingan => 'Rusak Ringan',
            self::RusakBerat => 'Rusak Berat',
        };
    }
}
