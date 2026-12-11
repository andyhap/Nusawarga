<?php

namespace App\Domain\Notifikasi\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Date;

final class MarkAllNotificationsAsRead
{
    public function handle(User $actor): int
    {
        return $actor->unreadNotifications()->update([
            'read_at' => Date::now(),
        ]);
    }
}
