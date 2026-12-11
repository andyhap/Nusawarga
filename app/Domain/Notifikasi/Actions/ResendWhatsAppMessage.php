<?php

namespace App\Domain\Notifikasi\Actions;

use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ResendWhatsAppMessage
{
    public function __construct(
        private readonly QueueWhatsAppMessage $queueWhatsAppMessage,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, WhatsAppMessage $original): WhatsAppMessage
    {
        if ($original->status !== WhatsAppMessageStatus::Failed) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pesan WhatsApp berstatus Gagal yang dapat dikirim ulang.',
            ]);
        }

        $original->loadMissing(['household', 'related']);

        return DB::transaction(function () use ($actor, $original): WhatsAppMessage {
            $targetNumber = $original->household->whatsapp_number ?: $original->to_number;

            $resent = $this->queueWhatsAppMessage->handle(
                household: $original->household,
                templateKey: $original->template_key,
                body: $original->body,
                related: $original->related,
                resentFromId: $original->getKey(),
                overrideNumber: $targetNumber,
            );

            $this->auditLogger->log(
                action: 'whatsapp.resent',
                subject: $resent,
                before: null,
                after: $resent->toAuditArray(),
                actor: $actor,
            );

            return $resent;
        });
    }
}
