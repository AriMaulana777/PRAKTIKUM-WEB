<?php

namespace Tests\Feature;

use App\Actions\Orders\CreateOrder;
use App\Models\AuditLog;
use App\Models\BranchServicePrice;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Orders\Create as OrdersCreate;
use Livewire\Livewire;
use App\Livewire\Orders\Show as OrderShow;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function payload(array $items, array $extra = []): array
    {
        return ['customer_id' => Customer::first()->id, 'items' => $items] + $extra;
    }

    public function test_multi_item_order_is_saved_with_server_side_prices(): void
    {
        $order = $this->makeOrder('kasir.bjm@laundry.test', [
            ['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3],      // 3 kg x 8.000
            ['service_id' => $this->serviceId('STN-KMJ'), 'quantity' => 2],     // 2 x 10.000
        ]);

        $this->assertCount(2, $order->items);
        $this->assertSame(54000, $order->total_amount); // 3 kg x 8.000 + 2 pcs x 15.000
        $this->assertMatchesRegularExpression('/^LDR-BJM-\d{8}-\d{6}$/', $order->order_number);
        $this->assertSame('unpaid', $order->payment_status->value);
        $this->assertDatabaseCount('item_status_histories', 2);
    }

    public function test_order_numbers_are_sequential_per_branch_and_day(): void
    {
        $a = $this->makeOrder();
        $b = $this->makeOrder();

        $this->assertStringEndsWith('000001', $a->order_number);
        $this->assertStringEndsWith('000002', $b->order_number);
    }

    public function test_changing_master_price_does_not_change_old_orders(): void
    {
        $order = $this->makeOrder();
        $service = Service::where('code', 'KIL-CS')->first();

        $service->update(['base_price' => 12000, 'name' => 'Nama Baru']);

        $item = $order->fresh()->items->first();
        $this->assertSame(8000, $item->unit_price);
        $this->assertSame('Cuci Setrika Kiloan', $item->service_name_snapshot);
        $this->assertSame(24000, $order->fresh()->total_amount);

        // order baru memakai harga baru
        $new = $this->makeOrder();
        $this->assertSame(12000, $new->items->first()->unit_price);
    }

    public function test_inactive_service_is_rejected(): void
    {
        Service::where('code', 'KIL-CS')->update(['is_active' => false]);
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(OrdersCreate::class)
            ->set('customerId', Customer::first()->id)
            ->set('items.0.service_id', $this->serviceId('KIL-CS'))
            ->set('items.0.quantity', 3)
            ->call('save')
            ->assertHasErrors(['items.0.service_id']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_service_in_inactive_category_is_rejected(): void
    {
        \App\Models\ServiceCategory::where('name', 'Kiloan')->update(['is_active' => false]);
        $this->actingAs($this->userBy('kasir.smd@laundry.test'));

        Livewire::test(OrdersCreate::class)
            ->set('customerId', Customer::first()->id)
            ->set('items.0.service_id', $this->serviceId('KIL-CS'))
            ->set('items.0.quantity', 3)
            ->call('save')
            ->assertHasErrors(['items.0.service_id']);
    }

    public function test_negative_zero_and_below_minimum_quantity_are_rejected(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        // minimum Cuci Setrika Kiloan = 2 kg
        foreach ([-2, 0, 1] as $qty) {
            Livewire::test(OrdersCreate::class)
                ->set('customerId', Customer::first()->id)
                ->set('items.0.service_id', $this->serviceId('KIL-CS'))
                ->set('items.0.quantity', $qty)
                ->call('save')
                ->assertHasErrors(['items.0.quantity']);
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_price_sent_from_browser_is_ignored(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(OrdersCreate::class)
            ->set('customerId', Customer::first()->id)
            ->set('items.0.service_id', $this->serviceId('KIL-CS'))
            ->set('items.0.quantity', 3)
            ->set('items.0.unit_price', 1) // data palsu dari browser
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('orders', ['total_amount' => 24000]);
    }

    public function test_pos_form_saves_order_and_shows_server_side_estimate(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(OrdersCreate::class)
            ->call('addItem')
            ->set('customerId', Customer::first()->id)
            ->set('items.0.service_id', $this->serviceId('KIL-CS'))
            ->set('items.0.quantity', 3)
            ->set('items.1.service_id', $this->serviceId('STN-KMJ'))
            ->set('items.1.quantity', 2)
            ->assertSee('54.000')
            ->call('save')
            ->assertHasNoErrors();

        $order = \App\Models\Order::firstOrFail();
        $this->assertSame(54000, $order->total_amount); // 3 kg x 8.000 + 2 pcs x 15.000
        $this->assertCount(2, $order->items);
    }

    public function test_pos_form_requires_customer_and_permission(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(OrdersCreate::class)
            ->set('items.0.service_id', $this->serviceId('KIL-CS'))
            ->set('items.0.quantity', 3)
            ->call('save')
            ->assertHasErrors(['customerId']);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'));
        Livewire::test(OrdersCreate::class)->assertForbidden();
    }

    public function test_discount_cannot_exceed_subtotal_and_is_audited(): void
    {
        $user = $this->userBy('kasir.bjm@laundry.test');
        $this->actingAs($user);

        try {
            app(CreateOrder::class)->handle($user, $this->payload(
                [['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3]],
                ['branch_id' => $user->branches()->first()->id, 'discount_amount' => 99999]
            ));
            $this->fail('Diskon berlebih seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('discount_amount', $e->errors());
        }

        $order = $this->makeOrder('kasir.bjm@laundry.test', null, ['discount_amount' => 4000]);
        $this->assertSame(20000, $order->total_amount);
        $this->assertTrue(AuditLog::where('action', 'order.discount')->exists());
    }

    public function test_cashier_cannot_open_order_of_another_branch_by_guessing_url(): void
    {
        $smdOrder = $this->makeOrder('kasir.smd@laundry.test');

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get("/orders/{$smdOrder->id}")->assertForbidden();

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get("/orders/{$smdOrder->id}/print")->assertForbidden();

        $this->actingAs($this->userBy('kasir.smd@laundry.test'))
            ->get("/orders/{$smdOrder->id}")->assertOk();
    }

    public function test_order_list_only_shows_active_branch(): void
    {
        $bjm = $this->makeOrder('kasir.bjm@laundry.test');
        $smd = $this->makeOrder('kasir.smd@laundry.test');

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get('/orders')->assertOk()
            ->assertSee($bjm->order_number)->assertDontSee($smd->order_number);
    }

    public function test_print_page_shows_snapshot_data_and_requires_branch_access(): void
    {
        $order = $this->makeOrder('kasir.bjm@laundry.test', [
            ['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3],
        ]);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get("/orders/{$order->id}/print")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Cuci Setrika Kiloan')
            ->assertSee('TOTAL')
            ->assertSee('58mm', false);

        $this->actingAs($this->userBy('kasir.smd@laundry.test'))
            ->get("/orders/{$order->id}/print")->assertForbidden();
    }

    public function test_cancel_order_requires_permission_and_is_audited(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('cancelReason', 'Salah input')->call('cancel')->assertForbidden();

        $this->actingAs($this->userBy('admin.bjm@laundry.test'));
        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('cancelReason', 'Salah input')->call('cancel')->assertHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertTrue(AuditLog::where('action', 'order.cancelled')->exists());
    }
}
