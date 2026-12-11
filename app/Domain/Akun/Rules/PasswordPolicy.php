<?php

namespace App\Domain\Akun\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PasswordPolicy implements ValidationRule
{
    public const MAX_BYTES = 72;

    public const MIN_LENGTH_WARGA = 6;

    public const MIN_LENGTH_PENGURUS = 8;

    public function __construct(
        private readonly bool $isPengurus = false,
    ) {}

    public static function forUser(User $user): self
    {
        return new self($user->isPengurus());
    }

    public function minimumLength(): int
    {
        return $this->isPengurus ? self::MIN_LENGTH_PENGURUS : self::MIN_LENGTH_WARGA;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Kata sandi harus berupa teks.');

            return;
        }

        $minLength = $this->minimumLength();

        if (mb_strlen($value, 'UTF-8') < $minLength) {
            $fail("Kata sandi minimal {$minLength} karakter.");
        }

        if (strlen($value) > self::MAX_BYTES) {
            $fail('Kata sandi maksimal 72 byte.');
        }
    }
}
