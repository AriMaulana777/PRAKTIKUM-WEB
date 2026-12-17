<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $kiloan = ServiceCategory::where('name', 'Kiloan')->first();
        $satuan = ServiceCategory::where('name', 'Satuan')->first();
        $sepatu = ServiceCategory::where('name', 'Sepatu')->first();
        $karpet = ServiceCategory::where('name', 'Karpet')->first();

        $rows = [
            // Kiloan
            [
                'category_id' => $kiloan->id, 'code' => 'KIL-CS',
                'name' => 'Cuci Setrika Kiloan', 'unit' => 'kg',
                'base_price' => 8000, 'minimum_quantity' => 2,
                'quantity_step' => 0.1, 'estimated_hours' => 48,
            ],
            [
                'category_id' => $kiloan->id, 'code' => 'KIL-CK',
                'name' => 'Cuci Kering Kiloan', 'unit' => 'kg',
                'base_price' => 6000, 'minimum_quantity' => 2,
                'quantity_step' => 0.1, 'estimated_hours' => 48,
            ],
            [
                'category_id' => $kiloan->id, 'code' => 'KIL-SJ',
                'name' => 'Setrika Saja', 'unit' => 'kg',
                'base_price' => 5000, 'minimum_quantity' => 1,
                'quantity_step' => 0.1, 'estimated_hours' => 24,
            ],
            // Satuan
            [
                'category_id' => $satuan->id, 'code' => 'STN-KMJ',
                'name' => 'Kemeja', 'unit' => 'pcs',
                'base_price' => 15000, 'minimum_quantity' => 1,
                'quantity_step' => 1, 'estimated_hours' => 48,
            ],
            [
                'category_id' => $satuan->id, 'code' => 'STN-JAS',
                'name' => 'Jas', 'unit' => 'pcs',
                'base_price' => 35000, 'minimum_quantity' => 1,
                'quantity_step' => 1, 'estimated_hours' => 72,
            ],
            [
                'category_id' => $satuan->id, 'code' => 'STN-BDC',
                'name' => 'Bed Cover', 'unit' => 'pcs',
                'base_price' => 25000, 'minimum_quantity' => 1,
                'quantity_step' => 1, 'estimated_hours' => 48,
            ],
            // Sepatu
            [
                'category_id' => $sepatu->id, 'code' => 'SPT-DC',
                'name' => 'Deep Clean Sepatu', 'unit' => 'pasang',
                'base_price' => 35000, 'minimum_quantity' => 1,
                'quantity_step' => 1, 'estimated_hours' => 72,
            ],
            [
                'category_id' => $sepatu->id, 'code' => 'SPT-RP',
                'name' => 'Repaint Sepatu', 'unit' => 'pasang',
                'base_price' => 75000, 'minimum_quantity' => 1,
                'quantity_step' => 1, 'estimated_hours' => 96,
            ],
            // Karpet
            [
                'category_id' => $karpet->id, 'code' => 'KRP-CU',
                'name' => 'Cuci Karpet', 'unit' => 'm2',
                'base_price' => 15000, 'minimum_quantity' => 1,
                'quantity_step' => 0.5, 'estimated_hours' => 96,
            ],
        ];

        foreach ($rows as $row) {
            Service::updateOrCreate(['code' => $row['code']], $row);
        }
    }
}
