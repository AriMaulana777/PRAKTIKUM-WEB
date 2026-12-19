<?php

namespace Tests\Feature;

use App\Services\PaymentService;
use App\Models\OrderItem;
use App\Services\ItemStatusService;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

/** Membuka setiap halaman utama sebagai owner agar error tampilan (Blade) cepat ketahuan. */
class SmokeTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    public function test_every_main_page_renders(): void
    {
        $this->seedLaundry();

        $owner = $this->userBy('owner@laundry.test');
        $order = $this->makeOrder('kasir.bjm@laundry.test', [
            ['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3],
            ['service_id' => $this->serviceId('STN-KMJ'), 'quantity' => 2, 'item_notes' => 'Noda kopi'],
        ]);
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);
        app(PaymentService::class)->recordPayment($order, [
            'amount' => 10000, 'payment_method_id' => $this->methodId('CASH'), 'idempotency_key' => (string) Str::uuid(),
        ], $kasir->id);

        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        $first = $order->items->first();
        app(ItemStatusService::class)->transition($first, 'washing', 'mulai', $operator->id);
        $this->advanceItemTo($order->items->last(), OrderItem::STATUS_QUALITY_CHECK, $operator);
        // satu order dibuat siap diambil agar kolom "Siap Diambil" terisi
        $readyOrder = $this->makeOrder('kasir.bjm@laundry.test');
        $this->bringOrderToReady($readyOrder, $operator);

        $complaint = Complaint::create([
            'branch_id' => $order->branch_id, 'order_id' => $order->id, 'description' => 'Ada noda tersisa',
            'status' => 'open', 'created_by' => $owner->id,
        ]);
        $customer = Customer::first();
        $service = Service::first();
        $price = \App\Models\BranchServicePrice::first();
        $method = \App\Models\PaymentMethod::first();

        $urls = [
            '/dashboard', '/customers', '/customers?q=Budi&type=umum', '/customers/create', "/customers/{$customer->id}/edit",
            '/services', '/services?q=KIL&category_id=1', '/services/create', "/services/{$service->id}/edit",
            '/branch-prices', "/branch-prices?branch_id={$price->branch_id}", '/branch-prices/create', "/branch-prices/{$price->id}/edit",
            '/branches', '/branches/create', '/branches/1/edit',
            '/service-categories', '/service-categories/create', '/service-categories/1/edit',
            '/payment-methods', '/payment-methods/create', "/payment-methods/{$method->id}/edit",
            '/orders/create', '/orders', '/orders?status=ready', "/orders/{$order->id}",
            "/orders/{$order->id}/print", "/orders/{$order->id}/print",
            '/production', '/production?q=Budi', "/production/orders/{$order->id}", "/production/orders/{$readyOrder->id}",
            '/payments', "/orders/{$order->id}/payments/create", '/cash',
            '/reports', '/reports/sales', '/reports/sales?group=week', '/reports/sales?group=month',
            '/reports/by-service', '/reports/by-branch', '/reports/by-payment-method', '/reports/receivables',
            '/reports/sales/export', '/reports/by-service/export', '/reports/by-payment-method/export',
            '/reports/by-branch/export', '/reports/receivables/export',
            '/complaints', "/complaints/create?order={$order->id}", "/complaints/{$complaint->id}",
            '/users', '/users/create', "/users/{$owner->id}/edit", '/audit', '/audit?action=payment',
        ];

        foreach ($urls as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        // halaman kasir & admin cabang tetap tampil
        foreach (['kasir.bjm@laundry.test', 'admin.bjm@laundry.test', 'operator.bjm@laundry.test', 'keuangan@laundry.test'] as $email) {
            $this->actingAs($this->userBy($email))->get('/dashboard')->assertOk();
        }
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/branch-prices')->assertOk();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))->get('/cash')->assertOk();
    }

    public function test_login_page_renders_and_registration_is_disabled(): void
    {
        $this->withoutVite();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
    }
}
