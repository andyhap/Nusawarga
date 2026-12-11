<?php

namespace App\Domain\Shared\Files;

interface PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor;
}
