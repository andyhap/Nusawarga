<?php

namespace App\Domain\Shared\Audit;

/**
 * Kontrak opsional bagi model Eloquent yang ingin menentukan sendiri
 * strategi masking field sensitif pada before/after audit log.
 */
interface HasSensitiveAuditFields
{
    /**
     * Peta nama field => strategi masking ('mask_last4' atau 'redact').
     *
     * @return array<string, 'mask_last4'|'redact'>
     */
    public static function sensitiveAuditFields(): array;
}
