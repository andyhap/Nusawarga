<?php

namespace App\Domain\Warga\Enums;

enum Religion: string
{
    case Islam = 'islam';
    case Kristen = 'kristen';
    case Katolik = 'katolik';
    case Hindu = 'hindu';
    case Buddha = 'buddha';
    case Konghucu = 'konghucu';
    case Kepercayaan = 'kepercayaan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $religion): string => $religion->value, self::cases());
    }
}
