<?php

namespace App\Domain\Akun\Enums;

enum Role: string
{
    case Warga = 'warga';
    case Sekretaris = 'sekretaris';
    case Bendahara = 'bendahara';
    case Ketua = 'ketua';

    public function isPengurus(): bool
    {
        return $this !== self::Warga;
    }

    public function label(): string
    {
        return match ($this) {
            self::Warga => 'Warga',
            self::Sekretaris => 'Sekretaris',
            self::Bendahara => 'Bendahara',
            self::Ketua => 'Ketua RT',
        };
    }

    /**
     * @return list<self>
     */
    public static function pengurusRoles(): array
    {
        return [
            self::Sekretaris,
            self::Bendahara,
            self::Ketua,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
