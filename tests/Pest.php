<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Test fungsi (Pest) di Feature memakai TestCase aplikasi dan RefreshDatabase
| pada PostgreSQL `nusawarga_test` (lihat phpunit.xml). Test berbentuk kelas
| tetap mendeklarasikan trait-nya sendiri.
|
| Helper login per peran (asWarga(), asSekretaris(), ...) ditambahkan di BE-10,
| setelah tabel user_roles ada.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
