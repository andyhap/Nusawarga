<?php

namespace App\Domain\Warga\Enums;

enum FamilyRelationship: string
{
    case KepalaKeluarga = 'kepala_keluarga';
    case Suami = 'suami';
    case Istri = 'istri';
    case Anak = 'anak';
    case Menantu = 'menantu';
    case Cucu = 'cucu';
    case OrangTua = 'orang_tua';
    case Mertua = 'mertua';
    case FamiliLain = 'famili_lain';
    case Lainnya = 'lainnya';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $relationship): string => $relationship->value, self::cases());
    }
}
