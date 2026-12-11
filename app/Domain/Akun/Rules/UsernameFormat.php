<?php

namespace App\Domain\Akun\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

final class UsernameFormat implements ValidationRule
{
    public const PATTERN = '/^[a-z0-9._]{3,30}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Username harus berupa teks.');

            return;
        }

        $normalized = Str::lower(trim($value));

        if (preg_match(self::PATTERN, $normalized) !== 1) {
            $fail('Username harus terdiri dari 3 hingga 30 karakter huruf kecil, angka, titik, atau garis bawah.');
        }
    }
}
