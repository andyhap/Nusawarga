<?php

namespace App\Domain\Warga\Enums;

enum MaritalStatus: string
{
    case BelumKawin = 'belum_kawin';
    case Kawin = 'kawin';
    case CeraiHidup = 'cerai_hidup';
    case CeraiMati = 'cerai_mati';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
