<?php

namespace App\Domain\Warga\Services;

final class IdentifierMasker
{
    /**
     * Format tampilan termasking standar untuk props Inertia (`MaskedIdentifier`).
     *
     * @return array{last4: string, masked: string}
     */
    public static function fromLast4(string $last4): array
    {
        $cleanLast4 = substr((string) preg_replace('/\D+/', '', $last4), -4);

        return [
            'last4' => $cleanLast4,
            'masked' => $cleanLast4 !== '' ? '•••• •••• •••• '.$cleanLast4 : '•••• •••• •••• ••••',
        ];
    }
}
