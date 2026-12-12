<?php

namespace App\Domain\Pengaduan\Actions;

use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ToggleComplaintVisibility
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Complaint $complaint, bool $isPublic, User $actor): Complaint
    {
        return DB::transaction(function () use ($complaint, $isPublic, $actor): Complaint {
            /** @var Complaint $locked */
            $locked = Complaint::query()
                ->whereKey($complaint->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = ['is_public' => $locked->is_public];

            if ($locked->is_public !== $isPublic) {
                $locked->update([
                    'is_public' => $isPublic,
                ]);

                $locked->refresh();

                $this->auditLogger->log(
                    action: 'complaint.visibility_updated',
                    subject: $locked,
                    before: $before,
                    after: ['is_public' => $locked->is_public],
                    actor: $actor,
                );
            }

            return $locked;
        });
    }
}
