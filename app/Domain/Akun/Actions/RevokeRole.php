<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevokeRole
{
    public function __construct(
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $target, Role $role, User $actor): User
    {
        if (! in_array($role, [Role::Sekretaris, Role::Bendahara], true)) {
            throw ValidationException::withMessages([
                'roles' => 'Hanya peran Sekretaris atau Bendahara yang dapat dicabut lewat menu ini.',
            ]);
        }

        return DB::transaction(function () use ($target, $role, $actor): User {
            $target->load('userRoles');
            $beforeRoles = $target->roleValues();

            if (! in_array($role->value, $beforeRoles, true)) {
                return $target;
            }

            UserRole::query()
                ->where('user_id', $target->getKey())
                ->where('role', $role->value)
                ->delete();

            $this->sessionRevoker->revokeAll($target);

            $target->load('userRoles');
            $afterRoles = $target->roleValues();

            $this->auditLogger->log(
                action: 'role.revoked',
                subject: $target,
                before: [
                    'roles' => $beforeRoles,
                ],
                after: [
                    'roles' => $afterRoles,
                    'role' => $role->value,
                ],
                actor: $actor,
            );

            return $target->refresh();
        });
    }
}
