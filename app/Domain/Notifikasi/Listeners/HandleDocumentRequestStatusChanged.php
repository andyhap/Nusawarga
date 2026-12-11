<?php

namespace App\Domain\Notifikasi\Listeners;

use App\Domain\Akun\Enums\Role;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Notifikasi\Actions\QueueWhatsAppMessage;
use App\Domain\Notifikasi\Notifications\DocumentRequestAwaitingActionNotification;
use App\Domain\Notifikasi\Notifications\DocumentRequestStatusChangedNotification;
use App\Domain\Notifikasi\Services\DocumentWhatsAppTemplateBuilder;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

final class HandleDocumentRequestStatusChanged
{
    public function __construct(
        private readonly DocumentWhatsAppTemplateBuilder $templateBuilder,
        private readonly QueueWhatsAppMessage $queueWhatsAppMessage,
    ) {}

    public function handle(DocumentRequestStatusChanged $event): void
    {
        /** @var DocumentRequest|null $documentRequest */
        $documentRequest = DocumentRequest::query()
            ->with(['household.account', 'applicant', 'documentType'])
            ->find($event->documentRequestId);

        if ($documentRequest === null) {
            return;
        }

        $this->dispatchWhatsAppIfTriggered($documentRequest, $event);
        $this->notifyResidentIfApplicable($documentRequest, $event);
        $this->notifyPengurusIfAwaitingAction($documentRequest, $event);
    }

    private function dispatchWhatsAppIfTriggered(
        DocumentRequest $documentRequest,
        DocumentRequestStatusChanged $event,
    ): void {
        $built = $this->templateBuilder->build($documentRequest, $event->toStatus, $event->note);

        if ($built === null) {
            return;
        }

        $this->queueWhatsAppMessage->handle(
            household: $documentRequest->household,
            templateKey: $built['template_key'],
            body: $built['body'],
            related: $documentRequest,
        );
    }

    private function notifyResidentIfApplicable(
        DocumentRequest $documentRequest,
        DocumentRequestStatusChanged $event,
    ): void {
        $residentStatuses = [
            DocumentRequestStatus::Diverifikasi,
            DocumentRequestStatus::PerluPerbaikan,
            DocumentRequestStatus::Disetujui,
            DocumentRequestStatus::Ditolak,
            DocumentRequestStatus::Dicetak,
            DocumentRequestStatus::SiapDiambil,
            DocumentRequestStatus::Diambil,
        ];

        if (! in_array($event->toStatus, $residentStatuses, true)) {
            return;
        }

        $account = $documentRequest->household->account;

        if ($account === null || ! $account->is_active) {
            return;
        }

        $account->notify(new DocumentRequestStatusChangedNotification(
            documentRequest: $documentRequest,
            toStatus: $event->toStatus,
            note: $event->note,
        ));
    }

    private function notifyPengurusIfAwaitingAction(
        DocumentRequest $documentRequest,
        DocumentRequestStatusChanged $event,
    ): void {
        $targetRole = match ($event->toStatus) {
            DocumentRequestStatus::Diajukan,
            DocumentRequestStatus::Disetujui => Role::Sekretaris,
            DocumentRequestStatus::Diverifikasi => Role::Ketua,
            default => null,
        };

        if ($targetRole === null) {
            return;
        }

        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('userRoles', static function ($query) use ($targetRole): void {
                $query->where('role', $targetRole->value);
            })
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new DocumentRequestAwaitingActionNotification(
                documentRequest: $documentRequest,
                toStatus: $event->toStatus,
                action: $event->action,
            ),
        );
    }
}
