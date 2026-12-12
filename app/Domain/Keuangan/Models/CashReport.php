<?php

namespace App\Domain\Keuangan\Models;

use App\Domain\Keuangan\Enums\CashReportStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property CarbonImmutable $period_month
 * @property CashReportStatus $status
 * @property array<string, mixed> $snapshot
 * @property int $submitted_by
 * @property CarbonImmutable $submitted_at
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property string|null $rejection_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $submitter
 * @property-read User|null $approver
 */
#[Fillable([
    'public_id',
    'period_month',
    'status',
    'snapshot',
    'submitted_by',
    'submitted_at',
    'approved_by',
    'approved_at',
    'rejection_note',
])]
class CashReport extends Model
{
    protected $table = 'cash_reports';

    protected static function booted(): void
    {
        static::creating(function (self $report): void {
            $publicId = $report->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $report->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'immutable_date',
            'status' => CashReportStatus::class,
            'snapshot' => 'array',
            'submitted_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function periodMonthString(): string
    {
        return $this->period_month->format('Y-m');
    }

    public function isSubmitted(): bool
    {
        return $this->status === CashReportStatus::Diajukan;
    }

    public function isPublished(): bool
    {
        return $this->status === CashReportStatus::Terbit;
    }

    public function isRejected(): bool
    {
        return $this->status === CashReportStatus::Ditolak;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'period_month' => $this->periodMonthString(),
            'status' => $this->status->value,
            'submitted_by' => $this->submitted_by,
            'submitted_at' => $this->submitted_at->toIso8601String(),
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'rejection_note' => $this->rejection_note,
        ];
    }
}
