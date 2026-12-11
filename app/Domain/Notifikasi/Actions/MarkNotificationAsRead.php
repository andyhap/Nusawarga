<?php

namespace App\Domain\Notifikasi\Actions;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class MarkNotificationAsRead
{
    public function handle(User $actor, string $notificationId): DatabaseNotification
    {
        /** @var DatabaseNotification|null $notification */
        $notification = $actor->notifications()->whereKey($notificationId)->first();

        if ($notification === null) {
            throw new NotFoundHttpException('Notifikasi tidak ditemukan.');
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return $notification;
    }
}
