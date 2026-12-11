<?php

namespace App\Domain\Warga\Rules;

use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Warga\Models\Resident;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueResidentNik implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreResidentId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            return;
        }

        $normalized = BlindIndex::normalize((string) $value);

        if (strlen($normalized) !== 16) {
            return;
        }

        $bidx = app(BlindIndex::class)->compute($normalized);

        $exists = Resident::query()
            ->where('nik_bidx', $bidx)
            ->when(
                $this->ignoreResidentId !== null,
                fn ($query) => $query->where('id', '!=', $this->ignoreResidentId),
            )
            ->exists();

        if ($exists) {
            $fail('NIK sudah terdaftar di sistem.');
        }
    }
}
