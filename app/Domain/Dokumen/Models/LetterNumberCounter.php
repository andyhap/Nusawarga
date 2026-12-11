<?php

namespace App\Domain\Dokumen\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $year
 * @property int $last_sequence
 * @property CarbonImmutable|null $updated_at
 */
class LetterNumberCounter extends Model
{
    public const CREATED_AT = null;

    protected $table = 'letter_number_counters';

    protected $primaryKey = 'year';

    public $incrementing = false;

    protected $keyType = 'int';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'year',
        'last_sequence',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_sequence' => 'integer',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
