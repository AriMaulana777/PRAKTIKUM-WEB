<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Budi Santoso', 'phone' => '081200000001', 'type' => 'umum'],
            ['name' => 'Siti Aminah', 'phone' => '081200000002', 'type' => 'umum'],
            ['name' => 'Hotel Grand Mulia', 'phone' => '0542000003', 'type' => 'korporat',
                'address' => 'Jl. Sudirman No. 10'],
            ['name' => 'Rina Wulandari', 'phone' => '081200000004', 'type' => 'member'],
            ['name' => 'Kos Mahasiswa Sejahtera', 'phone' => '081200000005',
                'type' => 'korporat', 'address' => 'Jl. Pendidikan No. 5'],
        ];

        foreach ($rows as $row) {
            Customer::updateOrCreate(
                ['phone' => $row['phone']],
                $row + ['is_active' => true]
            );
        }
    }
}
