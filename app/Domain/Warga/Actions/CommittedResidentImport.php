<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Warga\Models\ResidentImportBatch;
use Carbon\CarbonImmutable;

final readonly class CommittedResidentImport
{
    public function __construct(
        public ResidentImportBatch $batch,
        public string $credentialToken,
        public CarbonImmutable $credentialExpiresAt,
    ) {}
}
