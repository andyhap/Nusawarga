<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Akun\Services\TemporaryPasswordGenerator;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ResetAccountPassword
{
    public function __construct(
        private readonly TemporaryPasswordGenerator $passwordGenerator,
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $target, User $actor): string
    {
        $temporaryPassword = $this->passwordGenerator->generate();

        DB::transaction(function () use ($target, $actor, $temporaryPassword): void {
            $before = [
                'must_change_password' => $target->must_change_password,
            ];

            $target->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'password_changed_at' => null,
            ])->save();

            $this->sessionRevoker->revokeAll($target);

            $this->auditLogger->log(
                action: 'account.password_reset',
                subject: $target,
                before: $before,
                after: [
                    'must_change_password' => true,
                ],
                actor: $actor,
            );
        });

        return $temporaryPassword;
    }
}
