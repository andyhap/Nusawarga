<?php

namespace App\Domain\Warga\Models;

use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $created_by
 * @property string $original_filename
 * @property string $file_format
 * @property ResidentImportBatchStatus $status
 * @property int $total_rows
 * @property int $households_count
 * @property int $residents_count
 * @property string|null $source_file_path
 * @property CarbonImmutable|null $source_expires_at
 * @property string|null $credential_token_hash
 * @property string|null $credential_file_path
 * @property CarbonImmutable|null $credential_expires_at
 * @property CarbonImmutable|null $credential_downloaded_at
 * @property CarbonImmutable|null $committed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $creator
 */
#[Fillable([
    'public_id',
    'created_by',
    'original_filename',
    'file_format',
    'status',
    'total_rows',
    'households_count',
    'residents_count',
    'source_file_path',
    'source_expires_at',
    'credential_token_hash',
    'credential_file_path',
    'credential_expires_at',
    'credential_downloaded_at',
    'committed_at',
])]
#[Hidden([
    'source_file_path',
    'credential_token_hash',
    'credential_file_path',
])]
class ResidentImportBatch extends Model
{
    protected $table = 'resident_import_batches';

    protected static function booted(): void
    {
        static::creating(function (self $batch): void {
            $publicId = $batch->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $batch->public_id = (string) Str::ulid();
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
            'created_by' => 'integer',
            'status' => ResidentImportBatchStatus::class,
            'total_rows' => 'integer',
            'households_count' => 'integer',
            'residents_count' => 'integer',
            'source_expires_at' => 'immutable_datetime',
            'credential_expires_at' => 'immutable_datetime',
            'credential_downloaded_at' => 'immutable_datetime',
            'committed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
