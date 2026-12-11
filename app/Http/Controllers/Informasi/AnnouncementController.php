<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Informasi\Models\Announcement;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    private const string DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function show(Request $request, Announcement $announcement): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();

        if (! $viewer->can('view', $announcement)) {
            abort(404);
        }

        return Inertia::render('Pengumuman/Show', [
            'announcement' => [
                'public_id' => $announcement->public_id,
                'title' => $announcement->title,
                'body_html' => $announcement->body_html,
                'image_url' => $announcement->imageUrl(),
                'is_pinned' => $announcement->is_pinned,
                'status' => $announcement->statusKey(),
                'published_at' => $announcement->published_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'expires_at' => $announcement->expires_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            ],
            'can' => [
                'manage' => $viewer->can('update', $announcement),
            ],
        ]);
    }
}
