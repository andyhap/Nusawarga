<?php

namespace Database\Seeders;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Models\CashCategory;
use Illuminate\Database\Seeder;

class CashCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Sumbangan Warga', 'direction' => CashDirection::Masuk],
            ['name' => 'Bantuan / Hibah', 'direction' => CashDirection::Masuk],
            ['name' => 'Pemasukan Lain-lain', 'direction' => CashDirection::Masuk],
            ['name' => 'Kebersihan & Pengangkutan Sampah', 'direction' => CashDirection::Keluar],
            ['name' => 'Keamanan & Ronda', 'direction' => CashDirection::Keluar],
            ['name' => 'Operasional & Administrasi RT', 'direction' => CashDirection::Keluar],
            ['name' => 'Kegiatan & Sosial Warga', 'direction' => CashDirection::Keluar],
            ['name' => 'Perbaikan & Pemeliharaan Fasilitas', 'direction' => CashDirection::Keluar],
            ['name' => 'Pengeluaran Lain-lain', 'direction' => CashDirection::Keluar],
        ];

        foreach ($categories as $category) {
            CashCategory::query()->firstOrCreate(
                [
                    'name' => $category['name'],
                    'direction' => $category['direction']->value,
                ],
                [
                    'is_active' => true,
                ],
            );
        }
    }
}
