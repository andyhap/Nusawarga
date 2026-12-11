<?php

namespace App\Domain\Informasi\Services;

use App\Domain\Informasi\Models\Announcement;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileResolver;

final class AnnouncementImageResolver implements PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor
    {
        $announcement = Announcement::query()
            ->where('public_id', $publicId)
            ->first();

        if ($announcement === null || $announcement->image_path === null || $announcement->image_path === '') {
            return null;
        }

        return new PrivateFileDescriptor(
            path: $announcement->image_path,
            mime: $announcement->image_mime ?? 'image/jpeg',
            originalName: $announcement->image_original_name ?? 'pengumuman.jpg',
            isEncrypted: false,
            policySubject: $announcement,
            policyAbility: 'view',
            auditAction: null,
            auditSubject: $announcement,
        );
    }
}
