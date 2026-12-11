<?php

namespace Database\Factories;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $suffix = Str::lower(Str::random(6));

        return [
            'public_id' => (string) Str::ulid(),
            'household_id' => null,
            'username' => "warga_{$suffix}",
            'password' => static::$password ??= Hash::make('password123'),
            'must_change_password' => false,
            'is_active' => true,
            'last_login_at' => null,
            'password_changed_at' => Date::now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if (! $user->userRoles()->exists()) {
                UserRole::query()->create([
                    'user_id' => $user->getKey(),
                    'role' => Role::Warga,
                    'assigned_by' => null,
                    'assigned_at' => Date::now(),
                ]);

                $user->load('userRoles');
            }
        });
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => [
            'must_change_password' => true,
            'password_changed_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function withRole(Role ...$roles): static
    {
        return $this->afterCreating(function (User $user) use ($roles): void {
            $allRoles = [Role::Warga, ...$roles];

            foreach ($allRoles as $role) {
                UserRole::query()->firstOrCreate(
                    [
                        'user_id' => $user->getKey(),
                        'role' => $role->value,
                    ],
                    [
                        'assigned_by' => null,
                        'assigned_at' => Date::now(),
                    ],
                );
            }

            $user->load('userRoles');
        });
    }

    public function warga(): static
    {
        return $this->withRole(Role::Warga);
    }

    public function sekretaris(): static
    {
        return $this->withRole(Role::Sekretaris);
    }

    public function bendahara(): static
    {
        return $this->withRole(Role::Bendahara);
    }

    public function ketua(): static
    {
        return $this->withRole(Role::Ketua);
    }
}
