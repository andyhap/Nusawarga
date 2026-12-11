<?php

namespace App\Domain\Notifikasi\Jobs;

use App\Domain\Notifikasi\Contracts\WhatsAppSender;
use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Exceptions\WhatsAppSendException;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Notifikasi\Services\WhatsAppErrorSanitizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Date;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(
        public readonly int $whatsappMessageId,
    ) {
        $this->onQueue('notifications');
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(WhatsAppSender $sender): void
    {
        /** @var WhatsAppMessage|null $message */
        $message = WhatsAppMessage::query()->find($this->whatsappMessageId);

        if ($message === null || $message->status === WhatsAppMessageStatus::Sent) {
            return;
        }

        if ($message->to_number === null || trim($message->to_number) === '') {
            $message->status = WhatsAppMessageStatus::Failed;
            $message->last_error = 'nomor WA kosong';
            $message->save();

            return;
        }

        $message->attempts = $message->attempts + 1;
        $message->save();

        try {
            $result = $sender->send($message->to_number, $message->body);

            $message->status = WhatsAppMessageStatus::Sent;
            $message->provider = $result->provider;
            $message->provider_message_id = $result->providerMessageId;
            $message->last_error = null;
            $message->sent_at = Date::now();
            $message->save();
        } catch (WhatsAppSendException $exception) {
            $message->last_error = WhatsAppErrorSanitizer::sanitize($exception->getMessage());

            if (! $exception->retryable) {
                $message->status = WhatsAppMessageStatus::Failed;
                $message->save();

                return;
            }

            if ($this->attempts() >= $this->tries || $message->attempts >= $this->tries) {
                $message->status = WhatsAppMessageStatus::Failed;
                $message->save();

                if ($this->job !== null) {
                    $this->fail($exception);
                }

                return;
            }

            $message->status = WhatsAppMessageStatus::Queued;
            $message->save();

            throw $exception;
        } catch (Throwable $exception) {
            $message->last_error = WhatsAppErrorSanitizer::sanitize($exception->getMessage());

            if ($this->attempts() >= $this->tries || $message->attempts >= $this->tries) {
                $message->status = WhatsAppMessageStatus::Failed;
            } else {
                $message->status = WhatsAppMessageStatus::Queued;
            }

            $message->save();

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        /** @var WhatsAppMessage|null $message */
        $message = WhatsAppMessage::query()->find($this->whatsappMessageId);

        if ($message === null || $message->status === WhatsAppMessageStatus::Sent) {
            return;
        }

        $message->status = WhatsAppMessageStatus::Failed;

        if ($exception !== null) {
            $message->last_error = WhatsAppErrorSanitizer::sanitize($exception->getMessage());
        }

        $message->save();
    }
}
