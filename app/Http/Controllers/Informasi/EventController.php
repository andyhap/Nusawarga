<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Informasi\Actions\UpsertEventDocumentation;
use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventDocumentationPhoto;
use App\Domain\Informasi\Models\EventRsvp;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Resident;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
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
        Gate::authorize('viewAny', Event::class);

        $now = Date::now();
        $nowMakassar = $now->setTimezone(self::DISPLAY_TIMEZONE);

        $monthParam = trim((string) $request->query('month', ''));
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) === 1) {
            $monthStart = CarbonImmutable::createFromFormat('Y-m-d', $monthParam.'-01', self::DISPLAY_TIMEZONE)->startOfDay();
        } else {
            $monthStart = $nowMakassar->startOfMonth();
        }
        $monthEnd = $monthStart->endOfMonth();
        $monthValue = $monthStart->format('Y-m');

        $scope = (string) $request->query('scope', 'mendatang');
        if (! in_array($scope, ['mendatang', 'selesai', 'semua'], true)) {
            $scope = 'mendatang';
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $listQuery = Event::query();

        if ($scope === 'mendatang') {
            $listQuery->where('ends_at', '>=', $now)->orderBy('starts_at')->orderBy('id');
        } elseif ($scope === 'selesai') {
            $listQuery->where('ends_at', '<', $now)->orderByDesc('starts_at')->orderByDesc('id');
        } else {
            $listQuery->orderByDesc('starts_at')->orderByDesc('id');
        }

        $paginator = $listQuery->paginate($perPage)->withQueryString();

        $eventIds = $paginator->getCollection()->pluck('id')->all();
        $rsvpsByEventId = [];

        if ($viewer->household_id !== null && $eventIds !== []) {
            $rsvpsByEventId = EventRsvp::query()
                ->where('household_id', $viewer->household_id)
                ->whereIn('event_id', $eventIds)
                ->get()
                ->keyBy('event_id')
                ->all();
        }

        $eventsData = $paginator->getCollection()
            ->map(static function (Event $event) use ($rsvpsByEventId, $now): array {
                /** @var EventRsvp|null $rsvp */
                $rsvp = $rsvpsByEventId[$event->id] ?? null;

                return [
                    'public_id' => $event->public_id,
                    'title' => $event->title,
                    'location' => $event->location,
                    'starts_at' => $event->starts_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'ends_at' => $event->ends_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'has_started' => $event->hasStarted($now),
                    'has_ended' => $event->hasEnded($now),
                    'my_rsvp' => $rsvp !== null ? [
                        'attending' => $rsvp->attending,
                        'headcount' => $rsvp->headcount,
                    ] : null,
                ];
            })
            ->values()
            ->all();

        $calendarEvents = Event::query()
            ->where('starts_at', '<=', $monthEnd->utc())
            ->where('ends_at', '>=', $monthStart->utc())
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get()
            ->map(static fn (Event $event): array => [
                'public_id' => $event->public_id,
                'title' => $event->title,
                'location' => $event->location,
                'starts_at' => $event->starts_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'ends_at' => $event->ends_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Kegiatan/Index', [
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
            'calendar_events' => $calendarEvents,
            'filters' => [
                'month' => $monthValue,
                'scope' => $scope,
            ],
        ]);
    }

    public function show(Request $request, Event $event): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        Gate::authorize('view', $event);

        $now = Date::now();
        $myRsvp = null;
        $maxHeadcount = 0;

        if ($viewer->household_id !== null) {
            $maxHeadcount = Resident::query()
                ->where('household_id', $viewer->household_id)
                ->where('status', ResidentStatus::Aktif->value)
                ->count();

            $rsvp = EventRsvp::query()
                ->where('event_id', $event->id)
                ->where('household_id', $viewer->household_id)
                ->first();

            if ($rsvp !== null) {
                $myRsvp = [
                    'attending' => $rsvp->attending,
                    'headcount' => $rsvp->headcount,
                    'updated_at' => $rsvp->updated_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                ];
            }
        }

        $hasStarted = $event->hasStarted($now);
        $hasEnded = $event->hasEnded($now);

        $event->loadMissing('documentation.photos');
        $documentation = $event->documentation;
        $documentationData = $documentation !== null ? [
            'public_id' => $documentation->public_id,
            'notes' => $documentation->notes,
            'updated_at' => $documentation->updated_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
            'photos' => $documentation->photos
                ->map(static fn (EventDocumentationPhoto $photo): array => [
                    'public_id' => $photo->public_id,
                    'url' => $photo->url(),
                    'original_name' => $photo->original_name,
                    'width' => $photo->width,
                    'height' => $photo->height,
                ])
                ->values()
                ->all(),
        ] : null;

        $uploadOptions = PrivateFileUploadOptions::eventPhoto();

        return Inertia::render('Kegiatan/Show', [
            'event' => [
                'public_id' => $event->public_id,
                'title' => $event->title,
                'description' => $event->description,
                'location' => $event->location,
                'starts_at' => $event->starts_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'ends_at' => $event->ends_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'has_started' => $hasStarted,
                'has_ended' => $hasEnded,
            ],
            'my_rsvp' => $myRsvp,
            'max_headcount' => $maxHeadcount,
            'documentation' => $documentationData,
            'upload_rules' => [
                'max_files' => UpsertEventDocumentation::MAX_PHOTOS,
                'max_kb' => (int) ($uploadOptions->maxBytes / 1024),
                'mimes' => $uploadOptions->allowedMimes,
            ],
            'can' => [
                'rsvp' => $viewer->can('rsvp', $event) && ! $hasStarted && $maxHeadcount > 0,
                'view_recap' => $viewer->can('viewRecap', $event),
                'manage_documentation' => $viewer->can('manageDocumentation', $event) && $hasEnded,
            ],
        ]);
    }
}
