<?php

namespace App\Domain\Dokumen\Models;

use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $request_id
 * @property DocumentRequestLogAction $action
 * @property string|null $from_status
 * @property string|null $to_status
 * @property int|null $actor_id
 * @property string|null $note
 * @property CarbonImmutable $created_at
 * @property-read DocumentRequest $request
 * @property-read User|null $actor
 */
class DocumentRequestLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_request_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'request_id',
        'action',
        'from_status',
        'to_status',
        'actor_id',
        'note',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'action' => DocumentRequestLogAction::class,
            'actor_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DocumentRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
