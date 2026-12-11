<?php

namespace App\Domain\Warga\Models;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Audit\HasSensitiveAuditFields;
use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Shared\Crypto\EncryptedWithBlindIndex;
use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Services\IdentifierMasker;
use Carbon\CarbonImmutable;
use Database\Factories\ResidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $household_id
 * @property string $nik
 * @property string $nik_encrypted
 * @property string $nik_bidx
 * @property string $nik_last4
 * @property string $full_name
 * @property string $birth_place
 * @property CarbonImmutable $birth_date
 * @property Gender $gender
 * @property Religion $religion
 * @property MaritalStatus $marital_status
 * @property string $education
 * @property string $occupation
 * @property Citizenship $citizenship
 * @property BloodType $blood_type
 * @property FamilyRelationship $family_relationship
 * @property string $father_name
 * @property string $mother_name
 * @property ResidentStatus $status
 * @property CarbonImmutable|null $status_changed_on
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Household $household
 * @property-read Collection<int, PopulationEvent> $populationEvents
 * @property-read Collection<int, DataChangeRequest> $dataChangeRequests
 */
#[Fillable([
    'public_id',
    'household_id',
    'nik',
    'full_name',
    'birth_place',
    'birth_date',
    'gender',
    'religion',
    'marital_status',
    'education',
    'occupation',
    'citizenship',
    'blood_type',
    'family_relationship',
    'father_name',
    'mother_name',
    'status',
    'status_changed_on',
])]
#[Hidden([
    'nik_encrypted',
    'nik_bidx',
])]
class Resident extends Model implements HasSensitiveAuditFields, HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    /** @use HasFactory<ResidentFactory> */
    use HasFactory;

    protected $table = 'residents';

    protected static function booted(): void
    {
        static::creating(function (self $resident): void {
            $publicId = $resident->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $resident->public_id = (string) Str::ulid();
            }
        });
    }

    protected static function newFactory(): ResidentFactory
    {
        return ResidentFactory::new();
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
            'household_id' => 'integer',
            'nik' => EncryptedWithBlindIndex::class,
            'birth_date' => 'immutable_date',
            'gender' => Gender::class,
            'religion' => Religion::class,
            'marital_status' => MaritalStatus::class,
            'citizenship' => Citizenship::class,
            'blood_type' => BloodType::class,
            'family_relationship' => FamilyRelationship::class,
            'status' => ResidentStatus::class,
            'status_changed_on' => 'immutable_date',
        ];
    }

    /**
     * @return array<string, 'mask_last4'|'redact'>
     */
    public static function sensitiveAuditFields(): array
    {
        return [
            'nik' => AuditLogger::MASK_LAST4,
            'nik_encrypted' => AuditLogger::REDACT,
            'nik_bidx' => AuditLogger::REDACT,
        ];
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return HasMany<PopulationEvent, $this>
     */
    public function populationEvents(): HasMany
    {
        return $this->hasMany(PopulationEvent::class, 'resident_id');
    }

    /**
     * @return HasMany<DataChangeRequest, $this>
     */
    public function dataChangeRequests(): HasMany
    {
        return $this->hasMany(DataChangeRequest::class, 'resident_id');
    }

    /**
     * @return array{last4: string, masked: string}
     */
    public function maskedNik(): array
    {
        return IdentifierMasker::fromLast4($this->nik_last4);
    }

    /**
     * Snapshot aman untuk audit log (tanpa NIK plaintext/ciphertext/bidx).
     *
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'household_id' => $this->household_id,
            'nik_last4' => $this->nik_last4,
            'full_name' => $this->full_name,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date->toDateString(),
            'gender' => $this->gender->value,
            'religion' => $this->religion->value,
            'marital_status' => $this->marital_status->value,
            'education' => $this->education,
            'occupation' => $this->occupation,
            'citizenship' => $this->citizenship->value,
            'blood_type' => $this->blood_type->value,
            'family_relationship' => $this->family_relationship->value,
            'father_name' => $this->father_name,
            'mother_name' => $this->mother_name,
            'status' => $this->status->value,
            'status_changed_on' => $this->status_changed_on?->toDateString(),
        ];
    }
}
