<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Akun\Services\TemporaryPasswordGenerator;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateAccount
{
    public function __construct(
        private readonly TemporaryPasswordGenerator $passwordGenerator,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        string $username,
        ?int $householdId = null,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): CreatedAccount {
        $normalizedUsername = Str::lower(trim($username));
        $temporaryPassword = $this->passwordGenerator->generate();

        $user = DB::transaction(function () use ($normalizedUsername, $householdId, $temporaryPassword, $actor, $actorLabel): User {
            $user = User::query()->create([
                'username' => $normalizedUsername,
                'household_id' => $householdId,
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'is_active' => true,
                'password_changed_at' => null,
            ]);

            UserRole::query()->create([
                'user_id' => $user->getKey(),
                'role' => Role::Warga,
                'assigned_by' => $actor?->getKey(),
                'assigned_at' => Date::now(),
            ]);

            $user->load('userRoles');

            $this->auditLogger->log(
                action: 'account.created',
                subject: $user,
                after: [
                    'public_id' => $user->public_id,
                    'username' => $user->username,
                    'household_id' => $user->household_id,
                    'is_active' => $user->is_active,
                    'roles' => $user->roleValues(),
                ],
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return $user;
        });

        return new CreatedAccount($user, $temporaryPassword);
    }
}
