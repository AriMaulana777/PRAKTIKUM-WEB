<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'name' => 'Kiloan',
                'description' => 'Laundry sistem kiloan',
                'sort_order' => 1,
                'production_stages' => [
                    'received', 'washing', 'drying', 'ironing',
                    'packing', 'quality_check', 'ready',
                ],
            ],
            [
                'name' => 'Satuan',
                'description' => 'Laundry per item',
                'sort_order' => 2,
                'production_stages' => [
                    'received', 'item_check', 'washing', 'ironing',
                    'packing', 'quality_check', 'ready',
                ],
            ],
            [
                'name' => 'Sepatu',
                'description' => 'Perawatan sepatu',
                'sort_order' => 3,
                'production_stages' => [
                    'received', 'item_check', 'washing', 'drying',
                    'finishing', 'packing', 'quality_check', 'ready',
                ],
            ],
            [
                'name' => 'Karpet',
                'description' => 'Cuci karpet',
                'sort_order' => 4,
                'production_stages' => [
                    'received', 'item_check', 'washing', 'drying',
                    'packing', 'quality_check', 'ready',
                ],
            ],
        ];

        foreach ($rows as $row) {
            ServiceCategory::updateOrCreate(['name' => $row['name']], $row);
        }
    }
}
