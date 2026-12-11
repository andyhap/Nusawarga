<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Shared\Audit\AuditLog;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        $dateFrom = $this->parseDateFilter($request->query('date_from'));
        $dateTo = $this->parseDateFilter($request->query('date_to'));
        $module = $this->parseModuleFilter($request->query('module'));
        $actor = is_string($request->query('actor'))
            ? mb_substr(trim($request->query('actor')), 0, 100)
            : '';

        $perPageQuery = $request->query('per_page');
        $perPage = is_numeric($perPageQuery)
            ? max(1, min(100, (int) $perPageQuery))
            : 20;

        $paginator = AuditLog::query()
            ->with('actor:id,public_id,username')
            ->when($dateFrom !== '', function ($query) use ($dateFrom): void {
                $start = CarbonImmutable::createFromFormat('Y-m-d', $dateFrom, self::DISPLAY_TIMEZONE);

                if ($start !== null) {
                    $query->where('occurred_at', '>=', $start->startOfDay());
                }
            })
            ->when($dateTo !== '', function ($query) use ($dateTo): void {
                $end = CarbonImmutable::createFromFormat('Y-m-d', $dateTo, self::DISPLAY_TIMEZONE);

                if ($end !== null) {
                    $query->where('occurred_at', '<=', $end->endOfDay());
                }
            })
            ->when($module !== '', function ($query) use ($module): void {
                $escaped = addcslashes($module, '%_\\');

                $query->where(function ($subQuery) use ($module, $escaped): void {
                    $subQuery
                        ->where('action', '=', $module)
                        ->orWhere('action', 'LIKE', "{$escaped}.%");
                });
            })
            ->when($actor !== '', function ($query) use ($actor): void {
                $escaped = addcslashes($actor, '%_\\');

                $query->where(function ($subQuery) use ($escaped): void {
                    $subQuery
                        ->where('actor_label', 'ILIKE', "%{$escaped}%")
                        ->orWhereHas('actor', static function ($actorQuery) use ($escaped): void {
                            $actorQuery->where('username', 'ILIKE', "%{$escaped}%");
                        });
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        /** @var list<string> $availableModules */
        $availableModules = AuditLog::query()
            ->selectRaw("DISTINCT split_part(action, '.', 1) AS module_name")
            ->orderBy('module_name')
            ->pluck('module_name')
            ->filter(static fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();

        $data = $paginator->getCollection()
            ->map(static fn (AuditLog $log): array => [
                'id' => $log->id,
                'occurred_at' => $log->occurred_at->setTimezone(self::DISPLAY_TIMEZONE)->toIso8601String(),
                'actor_label' => $log->actor_label ?? $log->actor?->username,
                'actor_public_id' => $log->actor?->public_id,
                'action' => $log->action,
                'module' => Str::before($log->action, '.'),
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'before' => $log->before,
                'after' => $log->after,
                'ip' => $log->ip,
                'user_agent' => $log->user_agent,
            ])
            ->values()
            ->all();

        return Inertia::render('Pengurus/Audit/Index', [
            'logs' => [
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
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'module' => $module,
                'actor' => $actor,
            ],
            'available_modules' => $availableModules,
        ]);
    }

    private function parseDateFilter(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $trimmed = trim($value);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        $parsed = CarbonImmutable::createFromFormat('Y-m-d', $trimmed, self::DISPLAY_TIMEZONE);

        if ($parsed === null || $parsed->format('Y-m-d') !== $trimmed) {
            return '';
        }

        return $trimmed;
    }

    private function parseModuleFilter(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $normalized = Str::lower(trim($value));

        return preg_match('/^[a-z0-9_-]{1,40}$/', $normalized) === 1 ? $normalized : '';
    }
}
