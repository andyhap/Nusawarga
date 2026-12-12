<?php

namespace App\Domain\Informasi\Services;

use App\Domain\Informasi\Models\EventDocumentationPhoto;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileResolver;

final class EventDocumentationPhotoResolver implements PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor
    {
        $photo = EventDocumentationPhoto::query()
            ->with('documentation.event')
            ->where('public_id', $publicId)
            ->first();

        if ($photo === null) {
            return null;
        }

        $event = $photo->documentation->event;

        return new PrivateFileDescriptor(
            path: $photo->path,
            mime: $photo->mime,
            originalName: $photo->original_name,
            isEncrypted: false,
            policySubject: $event,
            policyAbility: 'view',
            auditAction: null,
            auditSubject: $event,
        );
    }
}
