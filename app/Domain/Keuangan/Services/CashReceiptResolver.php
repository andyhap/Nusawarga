<?php

namespace App\Domain\Keuangan\Services;

use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileResolver;

final class CashReceiptResolver implements PrivateFileResolver
{
    public function resolve(string $publicId): ?PrivateFileDescriptor
    {
        $entry = CashEntry::query()
            ->where('public_id', $publicId)
            ->first();

        if ($entry === null || $entry->receipt_path === null || $entry->receipt_path === '') {
            return null;
        }

        [$mime, $extension] = $this->detectMimeAndExtension($entry->receipt_path);

        return new PrivateFileDescriptor(
            path: $entry->receipt_path,
            mime: $mime,
            originalName: "nota-kas-{$entry->public_id}.{$extension}",
            isEncrypted: true,
            policySubject: $entry,
            policyAbility: 'view',
            auditAction: 'cash_receipt.downloaded',
            auditSubject: $entry,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function detectMimeAndExtension(string $path): array
    {
        $normalized = strtolower(preg_replace('/\.enc$/i', '', $path) ?? $path);

        if (str_ends_with($normalized, '.pdf')) {
            return ['application/pdf', 'pdf'];
        }

        if (str_ends_with($normalized, '.png')) {
            return ['image/png', 'png'];
        }

        return ['image/jpeg', 'jpg'];
    }
}
