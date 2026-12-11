<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssignRole
{
    public function __construct(
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $target, Role $role, User $actor): User
    {
        if (! in_array($role, [Role::Sekretaris, Role::Bendahara], true)) {
            throw ValidationException::withMessages([
                'roles' => 'Hanya peran Sekretaris atau Bendahara yang dapat ditetapkan lewat menu ini.',
            ]);
        }

        if (! $target->is_active) {
            throw ValidationException::withMessages([
                'roles' => 'Akun nonaktif tidak dapat diberi peran pengurus.',
            ]);
        }

        return DB::transaction(function () use ($target, $role, $actor): User {
            $target->load('userRoles');
            $beforeRoles = $target->roleValues();

            if (in_array($role->value, $beforeRoles, true)) {
                return $target;
            }

            UserRole::query()->create([
                'user_id' => $target->getKey(),
                'role' => $role,
                'assigned_by' => $actor->getKey(),
                'assigned_at' => Date::now(),
            ]);

            $target->forceFill([
                'must_change_password' => true,
            ])->save();

            $this->sessionRevoker->revokeAll($target);

            $target->load('userRoles');
            $afterRoles = $target->roleValues();

            $this->auditLogger->log(
                action: 'role.assigned',
                subject: $target,
                before: [
                    'roles' => $beforeRoles,
                ],
                after: [
                    'roles' => $afterRoles,
                    'role' => $role->value,
                    'must_change_password' => true,
                ],
                actor: $actor,
            );

            return $target->refresh();
        });
    }
}
