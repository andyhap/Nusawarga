<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Event;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEvent
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Event $event, User $actor): void
    {
        DB::transaction(function () use ($event, $actor): void {
            $before = $event->auditSnapshot();

            $this->auditLogger->log(
                action: 'event.deleted',
                subject: $event,
                before: $before,
                after: null,
                actor: $actor,
            );

            $event->delete();
        });
    }
}
