<?php

namespace App\Livewire\Production;

use App\Actions\Orders\ChangeItemStatus;
use App\Actions\Orders\HandoverOrder;
use App\Enums\ItemStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use App\Livewire\Concerns\Notifies;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Produksi')]
class Board extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: 'queue')]
    public string $tab = 'queue';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $date = '';

    /** @var array<int, string> status tujuan per item */
    public array $to = [];

    /** @var array<int, string> catatan per item */
    public array $notes = [];

    /** @var array<int, bool> serahkan sebagai piutang, per order */
    public array $receivable = [];

    public function boot(): void
    {
        Gate::authorize('production.view');
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->resetErrorBag();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function changeStatus(int $itemId, ChangeItemStatus $action): void
    {
        $item = OrderItem::with('order')->findOrFail($itemId);
        Gate::authorize('updateProduction', $item->order);

        $target = ItemStatus::tryFrom($this->to[$itemId] ?? '') ?? ($item->status->allowedNext()[0] ?? null);

        if (!$target) {
            $this->addError("item.$itemId", 'Tidak ada perubahan status yang tersedia.');

            return;
        }

        try {
            $action->handle(auth()->user(), $item, $target, $this->notes[$itemId] ?? null);
        } catch (ValidationException $e) {
            $this->addError("item.$itemId", collect($e->errors())->flatten()->first());

            return;
        }

        unset($this->to[$itemId], $this->notes[$itemId]);
        $this->resetErrorBag("item.$itemId");
        $this->notify('success', 'Status item diperbarui.');
    }

    public function handover(int $orderId, HandoverOrder $action): void
    {
        $order = Order::findOrFail($orderId);
        Gate::authorize('handover', $order);

        try {
            $action->handle(auth()->user(), $order, (bool) ($this->receivable[$orderId] ?? false));
        } catch (ValidationException $e) {
            $this->addError("order.$orderId", collect($e->errors())->flatten()->first());

            return;
        }

        $this->notify('success', "Order {$order->order_number} diserahkan kepada pelanggan.");
    }

    public function render(BranchContext $branchContext)
    {
        $branchId = $branchContext->id();
        $tab = in_array($this->tab, ['queue', 'qc', 'ready'], true) ? $this->tab : 'queue';
        $status = ItemStatus::tryFrom($this->status);
        $date = $this->date && strtotime($this->date) ? $this->date : null;

        $open = fn ($q) => $q->where('branch_id', $branchId)->whereIn('status', ['received', 'in_process']);

        $counts = [
            'queue' => OrderItem::whereHas('order', $open)->whereNotIn('status', ['quality_check', 'ready'])->count(),
            'qc' => OrderItem::whereHas('order', $open)->where('status', 'quality_check')->count(),
            'ready' => Order::where('branch_id', $branchId)->where('status', 'ready')->count(),
        ];

        $items = null;
        $orders = null;

        if ($tab === 'ready') {
            $orders = Order::with(['customer', 'items'])
                ->where('branch_id', $branchId)->where('status', 'ready')
                ->orderBy('estimated_completion_at')->get();
        } else {
            $items = OrderItem::with('order.customer')
                ->whereHas('order', fn ($q) => $open($q)->when($date, fn ($w) => $w->whereDate('received_at', $date)))
                ->when($tab === 'qc',
                    fn ($q) => $q->where('status', 'quality_check'),
                    fn ($q) => $q->whereNotIn('status', ['quality_check', 'ready']))
                ->when($status && $tab === 'queue', fn ($q) => $q->where('status', $status->value))
                ->orderBy('order_id')->orderBy('id')
                ->paginate(20);
        }

        return view('livewire.production.board', compact('tab', 'counts', 'items', 'orders'));
    }
}
