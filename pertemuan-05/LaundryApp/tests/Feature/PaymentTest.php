<?php

namespace Tests\Feature;

use App\Services\PaymentService;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Services\CashSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Payments\Form as PaymentForm;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function pay($user, $order, int $amount, ?string $key = null, string $method = 'CASH'): Payment
    {
        return app(PaymentService::class)->recordPayment($order, [
            'amount' => $amount,
            'payment_method_id' => $this->methodId($method),
            'idempotency_key' => $key ?? (string) Str::uuid(),
        ], $user->id);
    }

    public function test_down_payment_makes_partial_then_settlement_makes_paid(): void
    {
        $order = $this->makeOrder(); // total 24.000
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);

        $this->pay($kasir, $order, 10000);
        $this->assertSame('partial', $order->fresh()->payment_status->value);
        $this->assertSame(10000, $order->fresh()->paid_amount);

        $this->pay($kasir, $order, 14000);
        $this->assertSame('paid', $order->fresh()->payment_status->value);
        $this->assertSame(0, $order->fresh()->remaining);
        $this->assertSame(2, Payment::count());
    }

    public function test_retry_with_same_idempotency_key_does_not_duplicate(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);

        $first = $this->pay($kasir, $order, 10000, 'key-123');
        $retry = $this->pay($kasir, $order, 10000, 'key-123');

        $this->assertTrue($first->wasRecentlyCreated);
        $this->assertFalse($retry->wasRecentlyCreated);
        $this->assertSame($first->id, $retry->id);
        $this->assertSame(1, Payment::count());
        $this->assertSame(10000, $order->fresh()->paid_amount);
    }

    public function test_double_submit_creates_single_payment(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);
        $this->actingAs($kasir);

        $form = Livewire::test(PaymentForm::class, ['order' => $order])
            ->set('amount', 10000)
            ->set('methodId', $this->methodId('CASH'));

        $form->call('save')->assertRedirect(route('orders.show', $order)); // klik pertama
        $form->call('save')->assertRedirect(route('orders.show', $order)); // klik ganda / retry

        $this->assertSame(1, Payment::count());
        $this->assertSame(10000, $order->fresh()->paid_amount);
    }

    public function test_payment_form_validates_amount_and_method(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(PaymentForm::class, ['order' => $order])
            ->set('amount', 0)->set('methodId', '')
            ->call('save')
            ->assertHasErrors(['amount', 'methodId']);

        Livewire::test(PaymentForm::class, ['order' => $order])
            ->set('amount', 99999)->set('methodId', $this->methodId('TRF-BCA'))
            ->call('save')
            ->assertHasErrors(['amount']);

        $this->assertSame(0, Payment::count());
    }

    public function test_payment_key_and_order_cannot_be_tampered(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::test(PaymentForm::class, ['order' => $order])->set('orderId', 999);
    }

    public function test_overpayment_is_rejected(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);

        try {
            $this->pay($kasir, $order, 24001);
            $this->fail('Nominal melebihi sisa tagihan harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $this->assertSame(0, Payment::count());
    }

    public function test_cash_payment_needs_open_session_but_transfer_does_not(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');

        try {
            $this->pay($kasir, $order, 5000, null, 'CASH');
            $this->fail('Tunai tanpa sesi kas harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_method_id', $e->errors());
        }

        $payment = $this->pay($kasir, $order, 5000, null, 'TRF-BCA');
        $this->assertNull($payment->cash_session_id);
        $this->assertSame(5000, $order->fresh()->paid_amount);
    }

    public function test_cannot_pay_order_of_another_branch(): void
    {
        $smdOrder = $this->makeOrder('kasir.smd@laundry.test');
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(PaymentForm::class, ['order' => $smdOrder])->assertForbidden();
        $this->get("/orders/{$smdOrder->id}/payments/create")->assertForbidden();
    }

    public function test_payment_is_audited(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->pay($kasir, $order, 5000, null, 'TRF-BCA');

        $this->assertTrue(AuditLog::where('action', 'payment.created')->exists());
    }

    public function test_cash_session_close_computes_difference(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $session = $this->openCash($kasir, $order->branch_id, 100000);

        $this->pay($kasir, $order, 10000, null, 'CASH');     // masuk laci
        $this->pay($kasir, $order, 4000, null, 'TRF-BCA');  // tidak masuk laci

        $closed = app(CashSessionService::class)->closeSession($kasir, $session, 108000);

        $this->assertSame(110000, $closed->system_cash);
        $this->assertSame(-2000, $closed->difference);
        $this->assertSame('closed', $closed->status);
        $this->assertNull(app(CashSessionService::class)->current($kasir, $order->branch_id));
    }

    public function test_only_one_open_session_per_cashier_and_branch(): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $branch = $this->branchBy('BJM');
        $this->openCash($kasir, $branch->id);

        $this->expectException(ValidationException::class);
        $this->openCash($kasir, $branch->id);
    }
}
