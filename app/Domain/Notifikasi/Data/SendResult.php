<?php

namespace App\Domain\Notifikasi\Data;

final readonly class SendResult
{
    public function __construct(
        public string $providerMessageId,
        public string $provider,
    ) {}
}
