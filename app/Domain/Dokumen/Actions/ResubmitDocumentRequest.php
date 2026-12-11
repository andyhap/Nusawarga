<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Dokumen\Services\DocumentFieldValidator;
use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Shared\Files\StoredPrivateFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ResubmitDocumentRequest
{
    public function __construct(
        private readonly DocumentFieldValidator $fieldValidator,
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $fieldValues
     * @param  list<UploadedFile>  $attachments
     * @param  list<string>  $removeAttachmentIds
     */
    public function handle(
        User $actor,
        DocumentRequest $documentRequest,
        string $purpose,
        array $fieldValues = [],
        array $attachments = [],
        array $removeAttachmentIds = [],
    ): DocumentRequest {
        $trimmedPurpose = trim($purpose);

        if ($trimmedPurpose === '') {
            throw ValidationException::withMessages([
                'purpose' => 'Keperluan surat wajib diisi.',
            ]);
        }

        $documentRequest->loadMissing('documentType.fields');
        $normalizedFields = $this->fieldValidator->validate(
            $documentRequest->documentType->fields,
            $fieldValues,
        );

        $storedFiles = $this->storeAttachments($attachments);
        $pathsToDeleteAfterCommit = [];

        try {
            $updated = DB::transaction(function () use (
                $actor,
                $documentRequest,
                $trimmedPurpose,
                $normalizedFields,
                $storedFiles,
                $removeAttachmentIds,
                &$pathsToDeleteAfterCommit,
            ): DocumentRequest {
                /** @var DocumentRequest $locked */
                $locked = DocumentRequest::query()
                    ->with(['documentType', 'attachments'])
                    ->whereKey($documentRequest->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== DocumentRequestStatus::PerluPerbaikan) {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya pengajuan berstatus Perlu Perbaikan yang dapat dikirim ulang.',
                    ]);
                }

                $existingAttachments = $locked->attachments;
                $toRemove = $existingAttachments->whereIn('public_id', $removeAttachmentIds);
                $remainingCount = $existingAttachments->count() - $toRemove->count();
                $finalCount = $remainingCount + count($storedFiles);

                $this->validateAttachmentPolicy($locked->documentType->attachment_policy, $finalCount);

                $before = $locked->toAuditArray();
                $now = Date::now();

                foreach ($toRemove as $attachment) {
                    $pathsToDeleteAfterCommit[] = $attachment->path;
                    $attachment->delete();
                }

                foreach ($storedFiles as $storedFile) {
                    DocumentAttachment::query()->create([
                        'request_id' => $locked->getKey(),
                        'path' => $storedFile->path,
                        'original_name' => $storedFile->originalName,
                        'mime' => $storedFile->mime,
                        'size_bytes' => $storedFile->sizeBytes,
                        'sha256' => $storedFile->sha256,
                        'is_encrypted' => $storedFile->isEncrypted,
                        'created_at' => $now,
                    ]);
                }

                $locked->purpose = $trimmedPurpose;
                $locked->field_values = $normalizedFields;
                $locked->status = DocumentRequestStatus::Diajukan;
                $locked->status_note = null;
                $locked->save();

                DocumentRequestLog::query()->create([
                    'request_id' => $locked->getKey(),
                    'action' => DocumentRequestLogAction::DikirimUlang,
                    'from_status' => DocumentRequestStatus::PerluPerbaikan->value,
                    'to_status' => DocumentRequestStatus::Diajukan->value,
                    'actor_id' => $actor->getKey(),
                    'note' => null,
                    'created_at' => $now,
                ]);

                $this->auditLogger->log(
                    action: 'document_request.resubmitted',
                    subject: $locked,
                    before: $before,
                    after: [
                        ...$locked->toAuditArray(),
                        'attachments_added' => count($storedFiles),
                        'attachments_removed' => $toRemove->count(),
                    ],
                    actor: $actor,
                );

                $fileStore = $this->fileStore;
                $deletePaths = $pathsToDeleteAfterCommit;

                DB::afterCommit(static function () use ($locked, $actor, $fileStore, $deletePaths): void {
                    foreach ($deletePaths as $path) {
                        $fileStore->delete($path);
                    }

                    event(new DocumentRequestStatusChanged(
                        documentRequestId: $locked->getKey(),
                        documentRequestPublicId: $locked->public_id,
                        action: DocumentRequestLogAction::DikirimUlang,
                        fromStatus: DocumentRequestStatus::PerluPerbaikan,
                        toStatus: DocumentRequestStatus::Diajukan,
                        actorUserId: $actor->getKey(),
                    ));
                });

                return $locked;
            });

            return $updated;
        } catch (Throwable $exception) {
            foreach ($storedFiles as $storedFile) {
                $this->fileStore->delete($storedFile->path);
            }

            throw $exception;
        }
    }

    private function validateAttachmentPolicy(AttachmentPolicy $policy, int $count): void
    {
        if ($policy === AttachmentPolicy::None && $count > 0) {
            throw ValidationException::withMessages([
                'attachments' => 'Jenis surat ini tidak menerima lampiran.',
            ]);
        }

        if ($policy === AttachmentPolicy::Required && $count < 1) {
            throw ValidationException::withMessages([
                'attachments' => 'Lampiran wajib diunggah untuk jenis surat ini.',
            ]);
        }

        if ($count > DocumentRequestPresenter::MAX_ATTACHMENTS) {
            throw ValidationException::withMessages([
                'attachments' => 'Total lampiran maksimal '.DocumentRequestPresenter::MAX_ATTACHMENTS.' file.',
            ]);
        }
    }

    /**
     * @param  list<UploadedFile>  $attachments
     * @return list<StoredPrivateFile>
     */
    private function storeAttachments(array $attachments): array
    {
        $stored = [];
        $options = PrivateFileUploadOptions::documentAttachment();

        try {
            foreach ($attachments as $index => $file) {
                try {
                    $stored[] = $this->fileStore->store($file, $options);
                } catch (InvalidPrivateFileException $exception) {
                    throw ValidationException::withMessages([
                        "attachments.{$index}" => $exception->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $exception) {
            foreach ($stored as $file) {
                $this->fileStore->delete($file->path);
            }

            throw $exception;
        }

        return $stored;
    }
}
