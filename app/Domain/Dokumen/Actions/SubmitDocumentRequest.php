<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Services\DocumentFieldValidator;
use App\Domain\Dokumen\Services\DocumentRequestPresenter;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Shared\Files\StoredPrivateFile;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SubmitDocumentRequest
{
    public function __construct(
        private readonly DocumentFieldValidator $fieldValidator,
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $fieldValues
     * @param  list<UploadedFile>  $attachments
     */
    public function handle(
        User $actor,
        DocumentType $documentType,
        string $applicantResidentPublicId,
        string $purpose,
        array $fieldValues = [],
        array $attachments = [],
    ): DocumentRequest {
        if ($actor->household_id === null) {
            throw ValidationException::withMessages([
                'applicant_resident_public_id' => 'Akun Anda belum terhubung dengan data KK.',
            ]);
        }

        $household = Household::query()->find($actor->household_id);

        if ($household === null || $household->status !== HouseholdStatus::Aktif) {
            throw ValidationException::withMessages([
                'applicant_resident_public_id' => 'Pengajuan surat hanya dapat dilakukan oleh KK berstatus aktif.',
            ]);
        }

        if (! $documentType->is_active) {
            throw ValidationException::withMessages([
                'document_type_public_id' => 'Jenis surat ini sedang tidak aktif.',
            ]);
        }

        $applicant = Resident::query()
            ->where('public_id', $applicantResidentPublicId)
            ->where('household_id', $household->getKey())
            ->first();

        if ($applicant === null) {
            throw ValidationException::withMessages([
                'applicant_resident_public_id' => 'Pemohon harus merupakan anggota KK Anda.',
            ]);
        }

        if ($applicant->status !== ResidentStatus::Aktif) {
            throw ValidationException::withMessages([
                'applicant_resident_public_id' => 'Pemohon harus merupakan anggota keluarga yang berstatus aktif.',
            ]);
        }

        $trimmedPurpose = trim($purpose);

        if ($trimmedPurpose === '') {
            throw ValidationException::withMessages([
                'purpose' => 'Keperluan surat wajib diisi.',
            ]);
        }

        $documentType->loadMissing('fields');
        $normalizedFields = $this->fieldValidator->validate($documentType->fields, $fieldValues);

        $this->validateAttachmentPolicy($documentType->attachment_policy, count($attachments));

        $storedFiles = $this->storeAttachments($attachments);

        try {
            return DB::transaction(function () use (
                $actor,
                $household,
                $applicant,
                $documentType,
                $trimmedPurpose,
                $normalizedFields,
                $storedFiles,
            ): DocumentRequest {
                $now = Date::now();

                $documentRequest = DocumentRequest::query()->create([
                    'household_id' => $household->getKey(),
                    'applicant_resident_id' => $applicant->getKey(),
                    'document_type_id' => $documentType->getKey(),
                    'kind' => DocumentRequestKind::Baru,
                    'purpose' => $trimmedPurpose,
                    'field_values' => $normalizedFields,
                    'status' => DocumentRequestStatus::Diajukan,
                ]);

                foreach ($storedFiles as $storedFile) {
                    DocumentAttachment::query()->create([
                        'request_id' => $documentRequest->getKey(),
                        'path' => $storedFile->path,
                        'original_name' => $storedFile->originalName,
                        'mime' => $storedFile->mime,
                        'size_bytes' => $storedFile->sizeBytes,
                        'sha256' => $storedFile->sha256,
                        'is_encrypted' => $storedFile->isEncrypted,
                        'created_at' => $now,
                    ]);
                }

                DocumentRequestLog::query()->create([
                    'request_id' => $documentRequest->getKey(),
                    'action' => DocumentRequestLogAction::Diajukan,
                    'from_status' => null,
                    'to_status' => DocumentRequestStatus::Diajukan->value,
                    'actor_id' => $actor->getKey(),
                    'note' => null,
                    'created_at' => $now,
                ]);

                $this->auditLogger->log(
                    action: 'document_request.submitted',
                    subject: $documentRequest,
                    after: [
                        ...$documentRequest->toAuditArray(),
                        'attachments_count' => count($storedFiles),
                    ],
                    actor: $actor,
                );

                DB::afterCommit(static function () use ($documentRequest, $actor): void {
                    event(new DocumentRequestStatusChanged(
                        documentRequestId: $documentRequest->getKey(),
                        documentRequestPublicId: $documentRequest->public_id,
                        action: DocumentRequestLogAction::Diajukan,
                        fromStatus: null,
                        toStatus: DocumentRequestStatus::Diajukan,
                        actorUserId: $actor->getKey(),
                    ));
                });

                return $documentRequest;
            });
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
                'attachments' => 'Maksimal '.DocumentRequestPresenter::MAX_ATTACHMENTS.' file lampiran yang dapat diunggah.',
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
