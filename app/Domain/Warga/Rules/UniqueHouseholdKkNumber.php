<?php

namespace App\Domain\Warga\Rules;

use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Warga\Models\Household;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueHouseholdKkNumber implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreHouseholdId = null,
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

        $exists = Household::query()
            ->where('kk_number_bidx', $bidx)
            ->when(
                $this->ignoreHouseholdId !== null,
                fn ($query) => $query->where('id', '!=', $this->ignoreHouseholdId),
            )
            ->exists();

        if ($exists) {
            $fail('No. KK sudah terdaftar di sistem.');
        }
    }
}
