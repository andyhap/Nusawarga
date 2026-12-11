<?php

namespace App\Domain\Warga\Rules;

use App\Domain\Warga\Services\WhatsAppNumberNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidWhatsAppNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail('Nomor WhatsApp tidak valid.');

            return;
        }

        $normalized = WhatsAppNumberNormalizer::normalize($value);

        if (! WhatsAppNumberNormalizer::isValidNormalized($normalized)) {
            $fail('Nomor WhatsApp harus berupa nomor Indonesia yang valid (mis. 0812… atau 62812…).');
        }
    }
}
