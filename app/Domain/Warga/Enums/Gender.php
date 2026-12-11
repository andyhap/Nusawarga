<?php

namespace App\Domain\Warga\Enums;

enum Gender: string
{
    case LakiLaki = 'L';
    case Perempuan = 'P';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $gender): string => $gender->value, self::cases());
    }
}
