<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentRequestLog;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Shared\Settings\AppSettings;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Models\User;

final class DocumentRequestPresenter
{
    public const int MAX_ATTACHMENTS = 3;

    public const int MAX_ATTACHMENT_KB = 2048;

    /** @var list<string> */
    public const array ALLOWED_ATTACHMENT_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    /**
     * @return array{max_files: int, max_kb: int, mimes: list<string>}
     */
    public function uploadRules(): array
    {
        return [
            'max_files' => self::MAX_ATTACHMENTS,
            'max_kb' => self::MAX_ATTACHMENT_KB,
            'mimes' => self::ALLOWED_ATTACHMENT_MIMES,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toResidentListItem(DocumentRequest $request): array
    {
        $applicantName = $this->resolveApplicantName($request);

        return [
            'public_id' => $request->public_id,
            'jenis' => [
                'public_id' => $request->documentType->public_id,
                'code' => $request->documentType->code,
                'name' => $request->documentType->name,
            ],
            'kind' => $request->kind->value,
            'status' => $request->status->value,
            'status_note' => $request->status_note,
            'letter_number' => $request->letter_number,
            'applicant_name' => $applicantName,
            'purpose' => $request->purpose,
            'forwarded_to_rw_at' => $request->forwarded_to_rw_at?->setTimezone('Asia/Makassar')->toIso8601String(),
            'created_at' => $request->created_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
            'updated_at' => $request->updated_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toResidentShowProps(DocumentRequest $request, User $viewer): array
    {
        $request->loadMissing([
            'documentType.fields',
            'applicant',
            'household',
            'attachments',
            'logs.actor.userRoles',
        ]);

        $isRevision = $request->status === DocumentRequestStatus::PerluPerbaikan;
        $formSchema = null;

        if ($isRevision) {
            $formSchema = [
                'fields' => $request->documentType->fields->map(static fn (DocumentTypeField $field): array => [
                    'key' => $field->key,
                    'label' => $field->label,
                    'input_type' => $field->input_type->value,
                    'options' => $field->options,
                    'is_required' => $field->is_required,
                    'max_length' => $field->max_length,
                ])->values()->all(),
                'attachment_policy' => $request->documentType->attachment_policy->value,
                'upload_rules' => $this->uploadRules(),
            ];
        }

        return [
            'pengajuan' => [
                'public_id' => $request->public_id,
                'jenis' => [
                    'code' => $request->documentType->code,
                    'name' => $request->documentType->name,
                ],
                'kind' => $request->kind->value,
                'status' => $request->status->value,
                'status_note' => $request->status_note,
                'letter_number' => $request->letter_number,
                'pemohon' => [
                    'nama' => $this->resolveApplicantName($request),
                    'hubungan' => $this->resolveApplicantRelationship($request),
                    'nik' => $this->resolveApplicantMaskedNik($request),
                ],
                'purpose' => $request->purpose,
                'fields' => $this->formatFieldValues($request),
                'lampiran' => $this->formatAttachments($request),
                'forwarded_to_rw_at' => $request->forwarded_to_rw_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                'forwarded_note' => $request->forwarded_note,
                'pickup_instructions' => $request->status === DocumentRequestStatus::SiapDiambil
                    ? $this->settings->pickupInstructions()
                    : null,
                'created_at' => $request->created_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
                'timeline' => $this->formatTimeline($request, $viewer, forPengurus: false),
            ],
            'form_schema' => $formSchema,
            'can' => [
                'resubmit' => $isRevision && $viewer->belongsToHousehold($request->household_id),
                'cancel' => $request->status->canBeCancelledByResident() && $viewer->belongsToHousehold($request->household_id),
                'preview' => $request->status->canBePrintedOrPreviewed(),
                'request_copy' => $request->status->canRequestCopy()
                    && $viewer->belongsToHousehold($request->household_id)
                    && $request->household->status === HouseholdStatus::Aktif,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPengurusListItem(DocumentRequest $request): array
    {
        return [
            'public_id' => $request->public_id,
            'jenis' => [
                'public_id' => $request->documentType->public_id,
                'code' => $request->documentType->code,
                'name' => $request->documentType->name,
            ],
            'kind' => $request->kind->value,
            'status' => $request->status->value,
            'status_note' => $request->status_note,
            'letter_number' => $request->letter_number,
            'applicant_name' => $this->resolveApplicantName($request),
            'household_public_id' => $request->household->public_id,
            'household_address' => $request->household->address,
            'purpose' => $request->purpose,
            'printed_count' => $request->printed_count,
            'forwarded_to_rw_at' => $request->forwarded_to_rw_at?->setTimezone('Asia/Makassar')->toIso8601String(),
            'created_at' => $request->created_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
            'updated_at' => $request->updated_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPengurusShowProps(DocumentRequest $request, User $viewer): array
    {
        $request->loadMissing([
            'documentType.fields',
            'applicant',
            'household',
            'attachments',
            'approver',
            'logs.actor.userRoles',
            'whatsappMessages',
        ]);

        $snapshot = $request->applicant_snapshot;
        $isSnapshot = is_array($snapshot);

        $pemohon = $isSnapshot
            ? [
                'from_snapshot' => true,
                'nama' => (string) ($snapshot['full_name'] ?? $request->applicant->full_name),
                'nik' => ApplicantSnapshotBuilder::maskedNik($snapshot),
                'no_kk' => ApplicantSnapshotBuilder::maskedKkNumber($snapshot),
                'hubungan' => (string) ($snapshot['family_relationship'] ?? $request->applicant->family_relationship->value),
                'tempat_lahir' => (string) ($snapshot['birth_place'] ?? $request->applicant->birth_place),
                'tanggal_lahir' => (string) ($snapshot['birth_date'] ?? $request->applicant->birth_date->toDateString()),
                'jenis_kelamin' => (string) ($snapshot['gender'] ?? $request->applicant->gender->value),
                'agama' => (string) ($snapshot['religion'] ?? $request->applicant->religion->value),
                'status_perkawinan' => (string) ($snapshot['marital_status'] ?? $request->applicant->marital_status->value),
                'pekerjaan' => (string) ($snapshot['occupation'] ?? $request->applicant->occupation),
                'kewarganegaraan' => (string) ($snapshot['citizenship'] ?? $request->applicant->citizenship->value),
                'alamat' => (string) ($snapshot['address'] ?? $request->household->address),
                'whatsapp_number' => is_string($snapshot['whatsapp_number'] ?? null) ? $snapshot['whatsapp_number'] : null,
            ]
            : [
                'from_snapshot' => false,
                'nama' => $request->applicant->full_name,
                'nik' => $request->applicant->maskedNik(),
                'no_kk' => $request->household->maskedKkNumber(),
                'hubungan' => $request->applicant->family_relationship->value,
                'tempat_lahir' => $request->applicant->birth_place,
                'tanggal_lahir' => $request->applicant->birth_date->toDateString(),
                'jenis_kelamin' => $request->applicant->gender->value,
                'agama' => $request->applicant->religion->value,
                'status_perkawinan' => $request->applicant->marital_status->value,
                'pekerjaan' => $request->applicant->occupation,
                'kewarganegaraan' => $request->applicant->citizenship->value,
                'alamat' => $request->household->address,
                'whatsapp_number' => $request->household->whatsapp_number,
            ];

        $isSekretaris = $viewer->isSekretaris();
        $isKetua = $viewer->isKetua();
        $status = $request->status;
        /** @var WhatsAppMessage|null $latestWa */
        $latestWa = $request->whatsappMessages->first();

        return [
            'pengajuan' => [
                'public_id' => $request->public_id,
                'household_public_id' => $request->household->public_id,
                'is_own_household' => $viewer->belongsToHousehold($request->household_id),
                'jenis' => [
                    'public_id' => $request->documentType->public_id,
                    'code' => $request->documentType->code,
                    'name' => $request->documentType->name,
                ],
                'kind' => $request->kind->value,
                'status' => $status->value,
                'status_note' => $request->status_note,
                'letter_number' => $request->letter_number,
                'approved_by_label' => $request->approver?->displayName(),
                'approved_at' => $request->approved_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                'printed_count' => $request->printed_count,
                'forwarded_to_rw_at' => $request->forwarded_to_rw_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                'forwarded_note' => $request->forwarded_note,
                'pemohon' => $pemohon,
                'purpose' => $request->purpose,
                'fields' => $this->formatFieldValues($request),
                'lampiran' => $this->formatAttachments($request),
                'created_at' => $request->created_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
                'timeline' => $this->formatTimeline($request, $viewer, forPengurus: true),
                'whatsapp_terakhir' => $latestWa !== null ? [
                    'public_id' => $latestWa->public_id,
                    'to_number' => $latestWa->to_number,
                    'template_key' => $latestWa->template_key,
                    'status' => $latestWa->status->value,
                    'attempts' => $latestWa->attempts,
                    'last_error' => $latestWa->last_error,
                    'sent_at' => $latestWa->sent_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                    'created_at' => $latestWa->created_at?->setTimezone('Asia/Makassar')->toIso8601String() ?? '',
                    'can' => [
                        'resend' => $viewer->can('resend', $latestWa),
                    ],
                ] : null,
            ],
            'can' => [
                'verify' => $isSekretaris && $status === DocumentRequestStatus::Diajukan,
                'request_revision' => $isSekretaris && $status === DocumentRequestStatus::Diajukan,
                'reject' => ($isSekretaris && $status === DocumentRequestStatus::Diajukan)
                    || ($isKetua && $status === DocumentRequestStatus::Diverifikasi),
                'approve' => $isKetua && $status === DocumentRequestStatus::Diverifikasi,
                'print' => $isSekretaris && $status->canBePrintedOrPreviewed(),
                'preview' => ($isSekretaris || $isKetua) && $status->canBePrintedOrPreviewed(),
                'mark_ready' => $isSekretaris && $status === DocumentRequestStatus::Dicetak,
                'mark_picked_up' => $isSekretaris && $status === DocumentRequestStatus::SiapDiambil,
                'mark_forwarded_to_rw' => $isSekretaris && $status->canBeForwardedToRw(),
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, value: string|null}>
     */
    private function formatFieldValues(DocumentRequest $request): array
    {
        $values = $request->field_values;
        $items = [];
        $seenKeys = [];

        foreach ($request->documentType->fields as $field) {
            $raw = $values[$field->key] ?? null;
            $items[] = [
                'key' => $field->key,
                'label' => $field->label,
                'value' => is_scalar($raw) ? (string) $raw : null,
            ];
            $seenKeys[$field->key] = true;
        }

        foreach ($values as $key => $raw) {
            if (isset($seenKeys[$key])) {
                continue;
            }

            $items[] = [
                'key' => (string) $key,
                'label' => (string) $key,
                'value' => is_scalar($raw) ? (string) $raw : null,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{id: string, original_name: string, mime: string, size_kb: int, url: string}>
     */
    private function formatAttachments(DocumentRequest $request): array
    {
        return array_values($request->attachments->map(static fn (DocumentAttachment $attachment): array => [
            'id' => $attachment->public_id,
            'original_name' => $attachment->original_name,
            'mime' => $attachment->mime,
            'size_kb' => max(1, (int) ceil($attachment->size_bytes / 1024)),
            'url' => route('files.show', [
                'module' => 'lampiran',
                'publicId' => $attachment->public_id,
            ], false),
        ])->all());
    }

    /**
     * @return list<array{action: string, from_status: string|null, to_status: string|null, actor_label: string, note: string|null, at: string}>
     */
    private function formatTimeline(DocumentRequest $request, User $viewer, bool $forPengurus): array
    {
        return array_values($request->logs->map(static function (DocumentRequestLog $log) use ($viewer, $forPengurus): array {
            $actorLabel = self::resolveActorLabel($log, $viewer, $forPengurus);

            return [
                'action' => $log->action->value,
                'from_status' => $log->from_status,
                'to_status' => $log->to_status,
                'actor_label' => $actorLabel,
                'note' => $log->note,
                'at' => $log->created_at->setTimezone('Asia/Makassar')->toIso8601String(),
            ];
        })->all());
    }

    private static function resolveActorLabel(DocumentRequestLog $log, User $viewer, bool $forPengurus): string
    {
        $actor = $log->actor;

        if ($actor === null) {
            return 'Sistem';
        }

        $roleLabel = match ($log->action) {
            DocumentRequestLogAction::Diajukan,
            DocumentRequestLogAction::DikirimUlang,
            DocumentRequestLogAction::Dibatalkan => $forPengurus ? 'Warga' : 'Anda',
            DocumentRequestLogAction::Disetujui => 'Ketua RT',
            DocumentRequestLogAction::Ditolak => $log->from_status === DocumentRequestStatus::Diverifikasi->value
                ? 'Ketua RT'
                : 'Sekretaris',
            DocumentRequestLogAction::Diverifikasi,
            DocumentRequestLogAction::PerluPerbaikan,
            DocumentRequestLogAction::Cetak,
            DocumentRequestLogAction::CetakUlang,
            DocumentRequestLogAction::SiapDiambil,
            DocumentRequestLogAction::Diambil,
            DocumentRequestLogAction::DiteruskanRw => 'Sekretaris',
        };

        if (! $forPengurus) {
            if ($actor->getKey() === $viewer->getKey() && in_array($log->action, [
                DocumentRequestLogAction::Diajukan,
                DocumentRequestLogAction::DikirimUlang,
                DocumentRequestLogAction::Dibatalkan,
            ], true)) {
                return 'Anda';
            }

            return $roleLabel;
        }

        return "{$roleLabel} ({$actor->username})";
    }

    private function resolveApplicantName(DocumentRequest $request): string
    {
        $snapshot = $request->applicant_snapshot;

        if (is_array($snapshot) && is_string($snapshot['full_name'] ?? null) && $snapshot['full_name'] !== '') {
            return $snapshot['full_name'];
        }

        return $request->applicant->full_name;
    }

    private function resolveApplicantRelationship(DocumentRequest $request): string
    {
        $snapshot = $request->applicant_snapshot;

        if (is_array($snapshot) && is_string($snapshot['family_relationship'] ?? null) && $snapshot['family_relationship'] !== '') {
            return $snapshot['family_relationship'];
        }

        return $request->applicant->family_relationship->value;
    }

    /**
     * @return array{last4: string, masked: string}
     */
    private function resolveApplicantMaskedNik(DocumentRequest $request): array
    {
        $snapshot = $request->applicant_snapshot;

        if (is_array($snapshot) && is_string($snapshot['nik_last4'] ?? null)) {
            return ApplicantSnapshotBuilder::maskedNik($snapshot);
        }

        return $request->applicant->maskedNik();
    }
}
