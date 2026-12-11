<?php

namespace App\Domain\Keuangan\Enums;

enum DuesPaymentMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $method): string => $method->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
        };
    }
}
