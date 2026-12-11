<?php

namespace App\Domain\Shared\Crypto;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Blind index deterministik memakai HMAC-SHA256 dengan BLIND_INDEX_KEY
 * untuk keunikan dan pencarian exact match NIK / No. KK.
 */
final class BlindIndex
{
    private readonly string $key;

    public function __construct(#[SensitiveParameter] string $key)
    {
        $this->key = FieldEncrypter::parseKey($key, 'BLIND_INDEX_KEY');
    }

    public static function fromConfig(): self
    {
        $key = config('nusawarga.crypto.blind_index_key');

        if (! is_string($key) || trim($key) === '') {
            throw new InvalidArgumentException('BLIND_INDEX_KEY belum dikonfigurasi.');
        }

        return new self($key);
    }

    public static function normalize(#[SensitiveParameter] string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    public function compute(#[SensitiveParameter] string $value): string
    {
        $normalized = self::normalize($value);

        if ($normalized === '') {
            throw new InvalidArgumentException('Nilai blind index tidak boleh kosong setelah normalisasi digit.');
        }

        return hash_hmac('sha256', $normalized, $this->key);
    }

    public static function last4(#[SensitiveParameter] string $value): string
    {
        $normalized = self::normalize($value);

        return strlen($normalized) <= 4 ? $normalized : substr($normalized, -4);
    }

    public static function mask(#[SensitiveParameter] string $value): string
    {
        return self::maskLast4(self::last4($value));
    }

    public static function maskLast4(string $last4): string
    {
        if ($last4 === '') {
            return '[REDACTED]';
        }

        return '****'.$last4;
    }
}
