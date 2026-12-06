<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BranchServicePriceSeeder extends Seeder
{
    public function run(): void
    {
        $smd = Branch::where('code', 'SMD')->first();
        $bpn = Branch::where('code', 'BPN')->first();

        // Harga khusus cabang: menimpa harga pusat (base_price).
        $special = [
            [$smd, 'KLN-CS', 9000],
            [$smd, 'SPT-DC', 40000],
            [$bpn, 'KLN-CS', 8500],
        ];

        foreach ($special as [$branch, $code, $price]) {
            $service = Service::where('code', $code)->first();

            BranchServicePrice::updateOrCreate(
                ['branch_id' => $branch->id, 'service_id' => $service->id, 'effective_from' => '2026-01-01'],
                ['price' => $price, 'effective_until' => null, 'is_active' => true]
            );
        }
    }
}
