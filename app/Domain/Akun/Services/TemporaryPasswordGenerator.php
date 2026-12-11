<?php

namespace App\Domain\Akun\Services;

final class TemporaryPasswordGenerator
{
    public const DEFAULT_LENGTH = 10;

    /**
     * Tanpa karakter ambigu (0, O, o, 1, l, I, i).
     */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    public function generate(int $length = self::DEFAULT_LENGTH): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $result;
    }
}
