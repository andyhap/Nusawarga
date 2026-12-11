<?php

namespace App\Domain\Shared\Files;

final readonly class StoredPrivateFile
{
    public function __construct(
        public string $path,
        public string $originalName,
        public string $mime,
        public int $sizeBytes,
        public string $sha256,
        public bool $isEncrypted,
        public ?int $width = null,
        public ?int $height = null,
    ) {}
}
