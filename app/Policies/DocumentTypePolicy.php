<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Dokumen\Models\DocumentType;
use App\Models\User;

class DocumentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, DocumentType $documentType): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, DocumentType $documentType): bool
    {
        return $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }
}
