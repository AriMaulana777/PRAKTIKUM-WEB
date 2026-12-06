<?php

namespace App\Services;

use App\Models\BranchServicePrice;
use App\Models\Service;
use Carbon\CarbonInterface;

class PricingService
{
    /**
     * Harga yang berlaku: harga cabang (aktif & dalam periode efektif) menimpa
     * harga pusat (services.base_price). Nilai dalam rupiah (integer).
     */
    public function priceFor(int $branchId, int $serviceId, ?CarbonInterface $at = null): int
    {
        $row = $this->currentBranchPrice($branchId, $serviceId, $at);

        if ($row && $row->is_active) {
            return (int) $row->price;
        }

        return (int) Service::whereKey($serviceId)->value('base_price');
    }

    /**
     * Layanan tersedia bila layanan dan kategorinya aktif, dan cabang tidak
     * menonaktifkannya (baris harga cabang yang sedang berlaku berstatus nonaktif).
     */
    public function isAvailable(int $branchId, int $serviceId, ?CarbonInterface $at = null): bool
    {
        $service = Service::with('category')->find($serviceId);

        if (!$service || !$service->is_active || !$service->category?->is_active) {
            return false;
        }

        $row = $this->currentBranchPrice($branchId, $serviceId, $at);

        return !($row && !$row->is_active);
    }

    private function currentBranchPrice(int $branchId, int $serviceId, ?CarbonInterface $at): ?BranchServicePrice
    {
        $date = ($at ?? now())->toDateString();

        return BranchServicePrice::query()
            ->where('branch_id', $branchId)
            ->where('service_id', $serviceId)
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date);
            })
            ->orderByDesc('effective_from')
            ->first();
    }
}
