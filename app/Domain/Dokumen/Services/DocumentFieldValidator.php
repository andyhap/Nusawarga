<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Memvalidasi dan menormalisasi `field_values` pengajuan surat berdasarkan definisi field jenis surat.
 */
final class DocumentFieldValidator
{
    /**
     * @param  iterable<int, DocumentTypeField>  $fields
     * @param  array<string, mixed>  $rawValues
     * @return array<string, string|null>
     */
    public function validate(iterable $fields, array $rawValues): array
    {
        $normalized = [];
        $errors = [];

        foreach ($fields as $field) {
            $key = $field->key;
            $label = $field->label;
            $errorKey = "field_values.{$key}";
            $raw = $rawValues[$key] ?? null;

            if (is_array($raw) || is_object($raw) || is_bool($raw)) {
                $errors[$errorKey] = "{$label} tidak valid.";

                continue;
            }

            $value = $raw === null ? '' : trim((string) $raw);

            if ($value === '') {
                if ($field->is_required) {
                    $errors[$errorKey] = "{$label} wajib diisi.";
                } else {
                    $normalized[$key] = null;
                }

                continue;
            }

            $defaultMax = $field->input_type === DocumentFieldInputType::Textarea ? 2000 : 255;
            $maxLength = $field->max_length ?? $defaultMax;

            if (mb_strlen($value) > $maxLength) {
                $errors[$errorKey] = "{$label} maksimal {$maxLength} karakter.";

                continue;
            }

            $typeError = $this->validateByType($field, $value);

            if ($typeError !== null) {
                $errors[$errorKey] = $typeError;

                continue;
            }

            $normalized[$key] = $value;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    private function validateByType(DocumentTypeField $field, string $value): ?string
    {
        return match ($field->input_type) {
            DocumentFieldInputType::Text, DocumentFieldInputType::Textarea => null,
            DocumentFieldInputType::Date => $this->isValidDate($value)
                ? null
                : "{$field->label} harus berupa tanggal yang valid (YYYY-MM-DD).",
            DocumentFieldInputType::Number => is_numeric($value)
                ? null
                : "{$field->label} harus berupa angka.",
            DocumentFieldInputType::Select => is_array($field->options) && in_array($value, $field->options, true)
                ? null
                : "{$field->label} harus memilih salah satu opsi yang tersedia.",
        };
    }

    private function isValidDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed !== false && $parsed->format('Y-m-d') === $value;
    }
}
