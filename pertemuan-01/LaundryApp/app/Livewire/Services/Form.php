<?php

namespace App\Livewire\Services;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Layanan')]
class Form extends Component
{
    #[Locked]
    public ?int $serviceId = null;

    public $categoryId = '';

    public string $code = '';

    public string $name = '';

    public string $unit = 'kg';

    public $basePrice = 0;

    public $minimumQuantity = 1;

    public $quantityStep = 1;

    public $estimatedHours = 48;

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function mount(?Service $service = null): void
    {
        if ($service?->exists) {
            $this->serviceId = $service->id;
            $this->categoryId = $service->category_id;
            $this->code = $service->code;
            $this->name = $service->name;
            $this->unit = $service->unit;
            $this->basePrice = $service->base_price;
            $this->minimumQuantity = (float) $service->minimum_quantity;
            $this->quantityStep = (float) $service->quantity_step;
            $this->estimatedHours = $service->estimated_hours;
            $this->isActive = $service->is_active;
        }
    }

    public function save()
    {
        $this->validate([
            'categoryId' => ['required', 'integer', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('services', 'code')->ignore($this->serviceId)],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', Rule::in(array_keys(Service::UNITS))],
            'basePrice' => ['required', 'integer', 'min:0', 'max:100000000'],
            'minimumQuantity' => ['required', 'numeric', 'gt:0'],
            'quantityStep' => ['required', 'numeric', 'gt:0'],
            'estimatedHours' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [], [
            'categoryId' => 'kategori', 'code' => 'kode', 'name' => 'nama', 'basePrice' => 'harga pusat',
            'minimumQuantity' => 'minimum jumlah', 'quantityStep' => 'kelipatan jumlah', 'estimatedHours' => 'estimasi jam',
        ]);

        $data = [
            'category_id' => (int) $this->categoryId, 'code' => $this->code, 'name' => $this->name, 'unit' => $this->unit,
            'base_price' => (int) $this->basePrice, 'minimum_quantity' => $this->minimumQuantity,
            'quantity_step' => $this->quantityStep, 'estimated_hours' => (int) $this->estimatedHours, 'is_active' => $this->isActive,
        ];

        if ($this->serviceId) {
            $service = Service::findOrFail($this->serviceId);
            $oldPrice = $service->base_price;
            $service->update($data);

            if ($oldPrice !== $service->base_price) {
                AuditLogger::log('service.price_changed', $service, ['base_price' => $oldPrice], ['base_price' => $service->base_price]);
            }
            session()->flash('success', 'Layanan diperbarui.');
        } else {
            $service = Service::create($data);
            AuditLogger::log('service.created', $service, null, ['base_price' => $service->base_price]);
            session()->flash('success', 'Layanan ditambahkan.');
        }

        return $this->redirectRoute('services.index');
    }

    public function render()
    {
        return view('livewire.services.form', [
            'categories' => ServiceCategory::orderBy('name')->get(),
            'units' => Service::UNITS,
        ]);
    }
}
