<?php

namespace App\Domain\Notifikasi\Contracts;

use App\Domain\Notifikasi\Data\SendResult;
use App\Domain\Notifikasi\Exceptions\WhatsAppSendException;

interface WhatsAppSender
{
    /**
     * @throws WhatsAppSendException
     */
    public function send(string $toE164, string $body): SendResult;
}
