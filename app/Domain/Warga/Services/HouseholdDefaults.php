<?php

namespace App\Domain\Warga\Services;

use Illuminate\Validation\ValidationException;

/**
 * Bawaan alamat KK per instalasi (`NUSAWARGA_DEFAULT_*`), dipakai impor warga dan form tambah KK.
 */
final class HouseholdDefaults
{
    /** @var array<string, string> */
    private const array REQUIRED_ENV = [
        'rt' => 'NUSAWARGA_DEFAULT_RT',
        'rw' => 'NUSAWARGA_DEFAULT_RW',
        'village' => 'NUSAWARGA_DEFAULT_VILLAGE',
        'district' => 'NUSAWARGA_DEFAULT_DISTRICT',
        'regency' => 'NUSAWARGA_DEFAULT_REGENCY',
        'province' => 'NUSAWARGA_DEFAULT_PROVINCE',
    ];

    /**
     * @return array{rt: ?string, rw: ?string, village: ?string, district: ?string, regency: ?string, province: ?string, postal_code: ?string}
     */
    public function values(): array
    {
        $value = static function (string $key): ?string {
            $raw = trim((string) config("nusawarga.household_defaults.{$key}"));

            return $raw === '' ? null : $raw;
        };

        return [
            'rt' => $value('rt'),
            'rw' => $value('rw'),
            'village' => $value('village'),
            'district' => $value('district'),
            'regency' => $value('regency'),
            'province' => $value('province'),
            'postal_code' => $value('postal_code'),
        ];
    }

    /**
     * @return array{rt: string, rw: string, village: string, district: string, regency: string, province: string, postal_code: ?string}
     *
     * @throws ValidationException bila ada bawaan wajib yang belum diatur di env server
     */
    public function requireForImport(string $errorKey = 'file'): array
    {
        $values = $this->values();
        $missing = [];

        foreach (self::REQUIRED_ENV as $key => $envName) {
            if ($values[$key] === null) {
                $missing[] = $envName;
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                $errorKey => 'Bawaan alamat KK belum diatur di server. Isi '.implode(', ', $missing).' di .env, lalu ulangi impor.',
            ]);
        }

        /** @var array{rt: string, rw: string, village: string, district: string, regency: string, province: string, postal_code: ?string} $values */
        return $values;
    }
}
