<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function actingKasirBjm(): User
    {
        $user = User::where('email', 'kasir.bjm@laundry.test')->first();
        $branch = Branch::where('code', 'BJM')->first();

        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);

        return $user;
    }

    public function test_creates_order_and_snapshots_price(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();

        $response = $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 3, 'item_notes' => null],
            ],
        ]);

        $response->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals($order->id, $order->id);
        $this->assertStringStartsWith('LDR-BJM-', $order->order_number);
        $this->assertSame(8000 * 3, $order->total_amount);
        $this->assertCount(1, $order->items);
        $this->assertSame('Cuci Setrika Kiloan', $order->items[0]->service_name_snapshot);
        $this->assertSame('kg', $order->items[0]->unit_snapshot);
        $this->assertSame(8000, $order->items[0]->unit_price);
    }

    public function test_old_order_price_unchanged_when_master_price_changes(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();

        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 3],
            ],
        ]);

        $order = Order::latest('id')->first();
        $originalTotal = $order->total_amount;

        // Ubah master harga
        $service->update(['base_price' => 15000]);

        $order->refresh();
        $this->assertSame($originalTotal, $order->total_amount);
        $this->assertSame(8000, $order->items[0]->unit_price);
    }

    public function test_rejects_quantity_below_minimum(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first(); // min 2

        $response = $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_rejects_quantity_not_multiple_of_step(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first(); // step 0.1

        $response = $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 2.25],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_order_number_increments(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();

        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => 2]],
        ]);
        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => 2]],
        ]);

        $orders = Order::orderBy('id')->get();
        $this->assertCount(2, $orders);

        preg_match('/-(\d{6})$/', $orders[0]->order_number, $m1);
        preg_match('/-(\d{6})$/', $orders[1]->order_number, $m2);

        $this->assertSame(1, (int) $m1[1]);
        $this->assertSame(2, (int) $m2[1]);
    }

    public function test_cannot_view_order_from_other_branch(): void
    {
        // Buat order sebagai kasir BJM
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();

        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => 3]],
        ]);

        $order = Order::latest('id')->first();

        // Login sebagai kasir SMD
        $kasirSmd = User::where('email', 'kasir.smd@laundry.test')->first();
        $smd = Branch::where('code', 'SMD')->first();

        $this->actingAs($kasirSmd);
        session(['active_branch_id' => $smd->id]);

        $this->get("/orders/{$order->id}")->assertStatus(403);
        $this->get("/orders/{$order->id}/print")->assertStatus(403);
    }

    public function test_rejects_inactive_service(): void
    {
        $this->actingKasirBjm();
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();
        $service->update(['is_active' => false]);

        $response = $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => 3]],
        ]);

        $response->assertStatus(422);
    }
}
