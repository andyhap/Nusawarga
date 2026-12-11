<?php

namespace App\Domain\Keuangan\Enums;

enum CashDirection: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $direction): string => $direction->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Masuk',
            self::Keluar => 'Keluar',
        };
    }
}
