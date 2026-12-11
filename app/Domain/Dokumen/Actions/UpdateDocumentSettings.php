<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Services\LetterNumberFormatter;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Settings\AppSettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateDocumentSettings
{
    public function __construct(
        private readonly AppSettings $appSettings,
        private readonly LetterNumberFormatter $letterNumberFormatter,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   letter_number_format: string,
     *   rt_name: string,
     *   rw_name: string,
     *   kelurahan_name: string,
     *   kecamatan_name: string,
     *   kabupaten_name: string,
     *   letterhead_address: string,
     *   pickup_instructions: string
     * }  $data
     * @return array{
     *   letter_number_format: string,
     *   rt_name: string,
     *   rw_name: string,
     *   kelurahan_name: string,
     *   kecamatan_name: string,
     *   kabupaten_name: string,
     *   letterhead_address: string,
     *   pickup_instructions: string
     * }
     */
    public function execute(array $data, User $actor): array
    {
        $formatErrors = $this->letterNumberFormatter->validate($data['letter_number_format']);

        if ($formatErrors !== []) {
            throw ValidationException::withMessages([
                'letter_number_format' => $formatErrors[0],
            ]);
        }

        $payload = [
            AppSettings::KEY_LETTER_NUMBER_FORMAT => trim($data['letter_number_format']),
            AppSettings::KEY_RT_NAME => trim($data['rt_name']),
            AppSettings::KEY_RW_NAME => trim($data['rw_name']),
            AppSettings::KEY_KELURAHAN_NAME => trim($data['kelurahan_name']),
            AppSettings::KEY_KECAMATAN_NAME => trim($data['kecamatan_name']),
            AppSettings::KEY_KABUPATEN_NAME => trim($data['kabupaten_name']),
            AppSettings::KEY_LETTERHEAD_ADDRESS => trim($data['letterhead_address']),
            AppSettings::KEY_PICKUP_INSTRUCTIONS => trim($data['pickup_instructions']),
        ];

        return DB::transaction(function () use ($payload, $actor): array {
            $before = $this->appSettings->documentSettings();

            $this->appSettings->setMany($payload, $actor);

            $after = $this->appSettings->documentSettings();

            $this->auditLogger->log(
                action: 'settings.document_updated',
                subject: null,
                before: $before,
                after: $after,
                actor: $actor,
                subjectType: 'app_settings',
                subjectId: 'document',
            );

            return $after;
        });
    }
}
