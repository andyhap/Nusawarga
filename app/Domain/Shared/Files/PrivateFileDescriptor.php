<?php

namespace App\Domain\Shared\Files;

use Illuminate\Database\Eloquent\Model;

/**
 * Metadata file privat hasil resolusi modul untuk dikirim oleh controller unduhan.
 */
final readonly class PrivateFileDescriptor
{
    public function __construct(
        public string $path,
        public string $mime,
        public string $originalName,
        public bool $isEncrypted,
        public object $policySubject,
        public string $policyAbility = 'download',
        public ?string $auditAction = null,
        public ?Model $auditSubject = null,
    ) {}
}
