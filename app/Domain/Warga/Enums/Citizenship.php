<?php

namespace App\Domain\Warga\Enums;

enum Citizenship: string
{
    case Wni = 'WNI';
    case Wna = 'WNA';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $citizenship): string => $citizenship->value, self::cases());
    }
}
