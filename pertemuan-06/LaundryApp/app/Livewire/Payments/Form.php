<?php

namespace App\Livewire\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\CashSessionService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pembayaran')]
class Form extends Component
{
    #[Locked]
    public int $orderId;

    /** Dibuat sekali saat halaman dibuka: kirim ulang (retry/klik ganda) tidak membuat pembayaran ganda. */
    #[Locked]
    public string $idempotencyKey = '';

    public $amount = '';

    public $methodId = '';

    public string $reference = '';

    public string $notes = '';

    public function mount(Order $order)
    {
        Gate::authorize('pay', $order);

        $this->orderId = $order->id;

        if ($order->status === OrderStatus::Cancelled || $order->payment_status === PaymentStatus::Paid) {
            session()->flash('error', 'Order ini tidak dapat menerima pembayaran (sudah lunas atau dibatalkan).');

            return $this->redirectRoute('orders.show', $order);
        }

        $this->idempotencyKey = (string) Str::uuid();
        $this->amount = $order->remaining;
    }

    private function order(): Order
    {
        $order = Order::with('customer')->findOrFail($this->orderId);
        Gate::authorize('pay', $order);

        return $order;
    }

    public function save(PaymentService $payments)
    {
        $order = $this->order();

        $this->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'methodId' => ['required', 'integer', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['amount' => 'nominal', 'methodId' => 'metode pembayaran']);

        try {
            $payment = $payments->recordPayment($order, [
                'amount' => (int) $this->amount,
                'payment_method_id' => (int) $this->methodId,
                'reference_number' => $this->reference ?: null,
                'notes' => $this->notes ?: null,
                'idempotency_key' => $this->idempotencyKey,
            ], auth()->id());
        } catch (ValidationException $e) {
            $map = ['payment_method_id' => 'methodId'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }

            return;
        }

        session()->flash(
            $payment->wasRecentlyCreated ? 'success' : 'info',
            $payment->wasRecentlyCreated
                ? "Pembayaran {$payment->payment_number} tercatat."
                : 'Pembayaran ini sudah tercatat sebelumnya (permintaan ulang diabaikan, tidak ada pembayaran ganda).'
        );

        return $this->redirectRoute('orders.show', $order);
    }

    public function render()
    {
        $order = $this->order();

        return view('livewire.payments.form', [
            'order' => $order,
            'methods' => PaymentMethod::where('is_active', true)->orderBy('name')->get(),
            'session' => app(CashSessionService::class)->current(auth()->user(), $order->branch_id),
        ]);
    }
}
