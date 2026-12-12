<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Event;
use App\Domain\Informasi\Models\EventDocumentation;
use App\Domain\Informasi\Models\EventDocumentationPhoto;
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

final class UpsertEventDocumentation
{
    public const int MAX_PHOTOS = 10;

    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<UploadedFile>  $photos
     * @param  list<string>  $removePhotoIds
     */
    public function execute(
        Event $event,
        ?string $notes,
        array $photos,
        array $removePhotoIds,
        User $actor,
    ): EventDocumentation {
        if (! $event->hasEnded(Date::now())) {
            throw ValidationException::withMessages([
                'event' => 'Dokumentasi hanya dapat diunggah setelah kegiatan selesai.',
            ]);
        }

        $normalizedNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
        $uniqueRemoveIds = array_values(array_unique(array_filter(
            array_map(static fn (string $id): string => trim($id), $removePhotoIds),
            static fn (string $id): bool => $id !== '',
        )));

        if (count($photos) > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'Maksimal '.self::MAX_PHOTOS.' foto dokumentasi per kegiatan.',
            ]);
        }

        $uploadOptions = PrivateFileUploadOptions::eventPhoto();

        /** @var list<StoredPrivateFile> $storedFiles */
        $storedFiles = [];

        try {
            foreach ($photos as $index => $photo) {
                try {
                    $storedFiles[] = $this->fileStore->store($photo, $uploadOptions);
                } catch (InvalidPrivateFileException $exception) {
                    throw ValidationException::withMessages([
                        "photos.{$index}" => $exception->getMessage(),
                    ]);
                }
            }

            return DB::transaction(function () use (
                $event,
                $normalizedNotes,
                $storedFiles,
                $uniqueRemoveIds,
                $actor,
            ): EventDocumentation {
                /** @var Event $lockedEvent */
                $lockedEvent = Event::query()
                    ->whereKey($event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedEvent->hasEnded(Date::now())) {
                    throw ValidationException::withMessages([
                        'event' => 'Dokumentasi hanya dapat diunggah setelah kegiatan selesai.',
                    ]);
                }

                /** @var EventDocumentation|null $existing */
                $existing = EventDocumentation::query()
                    ->where('event_id', $lockedEvent->id)
                    ->lockForUpdate()
                    ->first();

                $before = null;
                $existingPhotosCount = 0;
                $photosToDelete = collect();
                $nextSortOrder = 0;

                if ($existing !== null) {
                    $existingPhotos = EventDocumentationPhoto::query()
                        ->where('documentation_id', $existing->id)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();

                    $existing->setRelation('photos', $existingPhotos);
                    $before = $existing->auditSnapshot();
                    $existingPhotosCount = $existingPhotos->count();

                    if ($uniqueRemoveIds !== []) {
                        $photosToDelete = $existingPhotos->whereIn('public_id', $uniqueRemoveIds)->values();
                    }

                    $maxSortOrder = $existingPhotos->max('sort_order');
                    $nextSortOrder = is_numeric($maxSortOrder) ? ((int) $maxSortOrder) + 1 : 0;
                }

                $remainingCount = $existingPhotosCount - $photosToDelete->count();
                $finalPhotosCount = $remainingCount + count($storedFiles);

                if ($finalPhotosCount > self::MAX_PHOTOS) {
                    throw ValidationException::withMessages([
                        'photos' => 'Total foto dokumentasi maksimal '.self::MAX_PHOTOS.' foto per kegiatan.',
                    ]);
                }

                if ($normalizedNotes === null && $finalPhotosCount === 0) {
                    throw ValidationException::withMessages([
                        'notes' => 'Isi catatan atau unggah minimal satu foto dokumentasi.',
                    ]);
                }

                if ($existing === null) {
                    $documentation = EventDocumentation::query()->create([
                        'event_id' => $lockedEvent->id,
                        'notes' => $normalizedNotes,
                        'created_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]);
                    $action = 'event_documentation.created';
                } else {
                    $existing->fill([
                        'notes' => $normalizedNotes,
                        'updated_by' => $actor->id,
                    ]);
                    $existing->save();
                    $documentation = $existing;
                    $action = 'event_documentation.updated';
                }

                /** @var list<string> $pathsToDeleteAfterCommit */
                $pathsToDeleteAfterCommit = [];

                if ($photosToDelete->isNotEmpty()) {
                    $deleteIds = $photosToDelete->pluck('id')->all();
                    $pathsToDeleteAfterCommit = $photosToDelete->pluck('path')->all();

                    EventDocumentationPhoto::query()
                        ->whereIn('id', $deleteIds)
                        ->delete();
                }

                foreach ($storedFiles as $offset => $stored) {
                    EventDocumentationPhoto::query()->create([
                        'documentation_id' => $documentation->id,
                        'path' => $stored->path,
                        'original_name' => $stored->originalName,
                        'mime' => $stored->mime,
                        'size_bytes' => $stored->sizeBytes,
                        'width' => $stored->width,
                        'height' => $stored->height,
                        'sort_order' => $nextSortOrder + $offset,
                    ]);
                }

                $documentation->load('photos');

                $this->auditLogger->log(
                    action: $action,
                    subject: $documentation,
                    before: $before,
                    after: [
                        ...$documentation->auditSnapshot(),
                        'added_photos_count' => count($storedFiles),
                        'removed_photos_count' => count($pathsToDeleteAfterCommit),
                    ],
                    actor: $actor,
                );

                if ($pathsToDeleteAfterCommit !== []) {
                    DB::afterCommit(function () use ($pathsToDeleteAfterCommit): void {
                        foreach ($pathsToDeleteAfterCommit as $path) {
                            $this->fileStore->delete($path);
                        }
                    });
                }

                return $documentation;
            });
        } catch (Throwable $exception) {
            foreach ($storedFiles as $stored) {
                $this->fileStore->delete($stored->path);
            }

            throw $exception;
        }
    }
}
