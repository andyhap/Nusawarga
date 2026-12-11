<?php

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Test fungsi (Pest) di Feature memakai TestCase aplikasi dan RefreshDatabase
| pada PostgreSQL `nusawarga_test` (lihat phpunit.xml). Test berbentuk kelas
| tetap mendeklarasikan trait-nya sendiri.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Helper login per peran untuk Feature test Pest.
 *
 * @param  array<string, mixed>  $attributes
 */
function asWarga(array $attributes = []): User
{
    $user = User::factory()->warga()->create($attributes);
    test()->actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asSekretaris(array $attributes = []): User
{
    $user = User::factory()->sekretaris()->create($attributes);
    test()->actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asBendahara(array $attributes = []): User
{
    $user = User::factory()->bendahara()->create($attributes);
    test()->actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asKetua(array $attributes = []): User
{
    $user = User::factory()->ketua()->create($attributes);
    test()->actingAs($user);

    return $user;
}

/**
 * Buat akun dengan satu peran tertentu (tanpa langsung login).
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(Role|string $role, array $attributes = []): User
{
    $resolved = $role instanceof Role ? $role : Role::from($role);

    return match ($resolved) {
        Role::Warga => User::factory()->warga()->create($attributes),
        Role::Sekretaris => User::factory()->sekretaris()->create($attributes),
        Role::Bendahara => User::factory()->bendahara()->create($attributes),
        Role::Ketua => User::factory()->ketua()->create($attributes),
    };
}

/**
 * Buat dan login sebagai akun dengan satu peran tertentu (cocok dipakai bersama dataset `roles.*`).
 *
 * @param  array<string, mixed>  $attributes
 */
function asRole(Role|string $role, array $attributes = []): User
{
    $user = userWithRole($role, $attributes);
    test()->actingAs($user);

    return $user;
}

/**
 * Buat akun dengan gabungan beberapa peran (untuk uji izin union multi-peran).
 *
 * @param  list<Role|string>  $roles
 * @param  array<string, mixed>  $attributes
 */
function userWithRoles(array $roles, array $attributes = []): User
{
    $user = User::factory()->warga()->create($attributes);

    foreach ($roles as $role) {
        $resolved = $role instanceof Role ? $role : Role::from($role);

        if ($resolved === Role::Warga) {
            continue;
        }

        UserRole::query()->firstOrCreate([
            'user_id' => $user->id,
            'role' => $resolved->value,
        ]);
    }

    return $user->load('userRoles');
}

/**
 * Buat dan login sebagai akun dengan gabungan beberapa peran.
 *
 * @param  list<Role|string>  $roles
 * @param  array<string, mixed>  $attributes
 */
function asRoles(array $roles, array $attributes = []): User
{
    $user = userWithRoles($roles, $attributes);
    test()->actingAs($user);

    return $user;
}
