<?php

namespace App\Livewire\Orders;

use App\Actions\Orders\CreateOrder;
use App\Models\Customer;
use App\Models\Service;
use App\Services\BranchContext;
use App\Services\PricingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Order Baru')]
class Create extends Component
{
    public ?int $customerId = null;

    public string $customerQuery = '';

    public array $items = [];

    public $discount = 0;

    public $fee = 0;

    public string $notes = '';

    public function boot(): void
    {
        Gate::authorize('orders.create');
    }

    public function mount(): void
    {
        $this->items = [['service_id' => '', 'quantity' => '', 'item_notes' => '']];

        if ($id = (int) request()->query('customer')) {
            $this->customerId = Customer::whereKey($id)->value('id');
        }
    }

    public function addItem(): void
    {
        if (count($this->items) < 50) {
            $this->items[] = ['service_id' => '', 'quantity' => '', 'item_notes' => ''];
        }
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = Customer::whereKey($id)->value('id');
        $this->customerQuery = '';
        $this->resetErrorBag('customerId');
    }

    public function clearCustomer(): void
    {
        $this->customerId = null;
    }

    #[Computed]
    public function customer(): ?Customer
    {
        return $this->customerId ? Customer::find($this->customerId) : null;
    }

    #[Computed]
    public function customerResults()
    {
        $q = trim($this->customerQuery);

        if ($this->customerId || mb_strlen($q) < 2) {
            return collect();
        }

        return Customer::where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
            ->orderBy('name')->limit(8)->get();
    }

    /** Layanan yang tersedia di cabang aktif beserta harga yang berlaku (dihitung di server). */
    #[Computed]
    public function services()
    {
        $branchId = app(BranchContext::class)->id();
        $pricing = app(PricingService::class);

        return Service::with('category')->where('is_active', true)->orderBy('name')->get()
            ->filter(fn (Service $s) => $pricing->isAvailable($branchId, $s->id))
            ->mapWithKeys(fn (Service $s) => [$s->id => [
                'id' => $s->id,
                'name' => $s->name,
                'unit' => $s->unit,
                'price' => $pricing->priceFor($branchId, $s->id),
                'min' => (float) $s->minimum_quantity,
                'step' => (float) $s->quantity_step,
            ]]);
    }

    public function save(CreateOrder $action)
    {
        $this->validate([
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'items.*.item_notes' => ['nullable', 'string', 'max:255'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'fee' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'customerId' => 'pelanggan', 'items' => 'item layanan', 'items.*.service_id' => 'layanan',
            'items.*.quantity' => 'jumlah', 'discount' => 'diskon', 'fee' => 'biaya tambahan',
        ]);

        try {
            $order = $action->handle(auth()->user(), [
                'branch_id' => app(BranchContext::class)->id(),
                'customer_id' => $this->customerId,
                'items' => $this->items,
                'discount_amount' => (int) $this->discount,
                'additional_fee' => (int) $this->fee,
                'notes' => $this->notes ?: null,
            ]);
        } catch (ValidationException $e) {
            $map = ['discount_amount' => 'discount', 'additional_fee' => 'fee', 'customer_id' => 'customerId'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }

            return;
        }

        session()->flash('success', "Order {$order->order_number} berhasil dibuat.");

        return $this->redirectRoute('orders.show', $order);
    }

    public function render()
    {
        // Estimasi tampilan: harga dari server, bukan dari browser.
        $services = $this->services;
        $lines = [];
        $subtotal = 0;

        foreach ($this->items as $i => $item) {
            $s = $services[(int) ($item['service_id'] ?? 0)] ?? null;
            $qty = (float) ($item['quantity'] ?? 0);
            $total = ($s && $qty > 0) ? (int) round($qty * $s['price']) : 0;
            $lines[$i] = ['service' => $s, 'total' => $total];
            $subtotal += $total;
        }

        $total = max(0, $subtotal - (int) $this->discount + (int) $this->fee);

        return view('livewire.orders.create', compact('lines', 'subtotal', 'total'));
    }
}
