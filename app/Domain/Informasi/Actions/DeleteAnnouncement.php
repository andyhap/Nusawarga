<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Announcement;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAnnouncement
{
    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Announcement $announcement, User $actor): void
    {
        DB::transaction(function () use ($announcement, $actor): void {
            $before = $announcement->auditSnapshot();
            $imagePath = $announcement->image_path;

            $this->auditLogger->log(
                action: 'announcement.deleted',
                subject: $announcement,
                before: $before,
                after: null,
                actor: $actor,
            );

            $announcement->delete();

            if ($imagePath !== null) {
                DB::afterCommit(function () use ($imagePath): void {
                    $this->fileStore->delete($imagePath);
                });
            }
        });
    }
}
