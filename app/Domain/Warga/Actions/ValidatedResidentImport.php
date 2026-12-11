<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\ResidentImportValidationResult;

final readonly class ValidatedResidentImport
{
    public function __construct(
        public ResidentImportValidationResult $result,
        public string $originalFilename,
        public ?ResidentImportBatch $batch = null,
    ) {}
}
