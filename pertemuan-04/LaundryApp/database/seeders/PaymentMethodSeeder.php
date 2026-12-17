<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'CASH', 'name' => 'Tunai', 'type' => 'cash', 'sort_order' => 1],
            ['code' => 'TRF-BCA', 'name' => 'Transfer BCA', 'type' => 'transfer', 'sort_order' => 2],
            ['code' => 'TRF-MDR', 'name' => 'Transfer Mandiri', 'type' => 'transfer', 'sort_order' => 3],
            ['code' => 'QRIS', 'name' => 'QRIS', 'type' => 'qris', 'sort_order' => 4],
            ['code' => 'EWALLET', 'name' => 'E-Wallet', 'type' => 'ewallet', 'sort_order' => 5],
        ];

        foreach ($rows as $row) {
            PaymentMethod::updateOrCreate(['code' => $row['code']], $row);
        }
    }
}
