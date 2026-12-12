<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            ['code' => 'BJM', 'name' => 'Cabang Banjarmasin', 'phone' => '0511-111111', 'address' => 'Jl. Contoh No. 1, Banjarmasin'],
            ['code' => 'SMD', 'name' => 'Cabang Samarinda', 'phone' => '0541-222222', 'address' => 'Jl. Contoh No. 2, Samarinda'],
            ['code' => 'BPN', 'name' => 'Cabang Balikpapan', 'phone' => '0542-333333', 'address' => 'Jl. Contoh No. 3, Balikpapan'],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(
                ['code' => $branch['code']],
                $branch + ['timezone' => 'Asia/Makassar', 'is_active' => true]
            );
        }
    }
}
