<?php

namespace App\Domain\Pengaduan\Actions;

use App\Domain\Notifikasi\Notifications\ComplaintUpdated;
use App\Domain\Pengaduan\Enums\ComplaintPhotoKind;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Models\ComplaintPhoto;
use App\Domain\Pengaduan\Models\ComplaintUpdate;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Shared\Files\StoredPrivateFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class UpdateComplaintStatus
{
    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        Complaint $complaint,
        ComplaintStatus $toStatus,
        string $response,
        User $actor,
        ?UploadedFile $photo = null,
    ): ComplaintUpdate {
        $trimmedResponse = trim($response);

        if ($trimmedResponse === '') {
            throw ValidationException::withMessages([
                'response' => 'Tanggapan wajib diisi saat mengubah status pengaduan.',
            ]);
        }

        /** @var StoredPrivateFile|null $storedPhoto */
        $storedPhoto = null;

        if ($photo !== null) {
            try {
                $storedPhoto = $this->fileStore->store($photo, new PrivateFileUploadOptions(
                    module: 'pengaduan',
                    allowedMimes: CreateComplaint::ALLOWED_PHOTO_MIMES,
                    maxBytes: CreateComplaint::MAX_PHOTO_BYTES,
                    encrypt: false,
                    maxImageDimension: 1600,
                ));
            } catch (InvalidPrivateFileException $e) {
                throw ValidationException::withMessages([
                    'photo' => $e->getMessage(),
                ]);
            }
        }

        try {
            return DB::transaction(function () use ($complaint, $toStatus, $trimmedResponse, $actor, $storedPhoto): ComplaintUpdate {
                /** @var Complaint $locked */
                $locked = Complaint::query()
                    ->whereKey($complaint->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $locked->status->canTransitionTo($toStatus)) {
                    throw ValidationException::withMessages([
                        'status' => "Pengaduan berstatus {$locked->status->label()} tidak dapat diubah ke {$toStatus->label()}.",
                    ]);
                }

                $fromStatus = $locked->status;
                $before = $locked->auditSnapshot();

                $createdPhoto = null;

                if ($storedPhoto !== null) {
                    $createdPhoto = ComplaintPhoto::query()->create([
                        'complaint_id' => $locked->id,
                        'path' => $storedPhoto->path,
                        'original_name' => $storedPhoto->originalName,
                        'mime' => $storedPhoto->mime,
                        'size_bytes' => $storedPhoto->sizeBytes,
                        'width' => $storedPhoto->width,
                        'height' => $storedPhoto->height,
                        'kind' => ComplaintPhotoKind::Penyelesaian->value,
                    ]);
                }

                $locked->update([
                    'status' => $toStatus->value,
                ]);

                $locked->refresh();

                $update = ComplaintUpdate::query()->create([
                    'complaint_id' => $locked->id,
                    'from_status' => $fromStatus->value,
                    'to_status' => $toStatus->value,
                    'response' => $trimmedResponse,
                    'photo_id' => $createdPhoto?->id,
                    'actor_id' => $actor->id,
                ]);

                $this->auditLogger->log(
                    action: 'complaint.status_updated',
                    subject: $locked,
                    before: $before,
                    after: [
                        ...$locked->auditSnapshot(),
                        'from_status' => $fromStatus->value,
                        'to_status' => $toStatus->value,
                        'has_photo' => $createdPhoto !== null,
                    ],
                    actor: $actor,
                );

                DB::afterCommit(static function () use ($locked, $update): void {
                    $reporter = User::query()->find($locked->reporter_user_id);

                    if ($reporter !== null) {
                        $reporter->notify(new ComplaintUpdated($locked, $update));
                    }
                });

                return $update;
            });
        } catch (Throwable $e) {
            if ($storedPhoto !== null) {
                $this->fileStore->delete($storedPhoto->path);
            }

            throw $e;
        }
    }
}
