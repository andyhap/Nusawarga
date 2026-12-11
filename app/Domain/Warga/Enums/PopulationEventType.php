<?php

namespace App\Domain\Warga\Enums;

enum PopulationEventType: string
{
    case Lahir = 'lahir';
    case Meninggal = 'meninggal';
    case PindahMasuk = 'pindah_masuk';
    case PindahKeluar = 'pindah_keluar';
    case PindahKk = 'pindah_kk';
    case GantiKepala = 'ganti_kepala';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
