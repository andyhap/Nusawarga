<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Informasi\Actions\CreateEvent;
use App\Domain\Informasi\Actions\DeleteEvent;
use App\Domain\Informasi\Actions\UpdateEvent;
use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventRsvp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreEventRequest;
use App\Http\Requests\Pengurus\UpdateEventRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    private const string DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        Gate::authorize('manage', Event::class);

        $now = Date::now();
        $scope = (string) $request->query('scope', 'semua');
        if (! in_array($scope, ['semua', 'mendatang', 'selesai'], true)) {
            $scope = 'semua';
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $query = Event::query()
            ->withCount([
                'rsvps as attending_households_count' => static fn ($q) => $q->where('attending', true),
                'rsvps as not_attending_households_count' => static fn ($q) => $q->where('attending', false),
            ])
            ->withSum(
                ['rsvps as total_headcount' => static fn ($q) => $q->where('attending', true)],
                'headcount',
            );

        if ($scope === 'mendatang') {
            $query->where('ends_at', '>=', $now)->orderBy('starts_at')->orderBy('id');
        } elseif ($scope === 'selesai') {
            $query->where('ends_at', '<', $now)->orderByDesc('starts_at')->orderByDesc('id');
        } else {
            $query->orderByDesc('starts_at')->orderByDesc('id');
        }

        $paginator = $query->paginate($perPage)->withQueryString();
        $canManage = $viewer->can('manage', Event::class);

        $eventsData = $paginator->getCollection()
            ->map(static fn (Event $event): array => [
                'public_id' => $event->public_id,
                'title' => $event->title,
                'description' => $event->description,
                'location' => $event->location,
                'starts_at' => $event->starts_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'ends_at' => $event->ends_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'has_started' => $event->hasStarted($now),
                'has_ended' => $event->hasEnded($now),
                'attending_households_count' => (int) ($event->getAttribute('attending_households_count') ?? 0),
                'not_attending_households_count' => (int) ($event->getAttribute('not_attending_households_count') ?? 0),
                'total_headcount' => (int) ($event->getAttribute('total_headcount') ?? 0),
                'can' => [
                    'update' => $canManage,
                    'delete' => $canManage,
                    'view_recap' => $canManage,
                ],
            ])
            ->values()
            ->all();

        return Inertia::render('Pengurus/Informasi/Kegiatan', [
            'events' => [
                'data' => $eventsData,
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
                'scope' => $scope,
            ],
            'can' => [
                'create' => $viewer->can('create', Event::class),
            ],
        ]);
    }

    public function store(StoreEventRequest $request, CreateEvent $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute([
            'title' => $request->string('title')->toString(),
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
            'location' => $request->string('location')->toString(),
            'starts_at' => $request->string('starts_at')->toString(),
            'ends_at' => $request->string('ends_at')->toString(),
        ], $actor);

        return to_route('pengurus.kegiatan.index')
            ->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute($event, [
            'title' => $request->string('title')->toString(),
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
            'location' => $request->string('location')->toString(),
            'starts_at' => $request->string('starts_at')->toString(),
            'ends_at' => $request->string('ends_at')->toString(),
        ], $actor);

        return to_route('pengurus.kegiatan.index')
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Request $request, Event $event, DeleteEvent $action): RedirectResponse
    {
        Gate::authorize('delete', $event);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($event, $actor);

        return to_route('pengurus.kegiatan.index')
            ->with('success', 'Kegiatan berhasil dihapus.');
    }

    public function recap(Request $request, Event $event): Response
    {
        Gate::authorize('viewRecap', $event);

        $now = Date::now();

        $rsvps = EventRsvp::query()
            ->where('event_id', $event->id)
            ->with(['household:id,public_id,address,kk_number_last4', 'household.headOfFamily:id,household_id,full_name'])
            ->orderByDesc('attending')
            ->orderByDesc('updated_at')
            ->get();

        $attendingHouseholds = $rsvps->where('attending', true)->count();
        $notAttendingHouseholds = $rsvps->where('attending', false)->count();
        $totalHeadcount = (int) $rsvps->where('attending', true)->sum('headcount');

        $rows = $rsvps
            ->map(static fn (EventRsvp $rsvp): array => [
                'household_public_id' => $rsvp->household->public_id,
                'head_name' => $rsvp->household->headOfFamily->full_name ?? '-',
                'address' => $rsvp->household->address,
                'attending' => $rsvp->attending,
                'headcount' => $rsvp->headcount,
                'updated_at' => $rsvp->updated_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Pengurus/Informasi/KegiatanKehadiran', [
            'event' => [
                'public_id' => $event->public_id,
                'title' => $event->title,
                'location' => $event->location,
                'starts_at' => $event->starts_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'ends_at' => $event->ends_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'has_started' => $event->hasStarted($now),
                'has_ended' => $event->hasEnded($now),
            ],
            'summary' => [
                'attending_households' => $attendingHouseholds,
                'not_attending_households' => $notAttendingHouseholds,
                'total_headcount' => $totalHeadcount,
                'total_responses' => $rsvps->count(),
            ],
            'rsvps' => $rows,
        ]);
    }
}
