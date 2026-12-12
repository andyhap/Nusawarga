<?php

namespace App\Domain\Keuangan\Enums;

enum CashReportStatus: string
{
    case Diajukan = 'diajukan';
    case Terbit = 'terbit';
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
            self::Diajukan => 'Diajukan',
            self::Terbit => 'Terbit',
            self::Ditolak => 'Ditolak',
        };
    }
}
