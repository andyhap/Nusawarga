<?php

namespace App\Domain\Pengaduan\Enums;

enum ComplaintPhotoKind: string
{
    case Laporan = 'laporan';
    case Penyelesaian = 'penyelesaian';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $kind): string => $kind->value, self::cases());
    }
}
