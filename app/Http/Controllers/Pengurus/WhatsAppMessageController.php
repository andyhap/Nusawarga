<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Notifikasi\Actions\ResendWhatsAppMessage;
use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppMessageController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', WhatsAppMessage::class);

        /** @var User $viewer */
        $viewer = $request->user();

        $statusFilter = is_string($request->query('status')) ? trim($request->query('status')) : 'semua';
        $allowedStatuses = array_merge(['semua'], WhatsAppMessageStatus::values());

        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'semua';
        }

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $paginator = WhatsAppMessage::query()
            ->with([
                'household:id,public_id,address',
                'household.headOfFamily:id,household_id,full_name',
                'related',
                'resentFrom:id,public_id',
            ])
            ->when($statusFilter !== 'semua', static function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $countsRaw = WhatsAppMessage::query()
            ->selectRaw('status, COUNT(*) AS aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status')
            ->all();

        $statusCounts = [
            'queued' => (int) ($countsRaw[WhatsAppMessageStatus::Queued->value] ?? 0),
            'sent' => (int) ($countsRaw[WhatsAppMessageStatus::Sent->value] ?? 0),
            'failed' => (int) ($countsRaw[WhatsAppMessageStatus::Failed->value] ?? 0),
        ];

        $data = $paginator->getCollection()
            ->map(static function (WhatsAppMessage $message) use ($viewer): array {
                $relatedUrl = null;
                $relatedPublicId = null;

                if ($message->related instanceof DocumentRequest) {
                    $relatedPublicId = $message->related->public_id;
                    $relatedUrl = route('pengurus.dokumen.show', [
                        'documentRequest' => $message->related->public_id,
                    ], false);
                }

                return [
                    'public_id' => $message->public_id,
                    'household_public_id' => $message->household->public_id,
                    'household_label' => $message->household->headOfFamily->full_name ?? $message->household->address,
                    'to_number' => $message->to_number,
                    'template_key' => $message->template_key,
                    'body' => $message->body,
                    'status' => $message->status->value,
                    'attempts' => $message->attempts,
                    'provider' => $message->provider,
                    'provider_message_id' => $message->provider_message_id,
                    'last_error' => $message->last_error,
                    'sent_at' => $message->sent_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                    'created_at' => $message->created_at?->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String() ?? '',
                    'resent_from_public_id' => $message->resentFrom?->public_id,
                    'related_public_id' => $relatedPublicId,
                    'related_url' => $relatedUrl,
                    'can' => [
                        'resend' => $viewer->can('resend', $message),
                    ],
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Pengurus/WhatsApp/Index', [
            'messages' => [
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
                'status' => $statusFilter,
            ],
            'status_counts' => $statusCounts,
        ]);
    }

    public function resend(
        Request $request,
        WhatsAppMessage $whatsappMessage,
        ResendWhatsAppMessage $action,
    ): RedirectResponse {
        Gate::authorize('resend', $whatsappMessage);

        /** @var User $actor */
        $actor = $request->user();

        $resent = $action->handle($actor, $whatsappMessage);

        if ($resent->status === WhatsAppMessageStatus::Failed) {
            return back()->with('error', 'Pesan tidak dapat dikirim ulang: '.($resent->last_error ?? 'nomor WA tidak valid.'));
        }

        return back()->with('success', 'Pesan WhatsApp dijadwalkan untuk dikirim ulang.');
    }
}
