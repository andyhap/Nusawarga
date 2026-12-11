<?php

namespace App\Domain\Dokumen\Enums;

enum DocumentRequestStatus: string
{
    case Diajukan = 'diajukan';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Diverifikasi = 'diverifikasi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
    case Dicetak = 'dicetak';
    case SiapDiambil = 'siap_diambil';
    case Diambil = 'diambil';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    public function canBeCancelledByResident(): bool
    {
        return in_array($this, [
            self::Diajukan,
            self::PerluPerbaikan,
            self::Diverifikasi,
        ], true);
    }

    public function canBeForwardedToRw(): bool
    {
        return in_array($this, [
            self::Dicetak,
            self::SiapDiambil,
            self::Diambil,
        ], true);
    }

    public function canBePrintedOrPreviewed(): bool
    {
        return in_array($this, [
            self::Disetujui,
            self::Dicetak,
            self::SiapDiambil,
            self::Diambil,
        ], true);
    }

    public function canRequestCopy(): bool
    {
        return in_array($this, [
            self::Dicetak,
            self::SiapDiambil,
            self::Diambil,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Ditolak,
            self::Dibatalkan,
            self::Diambil,
        ], true);
    }
}
