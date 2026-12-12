<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Kiloan', 'description' => 'Laundry sistem kiloan', 'sort_order' => 1],
            ['name' => 'Satuan', 'description' => 'Laundry per item', 'sort_order' => 2],
            ['name' => 'Sepatu', 'description' => 'Perawatan sepatu',       'sort_order' => 3],
            ['name' => 'Karpet', 'description' => 'Cuci karpet',      'sort_order' => 4],
        ];

        foreach ($rows as $row) {
            ServiceCategory::updateOrCreate(['name' => $row['name']], $row);
        }
    }
}
