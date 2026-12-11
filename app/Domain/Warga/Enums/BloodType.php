<?php

namespace App\Domain\Warga\Enums;

enum BloodType: string
{
    case A = 'A';
    case B = 'B';
    case AB = 'AB';
    case O = 'O';
    case Unknown = '-';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $bloodType): string => $bloodType->value, self::cases());
    }
}
