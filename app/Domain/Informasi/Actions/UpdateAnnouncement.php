<?php

namespace App\Domain\Informasi\Actions;

use App\Domain\Informasi\Models\Announcement;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class UpdateAnnouncement
{
    public function __construct(
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly PrivateFileStore $fileStore,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   title: string,
     *   body_html: string,
     *   is_pinned?: bool,
     *   published_at?: string|null,
     *   expires_at?: string|null,
     *   remove_image?: bool
     * }  $data
     */
    public function execute(Announcement $announcement, array $data, ?UploadedFile $image, User $actor): Announcement
    {
        $sanitizedBody = $this->htmlSanitizer->sanitize($data['body_html']);

        if (trim(strip_tags($sanitizedBody)) === '') {
            throw ValidationException::withMessages([
                'body_html' => 'Isi pengumuman tidak boleh kosong setelah sanitasi HTML.',
            ]);
        }

        $publishedAt = isset($data['published_at']) && $data['published_at'] !== ''
            ? CarbonImmutable::parse($data['published_at'])
            : $announcement->published_at;

        $expiresAt = array_key_exists('expires_at', $data)
            ? ($data['expires_at'] !== null && $data['expires_at'] !== '' ? CarbonImmutable::parse($data['expires_at']) : null)
            : $announcement->expires_at;

        if ($expiresAt !== null && $expiresAt->lessThanOrEqualTo($publishedAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'Tanggal kedaluwarsa harus setelah tanggal terbit.',
            ]);
        }

        $storedImage = null;

        if ($image !== null) {
            try {
                $storedImage = $this->fileStore->store($image, PrivateFileUploadOptions::announcementImage());
            } catch (InvalidPrivateFileException $exception) {
                throw ValidationException::withMessages([
                    'image' => $exception->getMessage(),
                ]);
            }
        }

        $removeImage = (bool) ($data['remove_image'] ?? false);
        $oldImagePath = $announcement->image_path;

        try {
            return DB::transaction(function () use (
                $announcement,
                $data,
                $sanitizedBody,
                $publishedAt,
                $expiresAt,
                $storedImage,
                $removeImage,
                $oldImagePath,
                $actor,
            ): Announcement {
                $before = $announcement->auditSnapshot();

                $attributes = [
                    'title' => trim($data['title']),
                    'body_html' => $sanitizedBody,
                    'is_pinned' => (bool) ($data['is_pinned'] ?? $announcement->is_pinned),
                    'published_at' => $publishedAt,
                    'expires_at' => $expiresAt,
                ];

                $pathToDeleteAfterCommit = null;

                if ($storedImage !== null) {
                    $attributes['image_path'] = $storedImage->path;
                    $attributes['image_mime'] = $storedImage->mime;
                    $attributes['image_original_name'] = $storedImage->originalName;
                    $pathToDeleteAfterCommit = $oldImagePath;
                } elseif ($removeImage) {
                    $attributes['image_path'] = null;
                    $attributes['image_mime'] = null;
                    $attributes['image_original_name'] = null;
                    $pathToDeleteAfterCommit = $oldImagePath;
                }

                $announcement->fill($attributes);
                $announcement->save();

                $this->auditLogger->log(
                    action: 'announcement.updated',
                    subject: $announcement,
                    before: $before,
                    after: $announcement->auditSnapshot(),
                    actor: $actor,
                );

                if ($pathToDeleteAfterCommit !== null) {
                    DB::afterCommit(function () use ($pathToDeleteAfterCommit): void {
                        $this->fileStore->delete($pathToDeleteAfterCommit);
                    });
                }

                return $announcement;
            });
        } catch (Throwable $exception) {
            if ($storedImage !== null) {
                $this->fileStore->delete($storedImage->path);
            }

            throw $exception;
        }
    }
}
