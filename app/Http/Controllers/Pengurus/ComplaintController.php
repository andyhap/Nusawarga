<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Pengaduan\Actions\CreateComplaint;
use App\Domain\Pengaduan\Actions\ToggleComplaintVisibility;
use App\Domain\Pengaduan\Actions\UpdateComplaintStatus;
use App\Domain\Pengaduan\Enums\ComplaintCategory;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Models\ComplaintPhoto;
use App\Domain\Pengaduan\Models\ComplaintUpdate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\ToggleComplaintPublicRequest;
use App\Http\Requests\Pengurus\UpdateComplaintStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAnyPengurus', Complaint::class);

        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $statusFilter = $request->query('status');
        $selectedStatus = is_string($statusFilter) && in_array($statusFilter, ComplaintStatus::values(), true)
            ? $statusFilter
            : 'semua';

        $categoryFilter = $request->query('category');
        $selectedCategory = is_string($categoryFilter) && in_array($categoryFilter, ComplaintCategory::values(), true)
            ? $categoryFilter
            : 'semua';

        $visibilityFilter = $request->query('visibility');
        $selectedVisibility = is_string($visibilityFilter) && in_array($visibilityFilter, ['publik', 'privat'], true)
            ? $visibilityFilter
            : 'semua';

        $query = Complaint::query()
            ->with([
                'household',
                'reporter.household.headOfFamily',
                'reportPhotos',
                'updates.photo',
                'updates.actor.userRoles',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($selectedStatus !== 'semua') {
            $query->where('status', $selectedStatus);
        }

        if ($selectedCategory !== 'semua') {
            $query->where('category', $selectedCategory);
        }

        if ($selectedVisibility === 'publik') {
            $query->where('is_public', true);
        } elseif ($selectedVisibility === 'privat') {
            $query->where('is_public', false);
        }

        $paginator = $query->paginate(20)->withQueryString();

        return Inertia::render('Pengurus/Pengaduan/Index', [
            'complaints' => [
                'data' => $paginator->getCollection()->map(static function (Complaint $complaint) use ($actor, $timezone): array {
                    $allowedNext = $complaint->status->allowedTransitionValues();

                    return [
                        'public_id' => $complaint->public_id,
                        'category' => $complaint->category->value,
                        'title' => $complaint->title,
                        'description' => $complaint->description,
                        'location' => $complaint->location,
                        'status' => $complaint->status->value,
                        'is_public' => $complaint->is_public,
                        'reporter' => [
                            'display_name' => $complaint->reporter->displayName(),
                            'household_public_id' => $complaint->household->public_id,
                            'household_address' => $complaint->household->address,
                        ],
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
                            'actor_name' => $update->actor->displayName(),
                            'actor_label' => $update->actor->isKetua() ? 'Ketua RT' : ($update->actor->isSekretaris() ? 'Sekretaris' : 'Pengurus'),
                            'photo' => $update->photo !== null ? [
                                'public_id' => $update->photo->public_id,
                                'url' => $update->photo->url(),
                                'original_name' => $update->photo->original_name,
                                'width' => $update->photo->width,
                                'height' => $update->photo->height,
                            ] : null,
                            'created_at' => $update->created_at?->setTimezone($timezone)->toIso8601String(),
                        ])->values()->all(),
                        'allowed_next_statuses' => $allowedNext,
                        'created_at' => $complaint->created_at?->setTimezone($timezone)->toIso8601String(),
                        'updated_at' => $complaint->updated_at?->setTimezone($timezone)->toIso8601String(),
                        'can' => [
                            'update_status' => $allowedNext !== [] && $actor->can('updateStatus', $complaint),
                            'toggle_public' => $actor->can('togglePublic', $complaint),
                        ],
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
                'max_files' => 1,
                'max_kb' => (int) (CreateComplaint::MAX_PHOTO_BYTES / 1024),
                'mimes' => CreateComplaint::ALLOWED_PHOTO_MIMES,
            ],
            'filters' => [
                'status' => $selectedStatus,
                'category' => $selectedCategory,
                'visibility' => $selectedVisibility,
            ],
        ]);
    }

    public function updateStatus(
        UpdateComplaintStatusRequest $request,
        Complaint $complaint,
        UpdateComplaintStatus $action,
    ): RedirectResponse {
        Gate::authorize('updateStatus', $complaint);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $photo = $request->file('photo');
        $uploadedPhoto = $photo instanceof UploadedFile ? $photo : null;

        $update = $action->execute(
            complaint: $complaint,
            toStatus: ComplaintStatus::from((string) $validated['status']),
            response: (string) $validated['response'],
            actor: $actor,
            photo: $uploadedPhoto,
        );

        return redirect()
            ->route('pengurus.pengaduan.index')
            ->with('success', "Status pengaduan diperbarui menjadi {$update->to_status->label()}.");
    }

    public function togglePublic(
        ToggleComplaintPublicRequest $request,
        Complaint $complaint,
        ToggleComplaintVisibility $action,
    ): RedirectResponse {
        Gate::authorize('togglePublic', $complaint);

        /** @var User $actor */
        $actor = $request->user();
        $isPublic = (bool) $request->validated('is_public');

        $updated = $action->execute($complaint, $isPublic, $actor);

        return redirect()
            ->route('pengurus.pengaduan.index')
            ->with(
                'success',
                $updated->is_public
                    ? 'Pengaduan ditandai publik (identitas pelapor disembunyikan dari warga lain).'
                    : 'Pengaduan dikembalikan menjadi privat.',
            );
    }
}
