<?php

namespace App\Policies;

use App\Domain\Akun\Enums\Role;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class DocumentRequestPolicy extends HouseholdOwnedPolicy
{
    public function viewAnyPengurus(User $actor): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function viewAsResident(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $documentRequest);
    }

    public function viewAsPengurus(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]);
    }

    public function create(User $actor): bool
    {
        return $actor->household_id !== null;
    }

    public function resubmit(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $documentRequest);
    }

    public function cancel(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $documentRequest);
    }

    public function verify(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function requestRevision(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function reject(User $actor, DocumentRequest $documentRequest): bool
    {
        if (! $actor->hasAnyRole([Role::Sekretaris, Role::Ketua])) {
            return false;
        }

        return match ($documentRequest->status) {
            DocumentRequestStatus::Diajukan => $actor->isSekretaris(),
            DocumentRequestStatus::Diverifikasi => $actor->isKetua(),
            default => true,
        };
    }

    public function approve(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isKetua();
    }

    public function markReady(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function markPickedUp(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function markForwardedToRw(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function print(User $actor, DocumentRequest $documentRequest): bool
    {
        return $actor->isSekretaris();
    }

    public function preview(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOrNotFound(
            $actor,
            $documentRequest,
            allowBypass: $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]),
        );
    }

    public function requestCopy(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $documentRequest);
    }

    public function downloadAttachment(User $actor, DocumentRequest $documentRequest): Response
    {
        return $this->allowOwnOrNotFound(
            $actor,
            $documentRequest,
            allowBypass: $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]),
        );
    }
}
