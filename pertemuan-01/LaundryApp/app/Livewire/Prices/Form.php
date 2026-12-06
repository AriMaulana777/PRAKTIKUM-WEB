<?php

namespace App\Livewire\Prices;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Harga Cabang')]
class Form extends Component
{
    #[Locked]
    public ?int $priceId = null;

    public $branchId = '';

    public $serviceId = '';

    public $price = 0;

    public string $effectiveFrom = '';

    public string $effectiveUntil = '';

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function mount(?BranchServicePrice $price = null): void
    {
        if ($price?->exists) {
            $this->priceId = $price->id;
            $this->branchId = $price->branch_id;
            $this->serviceId = $price->service_id;
            $this->price = $price->price;
            $this->effectiveFrom = $price->effective_from->toDateString();
            $this->effectiveUntil = $price->effective_until?->toDateString() ?? '';
            $this->isActive = $price->is_active;
        } else {
            $this->effectiveFrom = today()->toDateString();
        }
    }

    public function save()
    {
        $this->validate([
            'branchId' => ['required', 'integer', 'exists:branches,id'],
            'serviceId' => ['required', 'integer', 'exists:services,id'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'effectiveFrom' => [
                'required', 'date',
                Rule::unique('branch_service_prices', 'effective_from')
                    ->where(fn ($q) => $q->where('branch_id', $this->branchId)->where('service_id', $this->serviceId))
                    ->ignore($this->priceId),
            ],
            'effectiveUntil' => ['nullable', 'date', 'after_or_equal:effectiveFrom'],
        ], [
            'effectiveFrom.unique' => 'Sudah ada harga untuk cabang, layanan, dan tanggal mulai yang sama.',
        ], ['branchId' => 'cabang', 'serviceId' => 'layanan', 'price' => 'harga', 'effectiveFrom' => 'berlaku mulai', 'effectiveUntil' => 'berlaku sampai']);

        $data = [
            'branch_id' => (int) $this->branchId, 'service_id' => (int) $this->serviceId, 'price' => (int) $this->price,
            'effective_from' => $this->effectiveFrom, 'effective_until' => $this->effectiveUntil ?: null, 'is_active' => $this->isActive,
        ];

        if ($this->priceId) {
            $model = BranchServicePrice::findOrFail($this->priceId);
            $old = $model->only(['price', 'effective_from', 'effective_until', 'is_active']);
            $model->update($data);
            AuditLogger::log('price.updated', $model, $old, $model->only(['price', 'effective_from', 'effective_until', 'is_active']), $model->branch_id);
        } else {
            $model = BranchServicePrice::create($data);
            AuditLogger::log('price.created', $model, null, $model->only(['branch_id', 'service_id', 'price', 'effective_from', 'is_active']), $model->branch_id);
        }

        session()->flash('success', 'Harga cabang disimpan.');

        return $this->redirectRoute('prices.index');
    }

    public function render()
    {
        return view('livewire.prices.form', [
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'services' => Service::orderBy('name')->get(),
        ]);
    }
}
