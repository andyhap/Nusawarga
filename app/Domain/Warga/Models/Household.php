<?php

namespace App\Domain\Warga\Models;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Audit\HasSensitiveAuditFields;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Shared\Crypto\EncryptedWithBlindIndex;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Services\IdentifierMasker;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kk_number
 * @property string $kk_number_encrypted
 * @property string $kk_number_bidx
 * @property string $kk_number_last4
 * @property string $address
 * @property string $rt
 * @property string $rw
 * @property string $village
 * @property string $district
 * @property string $regency
 * @property string $province
 * @property string|null $postal_code
 * @property ResidencyStatus $residency_status
 * @property string|null $whatsapp_number
 * @property CarbonImmutable $registered_on
 * @property CarbonImmutable $billing_start_month
 * @property HouseholdStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Resident> $residents
 * @property-read Collection<int, PopulationEvent> $populationEvents
 * @property-read Collection<int, DataChangeRequest> $dataChangeRequests
 * @property-read Resident|null $headOfFamily
 * @property-read User|null $account
 */
#[Fillable([
    'public_id',
    'kk_number',
    'address',
    'rt',
    'rw',
    'village',
    'district',
    'regency',
    'province',
    'postal_code',
    'residency_status',
    'whatsapp_number',
    'registered_on',
    'billing_start_month',
    'status',
])]
#[Hidden([
    'kk_number_encrypted',
    'kk_number_bidx',
])]
class Household extends Model implements HasSensitiveAuditFields, HouseholdOwned
{
    /** @use HasFactory<HouseholdFactory> */
    use HasFactory;

    protected $table = 'households';

    protected static function booted(): void
    {
        static::creating(function (self $household): void {
            $publicId = $household->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $household->public_id = (string) Str::ulid();
            }
        });
    }

    protected static function newFactory(): HouseholdFactory
    {
        return HouseholdFactory::new();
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
            'kk_number' => EncryptedWithBlindIndex::class,
            'residency_status' => ResidencyStatus::class,
            'registered_on' => 'immutable_date',
            'billing_start_month' => 'immutable_date',
            'status' => HouseholdStatus::class,
        ];
    }

    public function ownerHouseholdId(): ?int
    {
        return $this->exists ? (int) $this->getKey() : null;
    }

    /**
     * @return array<string, 'mask_last4'|'redact'>
     */
    public static function sensitiveAuditFields(): array
    {
        return [
            'kk_number' => AuditLogger::MASK_LAST4,
            'kk_number_encrypted' => AuditLogger::REDACT,
            'kk_number_bidx' => AuditLogger::REDACT,
        ];
    }

    /**
     * @return HasMany<Resident, $this>
     */
    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class, 'household_id');
    }

    /**
     * @return HasMany<PopulationEvent, $this>
     */
    public function populationEvents(): HasMany
    {
        return $this->hasMany(PopulationEvent::class, 'household_id');
    }

    /**
     * @return HasMany<DataChangeRequest, $this>
     */
    public function dataChangeRequests(): HasMany
    {
        return $this->hasMany(DataChangeRequest::class, 'household_id');
    }

    /**
     * @return HasOne<Resident, $this>
     */
    public function headOfFamily(): HasOne
    {
        return $this->hasOne(Resident::class, 'household_id')
            ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
            ->where('status', ResidentStatus::Aktif->value);
    }

    /**
     * @return HasOne<User, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(User::class, 'household_id');
    }

    /**
     * @return array{last4: string, masked: string}
     */
    public function maskedKkNumber(): array
    {
        return IdentifierMasker::fromLast4($this->kk_number_last4);
    }

    /**
     * Snapshot aman untuk audit log (tanpa ciphertext maupun blind index).
     *
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'kk_number_last4' => $this->kk_number_last4,
            'address' => $this->address,
            'rt' => $this->rt,
            'rw' => $this->rw,
            'village' => $this->village,
            'district' => $this->district,
            'regency' => $this->regency,
            'province' => $this->province,
            'postal_code' => $this->postal_code,
            'residency_status' => $this->residency_status->value,
            'whatsapp_number' => $this->whatsapp_number,
            'registered_on' => $this->registered_on->toDateString(),
            'billing_start_month' => $this->billing_start_month->toDateString(),
            'status' => $this->status->value,
        ];
    }
}
