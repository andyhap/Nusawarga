<?php

namespace App\Models;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $household_id
 * @property string $username
 * @property string $password
 * @property bool $must_change_password
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, UserRole> $userRoles
 * @property-read Household|null $household
 */
#[Fillable([
    'public_id',
    'household_id',
    'username',
    'password',
    'must_change_password',
    'is_active',
    'last_login_at',
    'password_changed_at',
])]
#[Hidden(['password'])]
class User extends Authenticatable implements HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            $publicId = $user->getAttribute('public_id');

            if (! is_string($publicId) || $publicId === '') {
                $user->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'household_id' => 'integer',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => Str::lower(trim($value)),
        );
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    /**
     * @return HasMany<UserRole, $this>
     */
    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        $roles = $this->relationLoaded('userRoles')
            ? $this->userRoles
            : $this->userRoles()->get();

        $values = [];

        foreach ($roles as $userRole) {
            $values[] = $userRole->role;
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    public function roleValues(): array
    {
        $order = array_flip(Role::values());
        $values = array_map(static fn (Role $role): string => $role->value, $this->roles());

        usort($values, static fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return array_values(array_unique($values));
    }

    public function hasRole(Role|string $role): bool
    {
        $target = $role instanceof Role ? $role->value : $role;

        return in_array($target, $this->roleValues(), true);
    }

    /**
     * @param  list<Role|string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isPengurus(): bool
    {
        return $this->hasAnyRole(Role::pengurusRoles());
    }

    public function isKetua(): bool
    {
        return $this->hasRole(Role::Ketua);
    }

    public function isSekretaris(): bool
    {
        return $this->hasRole(Role::Sekretaris);
    }

    public function isBendahara(): bool
    {
        return $this->hasRole(Role::Bendahara);
    }

    public function belongsToHousehold(?int $householdId): bool
    {
        return $this->household_id !== null
            && $householdId !== null
            && $this->household_id === $householdId;
    }

    public function minimumPasswordLength(): int
    {
        return $this->isPengurus() ? 8 : 6;
    }

    /**
     * Nama kepala keluarga jika sudah terhubung KK, atau username bila belum.
     */
    public function displayName(): string
    {
        if ($this->household_id === null) {
            return $this->username;
        }

        $household = $this->relationLoaded('household')
            ? $this->household
            : $this->household()->with('headOfFamily:id,household_id,full_name')->first();

        $headName = $household?->headOfFamily?->full_name;

        return is_string($headName) && $headName !== '' ? $headName : $this->username;
    }
}
