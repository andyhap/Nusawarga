<?php

namespace App\Domain\Akun\Services;

use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;

final class NavigationBuilder
{
    /**
     * @return array{pengurus: bool, items: list<string>}
     */
    public function forUser(?User $user): array
    {
        if ($user === null) {
            return [
                'pengurus' => false,
                'items' => [],
            ];
        }

        $items = [];

        if ($user->can('viewAny', User::class)) {
            $items[] = 'akun.kelola';
        }

        if ($user->can('viewAny', AuditLog::class)) {
            $items[] = 'audit';
        }

        return [
            'pengurus' => $user->isPengurus(),
            'items' => $items,
        ];
    }
}
