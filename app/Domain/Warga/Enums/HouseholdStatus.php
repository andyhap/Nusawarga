<?php

namespace App\Domain\Warga\Enums;

enum HouseholdStatus: string
{
    case Aktif = 'aktif';
    case Pindah = 'pindah';
    case Nonaktif = 'nonaktif';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
