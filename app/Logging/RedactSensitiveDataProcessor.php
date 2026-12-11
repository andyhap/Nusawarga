<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Membersihkan NIK/No. KK (16 digit), sandi, token, dan kunci dari log aplikasi
 * sebelum ditulis ke handler (NFR-05, security.md §7).
 */
final class RedactSensitiveDataProcessor implements ProcessorInterface
{
    private const REDACTED = '[REDACTED]';

    private const REDACTED_ID = '[REDACTED_ID]';

    /** @var array<string, true> */
    private const SENSITIVE_KEYS = [
        'nik' => true,
        'nik_encrypted' => true,
        'nik_bidx' => true,
        'kk_number' => true,
        'kk_number_encrypted' => true,
        'kk_number_bidx' => true,
        'no_kk' => true,
        'password' => true,
        'password_confirmation' => true,
        'current_password' => true,
        'remember_token' => true,
        'token' => true,
        'secret' => true,
        'api_token' => true,
        'whatsapp_api_token' => true,
        'whatsapp_message' => true,
        'authorization' => true,
        'cookie' => true,
        'set-cookie' => true,
        'session_id' => true,
        'data_encryption_key' => true,
        'data_encryption_key_previous' => true,
        'blind_index_key' => true,
        'backup_archive_password' => true,
        'r2_secret_access_key' => true,
        'two_factor_secret' => true,
        'two_factor_recovery_codes' => true,
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactString($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        );
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redactArray(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && isset(self::SENSITIVE_KEYS[strtolower($key)])) {
                $sanitized[$key] = self::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redactArray($value);

                continue;
            }

            if (is_string($value)) {
                $sanitized[$key] = $this->redactString($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function redactString(string $value): string
    {
        return (string) preg_replace('/(?<!\d)\d{16}(?!\d)/', self::REDACTED_ID, $value);
    }
}
