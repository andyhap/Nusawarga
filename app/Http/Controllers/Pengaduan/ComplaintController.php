<?php

namespace App\Http\Controllers\Pengaduan;

use App\Domain\Pengaduan\Actions\CreateComplaint;
use App\Domain\Pengaduan\Enums\ComplaintCategory;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Models\ComplaintPhoto;
use App\Domain\Pengaduan\Models\ComplaintUpdate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaduan\StoreComplaintRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $tab = $request->query('tab') === 'publik' ? 'publik' : 'saya';

        $statusFilter = $request->query('status');
        $selectedStatus = is_string($statusFilter) && in_array($statusFilter, ComplaintStatus::values(), true)
            ? $statusFilter
            : 'semua';

        $categoryFilter = $request->query('category');
        $selectedCategory = is_string($categoryFilter) && in_array($categoryFilter, ComplaintCategory::values(), true)
            ? $categoryFilter
            : 'semua';

        $query = Complaint::query()
            ->withCount(['reportPhotos', 'updates'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($tab === 'publik') {
            $query->where('is_public', true);
        } elseif ($actor->household_id !== null) {
            $query->where('household_id', $actor->household_id);
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($selectedStatus !== 'semua') {
            $query->where('status', $selectedStatus);
        }

        if ($selectedCategory !== 'semua') {
            $query->where('category', $selectedCategory);
        }

        $paginator = $query->paginate(20)->withQueryString();

        return Inertia::render('Pengaduan/Index', [
            'complaints' => [
                'data' => $paginator->getCollection()->map(static function (Complaint $complaint) use ($actor, $timezone): array {
                    return [
                        'public_id' => $complaint->public_id,
                        'category' => $complaint->category->value,
                        'title' => $complaint->title,
                        'location' => $complaint->location,
                        'status' => $complaint->status->value,
                        'is_public' => $complaint->is_public,
                        'is_mine' => $actor->household_id !== null && $complaint->household_id === $actor->household_id,
                        'photos_count' => (int) ($complaint->report_photos_count ?? 0),
                        'updates_count' => (int) ($complaint->updates_count ?? 0),
                        'created_at' => $complaint->created_at?->setTimezone($timezone)->toIso8601String(),
                        'updated_at' => $complaint->updated_at?->setTimezone($timezone)->toIso8601String(),
                    ];
                })->values()->all(),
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
            'categories' => ComplaintCategory::values(),
            'statuses' => ComplaintStatus::values(),
            'upload_rules' => [
                'max_files' => CreateComplaint::MAX_REPORT_PHOTOS,
                'max_kb' => (int) (CreateComplaint::MAX_PHOTO_BYTES / 1024),
                'mimes' => CreateComplaint::ALLOWED_PHOTO_MIMES,
            ],
            'filters' => [
                'tab' => $tab,
                'status' => $selectedStatus,
                'category' => $selectedCategory,
            ],
            'can' => [
                'create' => $actor->can('create', Complaint::class),
            ],
        ]);
    }

    public function store(StoreComplaintRequest $request, CreateComplaint $action): RedirectResponse
    {
        Gate::authorize('create', Complaint::class);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $rawPhotos = $request->file('photos', []);
        $photos = is_array($rawPhotos) ? array_values($rawPhotos) : [$rawPhotos];

        $complaint = $action->execute(
            actor: $actor,
            category: ComplaintCategory::from((string) $validated['category']),
            title: (string) $validated['title'],
            description: (string) $validated['description'],
            location: (string) $validated['location'],
            photos: $photos,
        );

        return redirect()
            ->route('pengaduan.show', ['complaint' => $complaint->public_id])
            ->with('success', 'Pengaduan berhasil dikirim dan diterima pengurus.');
    }

    public function show(Request $request, Complaint $complaint): Response
    {
        Gate::authorize('view', $complaint);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $complaint->load([
            'reportPhotos',
            'updates.photo',
            'updates.actor.userRoles',
        ]);

        return Inertia::render('Pengaduan/Show', [
            'complaint' => [
                'public_id' => $complaint->public_id,
                'category' => $complaint->category->value,
                'title' => $complaint->title,
                'description' => $complaint->description,
                'location' => $complaint->location,
                'status' => $complaint->status->value,
                'is_public' => $complaint->is_public,
                'is_mine' => $actor->household_id !== null && $complaint->household_id === $actor->household_id,
                'created_at' => $complaint->created_at?->setTimezone($timezone)->toIso8601String(),
                'updated_at' => $complaint->updated_at?->setTimezone($timezone)->toIso8601String(),
                'photos' => $complaint->reportPhotos->map(static fn (ComplaintPhoto $photo): array => [
                    'public_id' => $photo->public_id,
                    'url' => $photo->url(),
                    'original_name' => $photo->original_name,
                    'width' => $photo->width,
                    'height' => $photo->height,
                ])->values()->all(),
                'updates' => $complaint->updates->map(static fn (ComplaintUpdate $update): array => [
                    'public_id' => $update->public_id,
                    'from_status' => $update->from_status->value,
                    'to_status' => $update->to_status->value,
                    'response' => $update->response,
                    'actor_label' => self::actorRoleLabel($update->actor),
                    'photo' => $update->photo !== null ? [
                        'public_id' => $update->photo->public_id,
                        'url' => $update->photo->url(),
                        'original_name' => $update->photo->original_name,
                        'width' => $update->photo->width,
                        'height' => $update->photo->height,
                    ] : null,
                    'created_at' => $update->created_at?->setTimezone($timezone)->toIso8601String(),
                ])->values()->all(),
            ],
        ]);
    }

    private static function actorRoleLabel(User $actor): string
    {
        if ($actor->isKetua()) {
            return 'Ketua RT';
        }

        if ($actor->isSekretaris()) {
            return 'Sekretaris';
        }

        return 'Pengurus';
    }
}
