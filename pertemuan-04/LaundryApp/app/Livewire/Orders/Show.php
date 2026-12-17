<?php

namespace App\Livewire\Orders;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\HandoverOrder;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use App\Livewire\Concerns\Notifies;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail Order')]
class Show extends Component
{
    use Notifies;

    #[Locked]
    public int $orderId;

    public string $cancelReason = '';

    public bool $asReceivable = false;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);
        $this->orderId = $order->id;
    }

    private function order(): Order
    {
        $order = Order::findOrFail($this->orderId);
        Gate::authorize('view', $order);

        return $order;
    }

    public function cancel(CancelOrder $action): void
    {
        $order = $this->order();
        Gate::authorize('cancel', $order);

        $this->validate(['cancelReason' => ['required', 'string', 'min:3', 'max:500']], [], ['cancelReason' => 'alasan']);

        try {
            $action->handle(auth()->user(), $order, $this->cancelReason);
        } catch (ValidationException $e) {
            $this->addError('cancelReason', collect($e->errors())->flatten()->first());

            return;
        }

        $this->reset('cancelReason');
        $this->notify('success', 'Order dibatalkan.');
    }

    public function handover(HandoverOrder $action): void
    {
        $order = $this->order();
        Gate::authorize('handover', $order);

        try {
            $action->handle(auth()->user(), $order, $this->asReceivable);
        } catch (ValidationException $e) {
            $this->addError('handover', collect($e->errors())->flatten()->first());

            return;
        }

        $this->notify('success', 'Cucian diserahkan kepada pelanggan. Order selesai.');
    }

    public function render()
    {
        $order = $this->order();
        $order->load(['customer', 'branch', 'createdBy', 'items.service.category', 'items.histories.user', 'payments.method', 'payments.receiver', 'complaints']);

        return view('livewire.orders.show', compact('order'));
    }
}
