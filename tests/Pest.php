<?php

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
