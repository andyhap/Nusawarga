<?php

namespace App\Domain\Shared\Files;

final readonly class ProcessedImage
{
    public function __construct(
        public string $bytes,
        public int $width,
        public int $height,
    ) {}
}
