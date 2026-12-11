<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Ketua awal dibuat lewat `php artisan nusawarga:ketua:assign` (BE-11).
        $this->call([
            DocumentTypeSeeder::class,
            CashCategorySeeder::class,
        ]);
    }
}
