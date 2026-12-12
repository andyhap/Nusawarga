<?php

namespace App\Domain\Pengaduan\Actions;

use App\Domain\Pengaduan\Enums\ComplaintCategory;
use App\Domain\Pengaduan\Enums\ComplaintPhotoKind;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Pengaduan\Models\ComplaintPhoto;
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

final class CreateComplaint
{
    public const int MAX_REPORT_PHOTOS = 3;

    public const int MAX_PHOTO_BYTES = 5 * 1024 * 1024;

    /** @var list<string> */
    public const array ALLOWED_PHOTO_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function execute(
        User $actor,
        ComplaintCategory $category,
        string $title,
        string $description,
        string $location,
        array $photos = [],
    ): Complaint {
        if ($actor->household_id === null) {
            throw ValidationException::withMessages([
                'title' => 'Akun Anda belum terhubung dengan data Kartu Keluarga.',
            ]);
        }

        if (count($photos) > self::MAX_REPORT_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'Maksimal '.self::MAX_REPORT_PHOTOS.' foto yang dapat diunggah.',
            ]);
        }

        $uploadOptions = new PrivateFileUploadOptions(
            module: 'pengaduan',
            allowedMimes: self::ALLOWED_PHOTO_MIMES,
            maxBytes: self::MAX_PHOTO_BYTES,
            encrypt: false,
            maxImageDimension: 1600,
        );

        /** @var list<StoredPrivateFile> $storedFiles */
        $storedFiles = [];

        try {
            foreach ($photos as $index => $photo) {
                try {
                    $storedFiles[] = $this->fileStore->store($photo, $uploadOptions);
                } catch (InvalidPrivateFileException $e) {
                    throw ValidationException::withMessages([
                        "photos.{$index}" => $e->getMessage(),
                    ]);
                }
            }

            return DB::transaction(function () use ($actor, $category, $title, $description, $location, $storedFiles): Complaint {
                $complaint = Complaint::query()->create([
                    'household_id' => $actor->household_id,
                    'reporter_user_id' => $actor->id,
                    'category' => $category->value,
                    'title' => trim($title),
                    'description' => trim($description),
                    'location' => trim($location),
                    'status' => ComplaintStatus::Diterima->value,
                    'is_public' => false,
                ]);

                foreach ($storedFiles as $stored) {
                    ComplaintPhoto::query()->create([
                        'complaint_id' => $complaint->id,
                        'path' => $stored->path,
                        'original_name' => $stored->originalName,
                        'mime' => $stored->mime,
                        'size_bytes' => $stored->sizeBytes,
                        'width' => $stored->width,
                        'height' => $stored->height,
                        'kind' => ComplaintPhotoKind::Laporan->value,
                    ]);
                }

                $this->auditLogger->log(
                    action: 'complaint.created',
                    subject: $complaint,
                    after: [
                        ...$complaint->auditSnapshot(),
                        'photos_count' => count($storedFiles),
                    ],
                    actor: $actor,
                );

                return $complaint;
            });
        } catch (Throwable $e) {
            foreach ($storedFiles as $stored) {
                $this->fileStore->delete($stored->path);
            }

            throw $e;
        }
    }
}
