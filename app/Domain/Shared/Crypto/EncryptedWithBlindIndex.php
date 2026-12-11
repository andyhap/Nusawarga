<?php

namespace App\Domain\Shared\Crypto;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Custom cast Eloquent yang mengisi tiga kolom sekaligus:
 * - <prefix>_encrypted (AES-256-GCM via FieldEncrypter)
 * - <prefix>_bidx (HMAC-SHA256 hex 64 karakter via BlindIndex)
 * - <prefix>_last4 (4 digit terakhir untuk tampilan termasking)
 *
 * Dapat dipasang pada kolom `<prefix>_encrypted` maupun atribut virtual `<prefix>`.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class EncryptedWithBlindIndex implements CastsAttributes
{
    public function __construct(
        private readonly ?string $bidxColumn = null,
        private readonly ?string $last4Column = null,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $encryptedColumn = $this->resolveEncryptedColumn($key);
        $ciphertext = $value ?? ($attributes[$encryptedColumn] ?? null);

        if (! is_string($ciphertext) || $ciphertext === '') {
            return null;
        }

        return app(FieldEncrypter::class)->decrypt($ciphertext);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $encryptedColumn = $this->resolveEncryptedColumn($key);
        $prefix = $this->resolvePrefix($key);
        $bidxColumn = $this->bidxColumn ?? "{$prefix}_bidx";
        $last4Column = $this->last4Column ?? "{$prefix}_last4";

        if ($value === null || $value === '') {
            return [
                $encryptedColumn => null,
                $bidxColumn => null,
                $last4Column => null,
            ];
        }

        $normalized = BlindIndex::normalize($value);

        if ($normalized === '') {
            throw new InvalidArgumentException("Nilai atribut {$key} harus memuat digit.");
        }

        return [
            $encryptedColumn => app(FieldEncrypter::class)->encrypt($normalized),
            $bidxColumn => app(BlindIndex::class)->compute($normalized),
            $last4Column => BlindIndex::last4($normalized),
        ];
    }

    private function resolvePrefix(string $key): string
    {
        if (str_ends_with($key, '_encrypted')) {
            return substr($key, 0, -strlen('_encrypted'));
        }

        return $key;
    }

    private function resolveEncryptedColumn(string $key): string
    {
        if (str_ends_with($key, '_encrypted')) {
            return $key;
        }

        return "{$key}_encrypted";
    }
}
