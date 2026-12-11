<?php

namespace App\Domain\Shared\Audit;

use App\Domain\Shared\Crypto\BlindIndex;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;

/**
 * Pencatat audit log append-only dengan masking otomatis field sensitif pada before/after.
 */
final class AuditLogger
{
    public const MASK_LAST4 = 'mask_last4';

    public const REDACT = 'redact';

    private const REDACTED_VALUE = '[REDACTED]';

    /**
     * Daftar bawaan field sensitif yang selalu dimasking di seluruh modul.
     *
     * @var array<string, 'mask_last4'|'redact'>
     */
    private const DEFAULT_SENSITIVE_FIELDS = [
        'nik' => self::MASK_LAST4,
        'kk_number' => self::MASK_LAST4,
        'no_kk' => self::MASK_LAST4,
        'nik_encrypted' => self::REDACT,
        'nik_bidx' => self::REDACT,
        'kk_number_encrypted' => self::REDACT,
        'kk_number_bidx' => self::REDACT,
        'password' => self::REDACT,
        'password_confirmation' => self::REDACT,
        'current_password' => self::REDACT,
        'remember_token' => self::REDACT,
        'token' => self::REDACT,
        'secret' => self::REDACT,
        'api_token' => self::REDACT,
        'two_factor_secret' => self::REDACT,
        'two_factor_recovery_codes' => self::REDACT,
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, 'mask_last4'|'redact'>  $extraSensitiveFields
     */
    public function log(
        string $action,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null,
        ?string $actorLabel = null,
        ?string $subjectType = null,
        string|int|null $subjectId = null,
        array $extraSensitiveFields = [],
    ): AuditLog {
        $resolvedActor = $actor ?? $this->resolveAuthenticatedActor();
        $resolvedLabel = $actorLabel ?? $this->resolveActorLabel($resolvedActor);

        $sensitiveFields = $this->resolveSensitiveFields($subject, $extraSensitiveFields);

        $resolvedSubjectType = $subjectType ?? ($subject !== null ? $subject->getMorphClass() : null);
        $resolvedSubjectId = $subjectId !== null
            ? (string) $subjectId
            : ($subject !== null && $subject->getKey() !== null ? (string) $subject->getKey() : null);

        [$ip, $userAgent] = $this->resolveRequestMetadata();

        return AuditLog::query()->create([
            'occurred_at' => Date::now(),
            'actor_user_id' => $resolvedActor?->getKey(),
            'actor_label' => $resolvedLabel !== null ? mb_substr($resolvedLabel, 0, 100) : null,
            'action' => mb_substr($action, 0, 60),
            'subject_type' => $resolvedSubjectType !== null ? mb_substr($resolvedSubjectType, 0, 100) : null,
            'subject_id' => $resolvedSubjectId !== null ? mb_substr($resolvedSubjectId, 0, 64) : null,
            'before' => $before !== null ? $this->maskPayload($before, $sensitiveFields) : null,
            'after' => $after !== null ? $this->maskPayload($after, $sensitiveFields) : null,
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, 'mask_last4'|'redact'>  $sensitiveFields
     * @return array<string, mixed>
     */
    public function maskPayload(array $payload, array $sensitiveFields = []): array
    {
        $rules = array_merge(self::DEFAULT_SENSITIVE_FIELDS, $sensitiveFields);
        $masked = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower($key);

            if ($normalizedKey !== '' && array_key_exists($normalizedKey, $rules)) {
                $masked[$key] = $this->applyMask($value, $rules[$normalizedKey]);

                continue;
            }

            if (is_array($value)) {
                $masked[$key] = $this->maskPayload($value, $rules);

                continue;
            }

            $masked[$key] = $value;
        }

        return $masked;
    }

    /**
     * @param  'mask_last4'|'redact'  $strategy
     */
    private function applyMask(mixed $value, string $strategy): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if ($strategy === self::MASK_LAST4 && (is_string($value) || is_int($value))) {
            $stringValue = (string) $value;

            if (str_starts_with($stringValue, 'v1:')) {
                return self::REDACTED_VALUE;
            }

            return BlindIndex::mask($stringValue);
        }

        return self::REDACTED_VALUE;
    }

    /**
     * @param  array<string, 'mask_last4'|'redact'>  $extraSensitiveFields
     * @return array<string, 'mask_last4'|'redact'>
     */
    private function resolveSensitiveFields(?Model $subject, array $extraSensitiveFields): array
    {
        $modelFields = $subject instanceof HasSensitiveAuditFields
            ? $subject::sensitiveAuditFields()
            : [];

        $merged = array_merge(self::DEFAULT_SENSITIVE_FIELDS, $modelFields, $extraSensitiveFields);

        /** @var array<string, 'mask_last4'|'redact'> $normalized */
        $normalized = [];

        foreach ($merged as $field => $strategy) {
            $normalized[strtolower($field)] = $strategy;
        }

        return $normalized;
    }

    private function resolveAuthenticatedActor(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function resolveActorLabel(?User $actor): ?string
    {
        if ($actor !== null) {
            $username = $actor->getAttribute('username');

            if (is_string($username) && $username !== '') {
                return $username;
            }

            return $actor->email;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return 'artisan';
        }

        return null;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function resolveRequestMetadata(): array
    {
        if (! app()->bound('request')) {
            return [null, null];
        }

        $request = app('request');

        $ip = $request->ip();
        $validIp = is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : null;

        $userAgent = $request->userAgent();
        $trimmedUserAgent = is_string($userAgent) && $userAgent !== ''
            ? mb_substr($userAgent, 0, 255)
            : null;

        return [$validIp, $trimmedUserAgent];
    }
}
