<?php

namespace App\Domain\Notifikasi\Drivers;

use App\Domain\Notifikasi\Contracts\WhatsAppSender;
use App\Domain\Notifikasi\Data\SendResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class LogWhatsAppSender implements WhatsAppSender
{
    public function __construct(
        private readonly string $logChannel = 'whatsapp',
    ) {}

    public function send(string $toE164, string $body): SendResult
    {
        $messageId = 'log-'.Str::ulid();

        Log::channel($this->logChannel)->info('WhatsApp message sent (log driver)', [
            'provider' => 'log',
            'provider_message_id' => $messageId,
            'to' => $toE164,
            'body' => $body,
        ]);

        return new SendResult(
            providerMessageId: $messageId,
            provider: 'log',
        );
    }
}
