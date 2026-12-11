<?php

use Illuminate\Support\Facades\DB;

test('test berjalan di PostgreSQL 17 pada database nusawarga_test', function () {
    $connection = DB::connection();

    expect($connection->getDriverName())->toBe('pgsql')
        ->and($connection->getDatabaseName())->toBe('nusawarga_test')
        ->and(DB::scalar('show server_version_num'))->toStartWith('17');
});

test('koneksi test bertindak sebagai nusawarga_owner sehingga objek migrasi dimiliki owner', function () {
    expect(DB::scalar('select current_user'))->toBe('nusawarga_owner');
});

test('ekstensi citext dan pg_trgm terpasang', function () {
    $extensions = DB::table('pg_extension')->pluck('extname')->all();

    expect($extensions)->toContain('citext', 'pg_trgm');
});
