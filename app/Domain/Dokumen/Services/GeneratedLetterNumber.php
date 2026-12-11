<?php

namespace App\Domain\Dokumen\Services;

final readonly class GeneratedLetterNumber
{
    public function __construct(
        public int $year,
        public int $sequence,
        public string $formatted,
    ) {}
}
