<?php

namespace App\Domain\Warga\Services;

use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use Illuminate\Validation\ValidationException;

final class DataChangeFieldAllowlist
{
    /**
     * @var list<string>
     */
    public const HOUSEHOLD_FIELDS = [
        'address',
        'whatsapp_number',
    ];

    /**
     * @var list<string>
     */
    public const RESIDENT_FIELDS = [
        'education',
        'occupation',
        'marital_status',
        'blood_type',
    ];

    /**
     * @return list<string>
     */
    public static function householdFields(): array
    {
        return self::HOUSEHOLD_FIELDS;
    }

    /**
     * @return list<string>
     */
    public static function residentFields(): array
    {
        return self::RESIDENT_FIELDS;
    }

    /**
     * @return list<string>
     */
    public static function allFields(): array
    {
        return [...self::HOUSEHOLD_FIELDS, ...self::RESIDENT_FIELDS];
    }

    /**
     * Validasi allowlist dan normalisasi nilai perubahan sebelum disimpan.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, string|null>
     */
    public static function validateAndNormalize(
        array $changes,
        Household $household,
        ?Resident $resident,
    ): array {
        if ($changes === []) {
            throw ValidationException::withMessages([
                'changes' => 'Pilih minimal satu field yang ingin diubah.',
            ]);
        }

        $allowed = $resident === null ? self::HOUSEHOLD_FIELDS : self::RESIDENT_FIELDS;
        $normalized = [];

        foreach ($changes as $field => $value) {
            if (! in_array($field, $allowed, true)) {
                throw ValidationException::withMessages([
                    'changes' => "Field '{$field}' tidak diizinkan untuk pengajuan perubahan data ini.",
                ]);
            }

            $normalized[$field] = self::normalizeFieldValue($field, $value);
        }

        $current = self::currentValues($household, $resident, array_keys($normalized));
        $hasDiff = false;

        foreach ($normalized as $field => $newValue) {
            if (($current[$field] ?? null) !== $newValue) {
                $hasDiff = true;
                break;
            }
        }

        if (! $hasDiff) {
            throw ValidationException::withMessages([
                'changes' => 'Tidak ada perubahan data dibandingkan data saat ini.',
            ]);
        }

        return $normalized;
    }

    /**
     * Pastikan kunci perubahan pada record tersimpan masih valid sebelum diterapkan.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, string|null>
     */
    public static function validateStoredChanges(array $changes, ?Resident $resident): array
    {
        $allowed = $resident === null ? self::HOUSEHOLD_FIELDS : self::RESIDENT_FIELDS;
        $normalized = [];

        foreach ($changes as $field => $value) {
            if (! in_array($field, $allowed, true)) {
                throw ValidationException::withMessages([
                    'changes' => "Field '{$field}' tidak diizinkan untuk pengajuan perubahan data ini.",
                ]);
            }

            $normalized[$field] = self::normalizeFieldValue($field, $value);
        }

        return $normalized;
    }

    /**
     * Ambil nilai saat ini untuk field yang diminta (untuk perbandingan nilai lama vs baru).
     *
     * @param  list<string>  $fields
     * @return array<string, string|null>
     */
    public static function currentValues(Household $household, ?Resident $resident, array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            if ($resident === null) {
                $values[$field] = match ($field) {
                    'address' => $household->address,
                    'whatsapp_number' => $household->whatsapp_number,
                    default => null,
                };
            } else {
                $values[$field] = match ($field) {
                    'education' => $resident->education,
                    'occupation' => $resident->occupation,
                    'marital_status' => $resident->marital_status->value,
                    'blood_type' => $resident->blood_type->value,
                    default => null,
                };
            }
        }

        return $values;
    }

    private static function normalizeFieldValue(string $field, mixed $value): ?string
    {
        return match ($field) {
            'address' => self::normalizeRequiredString($field, $value, 500, 'Alamat'),
            'whatsapp_number' => self::normalizeWhatsApp($value),
            'education' => self::normalizeRequiredString($field, $value, 50, 'Pendidikan'),
            'occupation' => self::normalizeRequiredString($field, $value, 100, 'Pekerjaan'),
            'marital_status' => self::normalizeEnum($field, $value, MaritalStatus::values(), 'Status perkawinan'),
            'blood_type' => self::normalizeEnum($field, $value, BloodType::values(), 'Golongan darah'),
            default => throw ValidationException::withMessages([
                'changes' => "Field '{$field}' tidak diizinkan untuk pengajuan perubahan data ini.",
            ]),
        };
    }

    private static function normalizeRequiredString(
        string $field,
        mixed $value,
        int $maxLength,
        string $label,
    ): string {
        if (! is_string($value)) {
            throw ValidationException::withMessages([
                "changes.{$field}" => "{$label} harus berupa teks.",
            ]);
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            throw ValidationException::withMessages([
                "changes.{$field}" => "{$label} wajib diisi.",
            ]);
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw ValidationException::withMessages([
                "changes.{$field}" => "{$label} maksimal {$maxLength} karakter.",
            ]);
        }

        return $trimmed;
    }

    private static function normalizeWhatsApp(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            throw ValidationException::withMessages([
                'changes.whatsapp_number' => 'Nomor WhatsApp harus berupa teks.',
            ]);
        }

        $normalized = WhatsAppNumberNormalizer::normalize($value);

        if (! WhatsAppNumberNormalizer::isValidNormalized($normalized)) {
            throw ValidationException::withMessages([
                'changes.whatsapp_number' => 'Format nomor WhatsApp tidak valid.',
            ]);
        }

        return $normalized;
    }

    /**
     * @param  list<string>  $allowedValues
     */
    private static function normalizeEnum(
        string $field,
        mixed $value,
        array $allowedValues,
        string $label,
    ): string {
        if (! is_string($value) || ! in_array($value, $allowedValues, true)) {
            throw ValidationException::withMessages([
                "changes.{$field}" => "{$label} tidak valid.",
            ]);
        }

        return $value;
    }
}
