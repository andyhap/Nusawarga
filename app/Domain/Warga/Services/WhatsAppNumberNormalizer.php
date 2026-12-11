<?php

namespace App\Domain\Warga\Services;

final class WhatsAppNumberNormalizer
{
    /**
     * Normalisasi nomor WhatsApp ke format E.164 tanpa tanda `+` (mis. `62812...`).
     * Mengembalikan null jika input kosong.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = (string) preg_replace('/\D+/', '', trim($value));

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function isValidNormalized(?string $normalized): bool
    {
        if ($normalized === null) {
            return true;
        }

        return preg_match('/^62\d{8,14}$/', $normalized) === 1;
    }
}
