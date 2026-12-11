<?php

namespace App\Domain\Informasi\Models;

use App\Domain\Informasi\Enums\EmergencyContactCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property EmergencyContactCategory $category
 * @property string $name
 * @property string $phone
 * @property string|null $address
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'public_id',
    'category',
    'name',
    'phone',
    'address',
    'sort_order',
])]
class EmergencyContact extends Model
{
    protected $table = 'emergency_contacts';

    protected static function booted(): void
    {
        static::creating(function (self $contact): void {
            $publicId = $contact->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $contact->public_id = (string) Str::ulid();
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
            'category' => EmergencyContactCategory::class,
            'sort_order' => 'integer',
        ];
    }

    public function phoneHref(): ?string
    {
        $sanitized = preg_replace('/[^0-9+]/', '', $this->phone) ?? '';

        return $sanitized !== '' ? 'tel:'.$sanitized : null;
    }

    public function whatsappHref(): ?string
    {
        $digits = preg_replace('/\D+/', '', $this->phone) ?? '';

        if (str_starts_with($digits, '08') && strlen($digits) >= 10 && strlen($digits) <= 14) {
            return 'https://wa.me/62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '628') && strlen($digits) >= 11 && strlen($digits) <= 15) {
            return 'https://wa.me/'.$digits;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'public_id' => $this->public_id,
            'category' => $this->category->value,
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'sort_order' => $this->sort_order,
        ];
    }
}
