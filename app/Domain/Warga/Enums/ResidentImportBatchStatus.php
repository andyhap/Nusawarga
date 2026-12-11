<?php

namespace App\Domain\Warga\Enums;

enum ResidentImportBatchStatus: string
{
    case Validated = 'validated';
    case Committed = 'committed';
    case Expired = 'expired';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
