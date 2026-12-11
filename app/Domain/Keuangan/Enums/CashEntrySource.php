<?php

namespace App\Domain\Keuangan\Enums;

enum CashEntrySource: string
{
    case Iuran = 'iuran';
    case Manual = 'manual';
    case Pembalik = 'pembalik';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $source): string => $source->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Iuran => 'Iuran',
            self::Manual => 'Manual',
            self::Pembalik => 'Pembalik',
        };
    }
}
