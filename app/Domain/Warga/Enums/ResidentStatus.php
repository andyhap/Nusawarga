<?php

namespace App\Domain\Warga\Enums;

enum ResidentStatus: string
{
    case Aktif = 'aktif';
    case Pindah = 'pindah';
    case Meninggal = 'meninggal';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
