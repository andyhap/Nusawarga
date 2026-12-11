<?php

namespace App\Policies;

use App\Domain\Shared\Audit\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isKetua();
    }

    public function view(User $actor, AuditLog $auditLog): bool
    {
        return $actor->isKetua();
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }
}
