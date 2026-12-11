<?php

namespace App\Domain\Keuangan\Enums;

enum DuesPaymentKind: string
{
    case Bayar = 'bayar';
    case Keringanan = 'keringanan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $kind): string => $kind->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Bayar => 'Bayar',
            self::Keringanan => 'Keringanan',
        };
    }
}
