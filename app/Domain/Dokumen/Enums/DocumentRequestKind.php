<?php

namespace App\Domain\Dokumen\Enums;

enum DocumentRequestKind: string
{
    case Baru = 'baru';
    case Salinan = 'salinan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $kind): string => $kind->value, self::cases());
    }
}
