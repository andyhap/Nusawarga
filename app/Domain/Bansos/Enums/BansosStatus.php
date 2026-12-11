<?php

namespace App\Domain\Bansos\Enums;

enum BansosStatus: string
{
    case Diusulkan = 'diusulkan';
    case Layak = 'layak';
    case TidakLayak = 'tidak_layak';
    case Penerima = 'penerima';

    public function label(): string
    {
        return match ($this) {
            self::Diusulkan => 'Diusulkan',
            self::Layak => 'Layak',
            self::TidakLayak => 'Tidak Layak',
            self::Penerima => 'Penerima',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
