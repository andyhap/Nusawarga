<?php

namespace App\Domain\Notifikasi\Services;

use App\Domain\Notifikasi\Contracts\WhatsAppSender;
use App\Domain\Notifikasi\Drivers\LogWhatsAppSender;
use InvalidArgumentException;

final class WhatsAppSenderFactory
{
    public static function fromConfig(): WhatsAppSender
    {
        $driver = (string) config('nusawarga.whatsapp.driver', 'log');
        $logChannel = (string) config('nusawarga.whatsapp.log_channel', 'whatsapp');

        return match ($driver) {
            'log' => new LogWhatsAppSender($logChannel),
            default => throw new InvalidArgumentException(
                sprintf('Driver WhatsApp [%s] belum didukung atau belum dikonfigurasi.', $driver),
            ),
        };
    }
}
