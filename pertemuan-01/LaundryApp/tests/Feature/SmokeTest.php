<?php

namespace Tests\Feature;

use App\Actions\Orders\ChangeItemStatus;
use App\Actions\Payments\RecordPayment;
use App\Enums\ItemStatus;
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
            ['service_id' => $this->serviceId('KLN-CS'), 'quantity' => 3],
            ['service_id' => $this->serviceId('SAT-KMJ'), 'quantity' => 2, 'item_notes' => 'Noda kopi'],
        ]);
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);
        app(RecordPayment::class)->handle($kasir, $order, [
            'amount' => 10000, 'payment_method_id' => $this->methodId('CASH'), 'idempotency_key' => (string) Str::uuid(),
        ]);

        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        $first = $order->items->first();
        app(ChangeItemStatus::class)->handle($operator, $first, ItemStatus::Washing, 'mulai');
        app(ChangeItemStatus::class)->handle($operator, $order->items->last(), ItemStatus::QualityCheck);
        // satu order dibuat siap diambil untuk menampilkan tab "Siap Diambil"
        $readyOrder = $this->makeOrder('kasir.bjm@laundry.test');
        foreach ($readyOrder->items as $item) {
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::QualityCheck);
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Ready);
        }

        $complaint = Complaint::create([
            'branch_id' => $order->branch_id, 'order_id' => $order->id, 'description' => 'Ada noda tersisa',
            'status' => 'open', 'created_by' => $owner->id,
        ]);
        $customer = Customer::first();
        $service = Service::first();
        $price = \App\Models\BranchServicePrice::first();
        $method = \App\Models\PaymentMethod::first();

        $urls = [
            '/dashboard', '/customers', '/customers/create', "/customers/{$customer->id}", "/customers/{$customer->id}/edit",
            '/master/services', '/master/services/create', "/master/services/{$service->id}/edit",
            '/master/prices', '/master/prices/create', "/master/prices/{$price->id}/edit",
            '/master/branches', '/master/branches/create', '/master/branches/1/edit',
            '/master/categories', '/master/categories/create', '/master/categories/1/edit',
            '/master/payment-methods', '/master/payment-methods/create', "/master/payment-methods/{$method->id}/edit",
            '/orders/create', '/orders', '/orders?status=ready', "/orders/{$order->id}",
            "/orders/{$order->id}/receipt?width=58", "/orders/{$order->id}/receipt?width=80",
            '/production', '/production?tab=qc', '/production?tab=ready', '/production?status=washing',
            '/payments', "/orders/{$order->id}/payments/create", '/cash',
            '/reports', '/reports/sales', '/reports/sales?group=week', '/reports/sales?group=month',
            '/reports/services', '/reports/branches', '/reports/payments', '/reports/receivables',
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
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/master/prices')->assertOk();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))->get('/cash')->assertOk();
    }

    public function test_login_page_renders_and_registration_is_disabled(): void
    {
        $this->withoutVite();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
    }
}
