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

/**
 * Form "Buat Order Baru" (modul 3, langkah 6). Browser hanya mengirim service_id,
 * quantity, dan item_notes; harga dan subtotal selalu dihitung server.
 */
#[Title('Buat Order Baru')]
class Create extends Component
{
    public $customerId = '';

    public string $estimatedCompletionAt = '';

    public string $notes = '';

    public array $items = [];

    public function boot(): void
    {
        Gate::authorize('orders.create');
    }

    public function mount(): void
    {
        abort_unless(app(BranchContext::class)->id(), 400, 'Cabang aktif tidak ditemukan.');

        $this->estimatedCompletionAt = now()->addHours(48)->format('Y-m-d\TH:i');
        $this->items = [$this->blankItem()];

        // dari halaman Pelanggan Baru (?customer=ID)
        if ($id = (int) request()->query('customer')) {
            $this->customerId = Customer::where('is_active', true)->whereKey($id)->value('id') ?? '';
        }
    }

    private function blankItem(): array
    {
        return ['service_id' => '', 'quantity' => 1, 'item_notes' => ''];
    }

    public function addItem(): void
    {
        if (count($this->items) < 20) {
            $this->items[] = $this->blankItem();
        }
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    #[Computed]
    public function customers()
    {
        return Customer::where('is_active', true)->orderBy('name')->get();
    }

    /** Layanan aktif (kategori aktif) beserta harga cabang aktif (PricingService). */
    #[Computed]
    public function services()
    {
        $branchId = app(BranchContext::class)->id();
        $pricing = app(PricingService::class);

        return Service::with('category')
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Service $s) => [$s->id => [
                'id' => $s->id,
                'name' => $s->name,
                'unit' => $s->unit,
                'minimum_quantity' => (float) $s->minimum_quantity,
                'quantity_step' => (float) $s->quantity_step,
                'price' => $pricing->priceFor($branchId, $s->id),
            ]]);
    }

    public function save(CreateOrder $action)
    {
        $this->validate([
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'estimatedCompletionAt' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.item_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Tambahkan minimal satu item ke order.',
            'items.min' => 'Tambahkan minimal satu item ke order.',
            'items.*.service_id.required' => 'Pilih layanan untuk setiap item.',
            'items.*.quantity.min' => 'Jumlah/berat harus lebih dari nol.',
        ], [
            'customerId' => 'pelanggan', 'estimatedCompletionAt' => 'estimasi selesai', 'notes' => 'catatan order',
        ]);

        try {
            $order = $action->handle(auth()->user(), [
                'branch_id' => app(BranchContext::class)->id(),
                'customer_id' => (int) $this->customerId,
                'items' => $this->items,
                'estimated_completion_at' => $this->estimatedCompletionAt ?: null,
                'notes' => $this->notes ?: null,
            ]);
        } catch (ValidationException $e) {
            $map = ['customer_id' => 'customerId', 'estimated_completion_at' => 'estimatedCompletionAt'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }

            return;
        }

        session()->flash('success', 'Order '.$order->order_number.' berhasil dibuat.');

        return $this->redirectRoute('orders.show', $order);
    }

    public function render()
    {
        // Harga & subtotal hanya untuk tampilan; server menghitung ulang saat simpan.
        $services = $this->services;
        $lines = [];
        $grandTotal = 0;

        foreach ($this->items as $i => $item) {
            $s = $services[(int) ($item['service_id'] ?? 0)] ?? null;
            $qty = (float) ($item['quantity'] ?? 0);
            $unitPrice = $s['price'] ?? 0;
            $subtotal = ($s && $qty > 0) ? (int) round($unitPrice * $qty) : 0;
            $lines[$i] = ['service' => $s, 'unit_price' => $unitPrice, 'subtotal' => $subtotal];
            $grandTotal += $subtotal;
        }

        return view('livewire.orders.create', [
            'lines' => $lines,
            'grandTotal' => $grandTotal,
            'activeBranch' => app(BranchContext::class)->branch(),
        ]);
    }
}
