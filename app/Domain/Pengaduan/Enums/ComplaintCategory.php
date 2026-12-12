<?php

namespace App\Domain\Pengaduan\Enums;

enum ComplaintCategory: string
{
    case Kebersihan = 'kebersihan';
    case Keamanan = 'keamanan';
    case Infrastruktur = 'infrastruktur';
    case Sosial = 'sosial';
    case Lainnya = 'lainnya';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $category): string => $category->value, self::cases());
    }
}
