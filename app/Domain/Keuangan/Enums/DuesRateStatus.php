<?php

namespace App\Domain\Keuangan\Enums;

enum DuesRateStatus: string
{
    case Draf = 'draf';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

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
            self::Draf => 'Draf',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }
}
