<?php

namespace App\Livewire\BranchPrices;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
            $this->effectiveFrom = $price->effective_from->format('Y-m-d\TH:i');
            $this->effectiveUntil = $price->effective_until?->format('Y-m-d\TH:i') ?? '';
        } else {
            $this->branchId = app(\App\Services\BranchContext::class)->id();
            $this->effectiveFrom = now()->format('Y-m-d\TH:i');
        }
    }

    public function save()
    {
        $data = $this->validate([
            'branchId' => ['required', 'exists:branches,id'],
            'serviceId' => ['required', 'exists:services,id'],
            'price' => ['required', 'integer', 'min:0'],
            'effectiveFrom' => ['required', 'date'],
            'effectiveUntil' => ['nullable', 'date', 'after_or_equal:effectiveFrom'],
        ], [], [
            'branchId' => 'cabang', 'serviceId' => 'layanan', 'price' => 'harga cabang',
            'effectiveFrom' => 'berlaku mulai', 'effectiveUntil' => 'berlaku sampai',
        ]);

        $from = Carbon::parse($data['effectiveFrom']);
        $until = $data['effectiveUntil'] ? Carbon::parse($data['effectiveUntil']) : null;

        // Tolak tumpang tindih tanggal untuk kombinasi cabang + layanan yang sama.
        $overlap = BranchServicePrice::query()
            ->where('branch_id', $data['branchId'])
            ->where('service_id', $data['serviceId'])
            ->when($this->priceId, fn ($q, $id) => $q->where('id', '<>', $id))
            ->when($until, fn ($q) => $q->where('effective_from', '<=', $until))
            ->where(function ($q) use ($from) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', $from);
            })
            ->exists();

        if ($overlap) {
            $this->addError('effectiveFrom', 'Sudah ada harga cabang yang berlaku pada rentang tanggal tersebut.');

            return;
        }

        $payload = [
            'branch_id' => (int) $data['branchId'], 'service_id' => (int) $data['serviceId'], 'price' => (int) $data['price'],
            'effective_from' => $from, 'effective_until' => $until,
        ];

        if ($this->priceId) {
            $model = BranchServicePrice::findOrFail($this->priceId);
            $old = $model->only(['price', 'effective_from', 'effective_until']);
            $model->update($payload);
            AuditLogger::log('price.updated', $model, $old, $model->only(['price', 'effective_from', 'effective_until']), $model->branch_id);
            session()->flash('success', 'Harga cabang diperbarui.');
        } else {
            $model = BranchServicePrice::create($payload);
            AuditLogger::log('price.created', $model, null, $model->only(['branch_id', 'service_id', 'price', 'effective_from']), $model->branch_id);
            session()->flash('success', 'Harga cabang berhasil dibuat.');
        }

        return $this->redirectRoute('branch-prices.index', ['branch_id' => $payload['branch_id']]);
    }

    public function render()
    {
        $editing = (bool) $this->priceId;

        return view('livewire.branch-prices.form', [
            'branches' => Branch::when(!$editing, fn ($q) => $q->where('is_active', true))->orderBy('name')->get(),
            'services' => Service::when(!$editing, fn ($q) => $q->where('is_active', true))->orderBy('name')->get(),
        ]);
    }
}
