<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

final class ChangeOwnPassword
{
    public function __construct(
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $user, string $newPassword, ?string $currentSessionId = null): User
    {
        DB::transaction(function () use ($user, $newPassword, $currentSessionId): void {
            $wasRequired = $user->must_change_password;

            $user->forceFill([
                'password' => $newPassword,
                'must_change_password' => false,
                'password_changed_at' => Date::now(),
            ])->save();

            $this->sessionRevoker->revokeOtherSessions($user, $currentSessionId);

            $this->auditLogger->log(
                action: 'account.password_changed',
                subject: $user,
                before: [
                    'must_change_password' => $wasRequired,
                ],
                after: [
                    'must_change_password' => false,
                ],
                actor: $user,
            );
        });

        if (Auth::guard('web')->id() === $user->getKey()) {
            Auth::guard('web')->logoutOtherDevices($newPassword);
        }

        return $user->refresh();
    }
}
