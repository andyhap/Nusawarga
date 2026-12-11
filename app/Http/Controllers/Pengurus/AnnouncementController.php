<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Informasi\Actions\CreateAnnouncement;
use App\Domain\Informasi\Actions\DeleteAnnouncement;
use App\Domain\Informasi\Actions\UpdateAnnouncement;
use App\Domain\Informasi\Models\Announcement;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreAnnouncementRequest;
use App\Http\Requests\Pengurus\UpdateAnnouncementRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    private const string DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        Gate::authorize('manage', Announcement::class);

        $now = Date::now();
        $statusFilter = (string) $request->query('status', 'semua');
        if (! in_array($statusFilter, ['semua', 'aktif', 'terjadwal', 'kedaluwarsa'], true)) {
            $statusFilter = 'semua';
        }

        $search = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $query = Announcement::query()
            ->with('creator:id,username,household_id')
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($statusFilter === 'aktif') {
            $query->active($now);
        } elseif ($statusFilter === 'terjadwal') {
            $query->where('published_at', '>', $now);
        } elseif ($statusFilter === 'kedaluwarsa') {
            $query->whereNotNull('expires_at')->where('expires_at', '<=', $now);
        }

        if ($search !== '') {
            $query->where('title', 'ilike', '%'.$search.'%');
        }

        $paginator = $query->paginate($perPage)->withQueryString();
        $canManage = $viewer->can('manage', Announcement::class);

        $announcementsData = $paginator->getCollection()
            ->map(static fn (Announcement $announcement): array => [
                'public_id' => $announcement->public_id,
                'title' => $announcement->title,
                'body_html' => $announcement->body_html,
                'image_url' => $announcement->imageUrl(),
                'is_pinned' => $announcement->is_pinned,
                'status' => $announcement->statusKey($now),
                'published_at' => $announcement->published_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'expires_at' => $announcement->expires_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'created_by_name' => $announcement->creator?->displayName() ?? '-',
                'updated_at' => $announcement->updated_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'can' => [
                    'update' => $canManage,
                    'delete' => $canManage,
                ],
            ])
            ->values()
            ->all();

        $uploadOptions = PrivateFileUploadOptions::announcementImage();

        return Inertia::render('Pengurus/Informasi/Pengumuman', [
            'announcements' => [
                'data' => $announcementsData,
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
                'status' => $statusFilter,
                'q' => $search,
            ],
            'upload_rules' => [
                'max_files' => 1,
                'max_kb' => (int) ($uploadOptions->maxBytes / 1024),
                'mimes' => $uploadOptions->allowedMimes,
            ],
            'can' => [
                'create' => $viewer->can('create', Announcement::class),
            ],
        ]);
    }

    public function store(StoreAnnouncementRequest $request, CreateAnnouncement $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute([
            'title' => $request->string('title')->toString(),
            'body_html' => $request->string('body_html')->toString(),
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => $request->filled('published_at') ? $request->string('published_at')->toString() : null,
            'expires_at' => $request->filled('expires_at') ? $request->string('expires_at')->toString() : null,
        ], $request->file('image'), $actor);

        return to_route('pengurus.pengumuman.index')
            ->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement, UpdateAnnouncement $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $payload = [
            'title' => $request->string('title')->toString(),
            'body_html' => $request->string('body_html')->toString(),
            'is_pinned' => $request->boolean('is_pinned', $announcement->is_pinned),
            'published_at' => $request->filled('published_at') ? $request->string('published_at')->toString() : null,
            'remove_image' => $request->boolean('remove_image'),
        ];

        if ($request->exists('expires_at')) {
            $payload['expires_at'] = $request->filled('expires_at') ? $request->string('expires_at')->toString() : null;
        }

        $action->execute($announcement, $payload, $request->file('image'), $actor);

        return to_route('pengurus.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement, DeleteAnnouncement $action): RedirectResponse
    {
        Gate::authorize('delete', $announcement);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($announcement, $actor);

        return to_route('pengurus.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}
