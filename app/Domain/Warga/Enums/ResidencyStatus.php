<?php

namespace App\Domain\Warga\Enums;

enum ResidencyStatus: string
{
    case Tetap = 'tetap';
    case Pendatang = 'pendatang';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
