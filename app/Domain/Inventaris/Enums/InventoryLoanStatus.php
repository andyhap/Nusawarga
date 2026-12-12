<?php

namespace App\Domain\Inventaris\Enums;

enum InventoryLoanStatus: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
    case Dipinjam = 'dipinjam';
    case Dikembalikan = 'dikembalikan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return list<string>
     */
    public static function occupyingValues(): array
    {
        return [
            self::Disetujui->value,
            self::Dipinjam->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
            self::Dipinjam => 'Dipinjam',
            self::Dikembalikan => 'Dikembalikan',
        };
    }

    public function occupiesStock(): bool
    {
        return in_array($this, [self::Disetujui, self::Dipinjam], true);
    }

    public function canApprove(): bool
    {
        return $this === self::Diajukan;
    }

    public function canReject(): bool
    {
        return $this === self::Diajukan;
    }

    public function canCancelByResident(): bool
    {
        return in_array($this, [self::Diajukan, self::Disetujui], true);
    }

    public function canCancelByPengurus(): bool
    {
        return $this === self::Disetujui;
    }

    public function canMarkBorrowed(): bool
    {
        return $this === self::Disetujui;
    }

    public function canMarkReturned(): bool
    {
        return $this === self::Dipinjam;
    }
}
