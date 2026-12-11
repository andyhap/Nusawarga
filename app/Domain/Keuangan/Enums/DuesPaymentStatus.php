<?php

namespace App\Domain\Keuangan\Enums;

enum DuesPaymentStatus: string
{
    case Aktif = 'aktif';
    case Dibatalkan = 'dibatalkan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
