<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Kiloan' => 'Layanan dihitung per kilogram',
            'Satuan' => 'Layanan dihitung per item',
            'Sepatu' => 'Perawatan sepatu per pasang',
            'Karpet' => 'Pencucian karpet per meter persegi',
        ];

        $ids = [];
        foreach ($categories as $name => $desc) {
            $ids[$name] = ServiceCategory::updateOrCreate(
                ['name' => $name],
                ['description' => $desc, 'is_active' => true]
            )->id;
        }

        // [kategori, kode, nama, unit, harga pusat, min qty, step, estimasi jam]
        $services = [
            ['Kiloan', 'KLN-CS', 'Cuci Setrika Kiloan', 'kg', 8000, 2, 0.1, 48],
            ['Kiloan', 'KLN-ST', 'Setrika Saja', 'kg', 6000, 2, 0.1, 24],
            ['Satuan', 'SAT-KMJ', 'Kemeja', 'pcs', 10000, 1, 1, 48],
            ['Satuan', 'SAT-JAS', 'Jas', 'pcs', 35000, 1, 1, 72],
            ['Sepatu', 'SPT-DC', 'Deep Clean Sepatu', 'pasang', 35000, 1, 1, 72],
            ['Karpet', 'KRP-M2', 'Cuci Karpet m²', 'm2', 25000, 1, 0.5, 96],
        ];

        foreach ($services as [$cat, $code, $name, $unit, $price, $min, $step, $hours]) {
            Service::updateOrCreate(['code' => $code], [
                'category_id' => $ids[$cat],
                'name' => $name,
                'unit' => $unit,
                'base_price' => $price,
                'minimum_quantity' => $min,
                'quantity_step' => $step,
                'estimated_hours' => $hours,
                'is_active' => true,
            ]);
        }
    }
}
