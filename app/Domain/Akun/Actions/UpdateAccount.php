<?php

namespace App\Domain\Akun\Actions;

use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class UpdateAccount
{
    public function __construct(
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{username?: string, is_active?: bool}  $attributes
     */
    public function handle(User $target, array $attributes, User $actor): User
    {
        $newUsername = array_key_exists('username', $attributes)
            ? Str::lower(trim($attributes['username']))
            : $target->username;

        $newIsActive = array_key_exists('is_active', $attributes)
            ? $attributes['is_active']
            : $target->is_active;

        if (! $newIsActive && $target->isKetua()) {
            throw ValidationException::withMessages([
                'is_active' => 'Akun Ketua RT aktif tidak dapat dinonaktifkan.',
            ]);
        }

        return DB::transaction(function () use ($target, $newUsername, $newIsActive, $actor): User {
            $before = [
                'username' => $target->username,
                'is_active' => $target->is_active,
            ];

            $wasActive = $target->is_active;

            $target->forceFill([
                'username' => $newUsername,
                'is_active' => $newIsActive,
            ])->save();

            if ($wasActive && ! $newIsActive) {
                $this->sessionRevoker->revokeAll($target);
            }

            $after = [
                'username' => $target->username,
                'is_active' => $target->is_active,
            ];

            if ($before !== $after) {
                $action = match (true) {
                    $wasActive && ! $newIsActive => 'account.deactivated',
                    ! $wasActive && $newIsActive => 'account.activated',
                    default => 'account.updated',
                };

                $this->auditLogger->log(
                    action: $action,
                    subject: $target,
                    before: $before,
                    after: $after,
                    actor: $actor,
                );
            }

            return $target->refresh();
        });
    }
}
