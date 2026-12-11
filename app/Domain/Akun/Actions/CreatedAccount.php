<?php

namespace App\Domain\Akun\Actions;

use App\Models\User;

final readonly class CreatedAccount
{
    public function __construct(
        public User $user,
        public string $temporaryPassword,
    ) {}
}
