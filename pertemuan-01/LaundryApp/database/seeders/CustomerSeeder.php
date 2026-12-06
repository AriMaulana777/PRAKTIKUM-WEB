<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['phone' => '081200000001', 'name' => 'Budi Santoso', 'address' => 'Jl. Melati No. 5', 'type' => 'umum'],
            ['phone' => '081200000002', 'name' => 'Siti Aminah', 'address' => 'Jl. Kenanga No. 9', 'type' => 'member'],
            ['phone' => '081200000003', 'name' => 'Hotel Borneo', 'address' => 'Jl. Pasar Baru No. 1', 'type' => 'korporat'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(['phone' => $customer['phone']], $customer);
        }
    }
}
