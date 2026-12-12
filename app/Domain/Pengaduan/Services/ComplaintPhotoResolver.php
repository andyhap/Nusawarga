<?php

namespace App\Domain\Pengaduan\Services;

use App\Domain\Pengaduan\Models\ComplaintPhoto;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileResolver;

final class ComplaintPhotoResolver implements PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor
    {
        $photo = ComplaintPhoto::query()
            ->with('complaint')
            ->where('public_id', $publicId)
            ->first();

        if ($photo === null) {
            return null;
        }

        return new PrivateFileDescriptor(
            path: $photo->path,
            mime: $photo->mime,
            originalName: $photo->original_name,
            isEncrypted: false,
            policySubject: $photo->complaint,
            policyAbility: 'view',
            auditAction: null,
            auditSubject: $photo->complaint,
        );
    }
}
