<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileResolver;

final class DocumentAttachmentResolver implements PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor
    {
        $attachment = DocumentAttachment::query()
            ->with('request')
            ->where('public_id', $publicId)
            ->first();

        if ($attachment === null) {
            return null;
        }

        return new PrivateFileDescriptor(
            path: $attachment->path,
            mime: $attachment->mime,
            originalName: $attachment->original_name,
            isEncrypted: $attachment->is_encrypted,
            policySubject: $attachment->request,
            policyAbility: 'downloadAttachment',
            auditAction: 'document_attachment.downloaded',
            auditSubject: $attachment,
        );
    }
}
