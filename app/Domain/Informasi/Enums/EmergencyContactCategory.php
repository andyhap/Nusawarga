<?php

namespace App\Domain\Informasi\Enums;

enum EmergencyContactCategory: string
{
    case Puskesmas = 'puskesmas';
    case Damkar = 'damkar';
    case Polisi = 'polisi';
    case Ambulans = 'ambulans';
    case Lainnya = 'lainnya';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $category): string => $category->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Puskesmas => 'Puskesmas',
            self::Damkar => 'Pemadam Kebakaran',
            self::Polisi => 'Polisi',
            self::Ambulans => 'Ambulans',
            self::Lainnya => 'Lainnya',
        };
    }
}
