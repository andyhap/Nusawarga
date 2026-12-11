<?php

namespace App\Domain\Warga\Rules;

use App\Domain\Shared\Crypto\BlindIndex;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidIdentifierNumber implements ValidationRule
{
    public function __construct(
        private readonly string $label = 'Nomor identitas',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail("{$this->label} harus terdiri dari 16 digit angka.");

            return;
        }

        $normalized = BlindIndex::normalize((string) $value);

        if (strlen($normalized) !== 16) {
            $fail("{$this->label} harus terdiri dari 16 digit angka.");
        }
    }
}
