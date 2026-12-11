<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Event;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateEvent
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   title: string,
     *   description?: string|null,
     *   location: string,
     *   starts_at: string,
     *   ends_at: string
     * }  $data
     */
    public function execute(array $data, User $actor): Event
    {
        $startsAt = CarbonImmutable::parse($data['starts_at']);
        $endsAt = CarbonImmutable::parse($data['ends_at']);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai kegiatan harus setelah waktu mulai.',
            ]);
        }

        return DB::transaction(function () use ($data, $startsAt, $endsAt, $actor): Event {
            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $event = Event::query()->create([
                'title' => trim($data['title']),
                'description' => $description,
                'location' => trim($data['location']),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                action: 'event.created',
                subject: $event,
                before: null,
                after: $event->auditSnapshot(),
                actor: $actor,
            );

            return $event;
        });
    }
}
