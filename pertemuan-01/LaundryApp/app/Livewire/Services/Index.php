<?php

namespace App\Livewire\Services;

use App\Models\Service;
use App\Services\BranchContext;
use App\Services\PricingService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Layanan')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('master.view');
    }

    public function render(PricingService $pricing, BranchContext $branchContext)
    {
        $branchId = $branchContext->id();
        $services = Service::with('category')->orderBy('category_id')->orderBy('name')->get();

        $prices = $services->mapWithKeys(fn (Service $s) => [$s->id => [
            'price' => $pricing->priceFor($branchId, $s->id),
            'available' => $pricing->isAvailable($branchId, $s->id),
        ]]);

        return view('livewire.services.index', compact('services', 'prices'));
    }
}
