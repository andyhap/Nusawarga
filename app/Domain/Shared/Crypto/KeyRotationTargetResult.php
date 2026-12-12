<?php

namespace App\Domain\Shared\Crypto;

final readonly class KeyRotationTargetResult
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public string $target,
        public int $rotated,
        public int $skipped,
        public int $missing = 0,
        public int $failed = 0,
        public array $errors = [],
    ) {}

    public function totalProcessed(): int
    {
        return $this->rotated + $this->skipped + $this->missing + $this->failed;
    }
}
