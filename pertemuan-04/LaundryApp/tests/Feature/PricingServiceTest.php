<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_branch_price_when_active(): void
    {
        $this->seed();

        $smd = Branch::where('code', 'SMD')->first();
        $service = Service::where('code', 'KIL-CS')->first(); // base 8000, SMD 8800

        $price = app(PricingService::class)->priceFor($smd->id, $service->id);

        $this->assertSame(8800, $price);
    }

    public function test_falls_back_to_base_price_when_no_branch_price(): void
    {
        $this->seed();

        $bjm = Branch::where('code', 'BJM')->first();
        $service = Service::where('code', 'KIL-CS')->first();

        $price = app(PricingService::class)->priceFor($bjm->id, $service->id);

        $this->assertSame(8000, $price);
    }

    public function test_expired_branch_price_is_ignored(): void
    {
        $this->seed();

        $bjm = Branch::where('code', 'BJM')->first();
        $service = Service::where('code', 'KIL-CS')->first();

        BranchServicePrice::create([
            'branch_id' => $bjm->id,
            'service_id' => $service->id,
            'price' => 9900,
            'effective_from' => now()->subDays(30),
            'effective_until' => now()->subDays(10), // sudah berakhir
        ]);

        $price = app(PricingService::class)->priceFor($bjm->id, $service->id);

        $this->assertSame(8000, $price);
    }

    public function test_future_branch_price_is_ignored(): void
    {
        $this->seed();

        $bjm = Branch::where('code', 'BJM')->first();
        $service = Service::where('code', 'KIL-CS')->first();

        BranchServicePrice::create([
            'branch_id' => $bjm->id,
            'service_id' => $service->id,
            'price' => 9900,
            'effective_from' => now()->addDays(10), // belum berlaku
            'effective_until' => null,
        ]);

        $price = app(PricingService::class)->priceFor($bjm->id, $service->id);

        $this->assertSame(8000, $price);
    }
}
