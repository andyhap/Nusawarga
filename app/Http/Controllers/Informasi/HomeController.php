<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Informasi\Models\Announcement;
use App\Domain\Informasi\Models\Event;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const string DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $now = Date::now();

        $perPage = min(max((int) $request->integer('per_page', 10), 1), 50);

        $paginator = Announcement::query()
            ->active($now)
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $announcementsData = $paginator->getCollection()
            ->map(static function (Announcement $announcement): array {
                $plain = self::plainExcerptSource($announcement->body_html);

                return [
                    'public_id' => $announcement->public_id,
                    'title' => $announcement->title,
                    'excerpt' => Str::limit($plain, 180),
                    'image_url' => $announcement->imageUrl(),
                    'is_pinned' => $announcement->is_pinned,
                    'published_at' => $announcement->published_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'expires_at' => $announcement->expires_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        $upcomingEventsQuery = Event::query()
            ->where('ends_at', '>=', $now)
            ->orderBy('starts_at')
            ->orderBy('id');

        $upcomingEventsCount = (clone $upcomingEventsQuery)->count();

        $upcomingEvents = (clone $upcomingEventsQuery)
            ->limit(3)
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

        $documentAttentionCount = 0;

        if ($viewer->household_id !== null) {
            $documentAttentionCount = DocumentRequest::query()
                ->where('household_id', $viewer->household_id)
                ->whereIn('status', [
                    DocumentRequestStatus::PerluPerbaikan->value,
                    DocumentRequestStatus::SiapDiambil->value,
                ])
                ->count();
        }

        return Inertia::render('Beranda', [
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
            'upcoming_events' => $upcomingEvents,
            'summary' => [
                'document_attention_count' => $documentAttentionCount,
                'upcoming_events_count' => $upcomingEventsCount,
            ],
        ]);
    }

    /**
     * Teks polos dari isi HTML: tag blok dan <br> diberi spasi agar kata dari paragraf
     * atau butir daftar yang berdampingan tidak menyatu, lalu entitas HTML didekode.
     */
    private static function plainExcerptSource(string $html): string
    {
        $spaced = preg_replace('#<(br|/p|/li|/h[1-6]|/div|/blockquote|/tr|/td|/th)\b[^>]*>#i', '$0 ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
