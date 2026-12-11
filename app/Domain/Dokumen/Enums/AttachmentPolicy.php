<?php

namespace App\Domain\Dokumen\Enums;

enum AttachmentPolicy: string
{
    case None = 'none';
    case Optional = 'optional';
    case Required = 'required';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
