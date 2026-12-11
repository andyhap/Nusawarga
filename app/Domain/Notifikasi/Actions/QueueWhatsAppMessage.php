<?php

namespace App\Domain\Notifikasi\Actions;

use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Jobs\SendWhatsAppMessage;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Services\WhatsAppNumberNormalizer;
use Illuminate\Database\Eloquent\Model;

final class QueueWhatsAppMessage
{
    public function handle(
        Household $household,
        string $templateKey,
        string $body,
        ?Model $related = null,
        ?int $resentFromId = null,
        ?string $overrideNumber = null,
    ): WhatsAppMessage {
        $rawNumber = $overrideNumber ?? $household->whatsapp_number;
        $normalized = WhatsAppNumberNormalizer::normalize($rawNumber);
        $provider = (string) config('nusawarga.whatsapp.driver', 'log');

        $isMissing = $normalized === null || $normalized === '';
        $isInvalid = ! $isMissing && ! WhatsAppNumberNormalizer::isValidNormalized($normalized);

        if ($isMissing || $isInvalid) {
            /** @var WhatsAppMessage $failed */
            $failed = WhatsAppMessage::query()->create([
                'household_id' => $household->getKey(),
                'to_number' => $isMissing ? null : substr($normalized, 0, 16),
                'template_key' => $templateKey,
                'body' => $body,
                'related_type' => $related?->getMorphClass(),
                'related_id' => $related?->getKey(),
                'status' => WhatsAppMessageStatus::Failed,
                'attempts' => 0,
                'provider' => $provider,
                'last_error' => $isMissing ? 'nomor WA kosong' : 'nomor WA tidak valid',
                'resent_from_id' => $resentFromId,
            ]);

            return $failed;
        }

        /** @var WhatsAppMessage $message */
        $message = WhatsAppMessage::query()->create([
            'household_id' => $household->getKey(),
            'to_number' => $normalized,
            'template_key' => $templateKey,
            'body' => $body,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'status' => WhatsAppMessageStatus::Queued,
            'attempts' => 0,
            'provider' => $provider,
            'resent_from_id' => $resentFromId,
        ]);

        SendWhatsAppMessage::dispatch($message->getKey())->afterCommit();

        return $message;
    }
}
