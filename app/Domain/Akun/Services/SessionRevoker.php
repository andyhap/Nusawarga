<?php

namespace App\Domain\Akun\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SessionRevoker
{
    public function revokeAll(User $user): void
    {
        DB::table($this->sessionTable())
            ->where('user_id', $user->getKey())
            ->delete();
    }

    public function revokeOtherSessions(User $user, ?string $currentSessionId): void
    {
        $query = DB::table($this->sessionTable())
            ->where('user_id', $user->getKey());

        if ($currentSessionId !== null && $currentSessionId !== '') {
            $query->where('id', '!=', $currentSessionId);
        }

        $query->delete();
    }

    private function sessionTable(): string
    {
        $table = config('session.table', 'sessions');

        return is_string($table) && $table !== '' ? $table : 'sessions';
    }
}
