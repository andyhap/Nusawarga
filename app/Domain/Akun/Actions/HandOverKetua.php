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

final class HandOverKetua
{
    public function __construct(
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        User $newKetua,
        ?User $actor = null,
        ?string $actorLabel = null,
    ): User {
        if (! $newKetua->is_active) {
            throw ValidationException::withMessages([
                'target_user_public_id' => 'Akun tujuan harus aktif untuk menerima peran Ketua RT.',
            ]);
        }

        if ($actor !== null && $actor->is($newKetua)) {
            throw ValidationException::withMessages([
                'target_user_public_id' => 'Akun tujuan sudah memegang peran Ketua RT.',
            ]);
        }

        return DB::transaction(function () use ($newKetua, $actor, $actorLabel): User {
            $previousKetuaRoles = UserRole::query()
                ->where('role', Role::Ketua->value)
                ->lockForUpdate()
                ->get();

            $previousKetuaUsers = $previousKetuaRoles->isNotEmpty()
                ? User::query()
                    ->whereIn('id', $previousKetuaRoles->pluck('user_id'))
                    ->get()
                : collect();

            $alreadyKetua = $previousKetuaRoles->contains('user_id', $newKetua->getKey());

            if ($alreadyKetua) {
                throw ValidationException::withMessages([
                    'target_user_public_id' => 'Akun tujuan sudah memegang peran Ketua RT.',
                ]);
            }

            if ($previousKetuaRoles->isNotEmpty()) {
                UserRole::query()
                    ->where('role', Role::Ketua->value)
                    ->delete();
            }

            UserRole::query()->create([
                'user_id' => $newKetua->getKey(),
                'role' => Role::Ketua,
                'assigned_by' => $actor?->getKey(),
                'assigned_at' => Date::now(),
            ]);

            $newKetua->forceFill([
                'must_change_password' => true,
            ])->save();

            foreach ($previousKetuaUsers as $previousKetua) {
                $this->sessionRevoker->revokeAll($previousKetua);
            }

            $this->sessionRevoker->revokeAll($newKetua);

            $previousSummary = $previousKetuaUsers->first();

            $this->auditLogger->log(
                action: 'role.ketua_handed_over',
                subject: $newKetua,
                before: $previousSummary instanceof User ? [
                    'ketua_public_id' => $previousSummary->public_id,
                    'ketua_username' => $previousSummary->username,
                ] : null,
                after: [
                    'ketua_public_id' => $newKetua->public_id,
                    'ketua_username' => $newKetua->username,
                    'must_change_password' => true,
                ],
                actor: $actor,
                actorLabel: $actorLabel,
            );

            return $newKetua->refresh()->load('userRoles');
        });
    }
}
