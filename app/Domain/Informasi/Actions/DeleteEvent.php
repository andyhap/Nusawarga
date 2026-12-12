<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Event;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEvent
{
    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Event $event, User $actor): void
    {
        DB::transaction(function () use ($event, $actor): void {
            $before = $event->auditSnapshot();

            $photoPaths = $event->documentation()
                ->with('photos:id,documentation_id,path')
                ->first()
                ?->photos
                ->pluck('path')
                ->all() ?? [];

            $this->auditLogger->log(
                action: 'event.deleted',
                subject: $event,
                before: $before,
                after: null,
                actor: $actor,
            );

            $event->delete();

            if ($photoPaths !== []) {
                DB::afterCommit(function () use ($photoPaths): void {
                    foreach ($photoPaths as $path) {
                        $this->fileStore->delete($path);
                    }
                });
            }
        });
    }
}
