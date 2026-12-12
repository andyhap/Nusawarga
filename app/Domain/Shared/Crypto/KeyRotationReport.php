<?php

namespace App\Domain\Shared\Crypto;

final readonly class KeyRotationReport
{
    /**
     * @param  list<KeyRotationTargetResult>  $targets
     */
    public function __construct(
        public string $keyId,
        public bool $dryRun,
        public array $targets,
    ) {}

    public function totalRotated(): int
    {
        return array_sum(array_map(
            static fn (KeyRotationTargetResult $result): int => $result->rotated,
            $this->targets,
        ));
    }

    public function totalSkipped(): int
    {
        return array_sum(array_map(
            static fn (KeyRotationTargetResult $result): int => $result->skipped,
            $this->targets,
        ));
    }

    public function totalMissing(): int
    {
        return array_sum(array_map(
            static fn (KeyRotationTargetResult $result): int => $result->missing,
            $this->targets,
        ));
    }

    public function totalFailed(): int
    {
        return array_sum(array_map(
            static fn (KeyRotationTargetResult $result): int => $result->failed,
            $this->targets,
        ));
    }

    public function hasFailures(): bool
    {
        return $this->totalFailed() > 0;
    }

    /**
     * @return list<array{target: string, rotated: int, skipped: int, missing: int, failed: int}>
     */
    public function summaryForAudit(): array
    {
        return array_map(
            static fn (KeyRotationTargetResult $result): array => [
                'target' => $result->target,
                'rotated' => $result->rotated,
                'skipped' => $result->skipped,
                'missing' => $result->missing,
                'failed' => $result->failed,
            ],
            $this->targets,
        );
    }
}
