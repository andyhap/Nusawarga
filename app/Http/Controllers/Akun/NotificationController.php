<?php

namespace App\Http\Controllers\Akun;

use App\Domain\Notifikasi\Actions\MarkAllNotificationsAsRead;
use App\Domain\Notifikasi\Actions\MarkNotificationAsRead;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $filter = is_string($request->query('status')) ? trim($request->query('status')) : 'semua';

        if (! in_array($filter, ['semua', 'belum_dibaca'], true)) {
            $filter = 'semua';
        }

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $paginator = $user->notifications()
            ->when($filter === 'belum_dibaca', static function ($query): void {
                $query->whereNull('read_at');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $data = $paginator->getCollection()
            ->map(static function (DatabaseNotification $notification): array {
                /** @var array<string, mixed> $payload */
                $payload = $notification->data;

                return [
                    'id' => (string) $notification->id,
                    'kind' => is_string($payload['kind'] ?? null) ? $payload['kind'] : 'general',
                    'title' => is_string($payload['title'] ?? null) ? $payload['title'] : 'Notifikasi',
                    'body' => is_string($payload['body'] ?? null) ? $payload['body'] : '',
                    'url' => is_string($payload['url'] ?? null) ? $payload['url'] : null,
                    'related_type' => is_string($payload['related_type'] ?? null) ? $payload['related_type'] : null,
                    'related_public_id' => is_string($payload['related_public_id'] ?? null) ? $payload['related_public_id'] : null,
                    'status' => is_string($payload['status'] ?? null) ? $payload['status'] : null,
                    'is_read' => $notification->read_at !== null,
                    'read_at' => $notification->read_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'created_at' => $notification->created_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
                ];
            })
            ->values()
            ->all();

        $unreadCount = $user->unreadNotifications()->count();

        return Inertia::render('Akun/Notifikasi', [
            'notifications' => [
                'data' => $data,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
                'links' => [
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => [
                'status' => $filter,
            ],
            'unread_count' => $unreadCount,
            'can' => [
                'mark_all_read' => $unreadCount > 0,
            ],
        ]);
    }

    public function markRead(
        Request $request,
        string $notification,
        MarkNotificationAsRead $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user, $notification);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(
        Request $request,
        MarkAllNotificationsAsRead $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
