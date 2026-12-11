<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Models\User;

class WhatsAppMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function resend(User $user, WhatsAppMessage $message): bool
    {
        return $user->hasAnyRole([Role::Sekretaris, Role::Ketua])
            && $message->status === WhatsAppMessageStatus::Failed;
    }
}
