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
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CreateAnnouncement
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
     *   expires_at?: string|null
     * }  $data
     */
    public function execute(array $data, ?UploadedFile $image, User $actor): Announcement
    {
        $sanitizedBody = $this->htmlSanitizer->sanitize($data['body_html']);

        if (trim(strip_tags($sanitizedBody)) === '') {
            throw ValidationException::withMessages([
                'body_html' => 'Isi pengumuman tidak boleh kosong setelah sanitasi HTML.',
            ]);
        }

        $publishedAt = isset($data['published_at']) && $data['published_at'] !== ''
            ? CarbonImmutable::parse($data['published_at'])
            : Date::now();

        $expiresAt = isset($data['expires_at']) && $data['expires_at'] !== ''
            ? CarbonImmutable::parse($data['expires_at'])
            : null;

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

        try {
            return DB::transaction(function () use ($data, $sanitizedBody, $publishedAt, $expiresAt, $storedImage, $actor): Announcement {
                $announcement = Announcement::query()->create([
                    'title' => trim($data['title']),
                    'body_html' => $sanitizedBody,
                    'image_path' => $storedImage?->path,
                    'image_mime' => $storedImage?->mime,
                    'image_original_name' => $storedImage?->originalName,
                    'is_pinned' => (bool) ($data['is_pinned'] ?? false),
                    'published_at' => $publishedAt,
                    'expires_at' => $expiresAt,
                    'created_by' => $actor->id,
                ]);

                $this->auditLogger->log(
                    action: 'announcement.created',
                    subject: $announcement,
                    before: null,
                    after: $announcement->auditSnapshot(),
                    actor: $actor,
                );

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
