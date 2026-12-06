<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['code' => 'CASH', 'name' => 'Tunai', 'type' => 'cash'],
            ['code' => 'TRANSFER', 'name' => 'Transfer Bank', 'type' => 'transfer'],
            ['code' => 'QRIS', 'name' => 'QRIS', 'type' => 'qris'],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(['code' => $method['code']], $method + ['is_active' => true]);
        }
    }
}
