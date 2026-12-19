<?php

namespace Tests\Feature;

use App\Livewire\Cash\Manager;
use App\Livewire\Payments\Form as PaymentForm;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

/** Pertemuan 5: sembilan skenario PaymentFlowTest pada modul, lewat komponen Livewire. */
class PaymentFlowTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function openBjmSession()
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');

        return $this->openCash($kasir, $this->branchBy('BJM')->id);
    }

    private function form(Order $order, int $amount, string $method = 'CASH')
    {
        return Livewire::test(PaymentForm::class, ['order' => $order])
            ->set('amount', $amount)
            ->set('methodId', $this->methodId($method));
    }

    public function test_partial_payment_updates_status(): void
    {
        $this->openBjmSession();
        $order = $this->makeOrder(); // 24.000

        $this->form($order, 10000)->call('save')->assertHasNoErrors();

        $this->assertSame('partial', $order->fresh()->payment_status->value);
        $this->assertSame(10000, $order->fresh()->paidAmount());
    }

    public function test_full_payment_updates_status(): void
    {
        $this->openBjmSession();
        $order = $this->makeOrder();

        $this->form($order, 24000)->call('save')->assertHasNoErrors();

        $this->assertSame('paid', $order->fresh()->payment_status->value);
        $this->assertTrue($order->fresh()->isFullyPaid());
    }

    public function test_idempotency_prevents_duplicate(): void
    {
        $this->openBjmSession();
        $order = $this->makeOrder();

        $form = $this->form($order, 10000);
        $form->call('save');
        $form->call('save');

        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }

    public function test_rejects_overpayment(): void
    {
        $this->openBjmSession();
        $order = $this->makeOrder();

        $this->form($order, 24001)->call('save')->assertHasErrors('amount');

        $this->assertSame(0, Payment::count());
    }

    public function test_cash_payment_requires_open_session(): void
    {
        $order = $this->makeOrder();

        $this->form($order, 10000)->call('save')->assertHasErrors('methodId');

        $this->assertSame(0, Payment::count());
    }

    public function test_non_cash_payment_does_not_require_session(): void
    {
        $order = $this->makeOrder();

        $this->form($order, 10000, 'QRIS')->call('save')->assertHasNoErrors();

        $payment = Payment::firstOrFail();
        $this->assertNull($payment->cash_session_id);
        $this->assertMatchesRegularExpression('/^PAY-BJM-\d{8}-000001$/', $payment->payment_number);
    }

    public function test_close_session_calculates_difference(): void
    {
        $session = $this->openBjmSession();
        $order = $this->makeOrder();
        $this->form($order, 24000)->call('save');

        Livewire::test(Manager::class)
            ->set('physicalCash', 123500)
            ->call('close', $session->id)
            ->assertHasNoErrors();

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertSame(124000, $session->system_cash);
        $this->assertSame(-500, $session->difference);
    }

    public function test_handover_requires_paid(): void
    {
        $this->openBjmSession();
        $order = $this->makeOrder();
        $this->bringOrderToReady($order);
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        $this->post("/production/orders/{$order->id}/handover")->assertSessionHas('error');
        $this->assertSame('ready', $order->fresh()->status->value);

        $this->form($order->fresh(), 24000)->call('save');

        $this->post("/production/orders/{$order->id}/handover")
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('completed', $order->fresh()->status->value);
    }

    public function test_cannot_close_other_kasir_session(): void
    {
        $session = $this->openBjmSession();

        // admin cabang yang sama pun tidak boleh menutup sesi milik kasir
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));

        Livewire::test(Manager::class)
            ->set('physicalCash', 100000)
            ->call('close', $session->id)
            ->assertForbidden();
    }
}
