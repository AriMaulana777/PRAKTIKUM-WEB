<?php

namespace Tests\Feature;

use App\Actions\Payments\RecordPayment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ServiceCategory;
use App\Services\ItemStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

/** Pertemuan 4: produksi, status item, histori, auto ready, handover, branch scope. */
class ProductionWorkflowTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    /** Order dengan layanan menurut kode (qty default 2, kecuali ditentukan). */
    private function orderWith(array $codes, array $quantities = [], string $email = 'kasir.bjm@laundry.test'): Order
    {
        $items = [];
        foreach ($codes as $i => $code) {
            $items[] = ['service_id' => $this->serviceId($code), 'quantity' => $quantities[$i] ?? 2];
        }

        return $this->makeOrder($email, $items);
    }

    private function payFull(Order $order): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->openCash($kasir, $order->branch_id);
        app(RecordPayment::class)->handle($kasir, $order, [
            'amount' => $order->total_amount,
            'payment_method_id' => $this->methodId('CASH'),
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    private function advanceUrl(Order $order, OrderItem $item): string
    {
        return "/production/orders/{$order->id}/items/{$item->id}/advance";
    }

    private function regressUrl(Order $order, OrderItem $item): string
    {
        return "/production/orders/{$order->id}/items/{$item->id}/regress";
    }

    // ---------- Service: tahap per kategori ----------

    public function test_stages_follow_service_category(): void
    {
        $service = app(ItemStatusService::class);
        $order = $this->orderWith(['KIL-CS', 'STN-KMJ', 'SPT-DC', 'KRP-CU'], [3, 2, 1, 4]);
        [$kiloan, $satuan, $sepatu, $karpet] = $order->items->all();

        $this->assertNotContains('item_check', $service->stagesFor($kiloan));
        $this->assertNotContains('drying', $service->stagesFor($satuan));
        $this->assertContains('finishing', $service->stagesFor($sepatu));
        $this->assertNotContains('finishing', $service->stagesFor($karpet));

        // Tahap pertama setelah "received" berbeda per lini
        $this->assertSame('washing', $service->nextStage($kiloan));
        $this->assertSame('item_check', $service->nextStage($satuan));
        $this->assertSame('item_check', $service->nextStage($sepatu));
        $this->assertSame('item_check', $service->nextStage($karpet));

        // QC selalu tepat sebelum ready
        foreach ([$kiloan, $satuan, $sepatu, $karpet] as $item) {
            $stages = $service->stagesFor($item);
            $this->assertSame('ready', end($stages));
            $this->assertSame('quality_check', $stages[count($stages) - 2]);
        }
    }

    public function test_category_without_stages_uses_minimal_flow(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        ServiceCategory::where('name', 'Kiloan')->update(['production_stages' => null]);

        $item = $order->items->first()->fresh();
        $this->assertSame(['received', 'quality_check', 'ready'], app(ItemStatusService::class)->stagesFor($item));
    }

    // ---------- Advance / regress lewat HTTP ----------

    public function test_advance_creates_history_and_updates_order_to_in_process(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $item = $order->items->first();
        $this->assertSame('received', $order->status->value);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->post($this->advanceUrl($order, $item), ['note' => ''])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('washing', $item->fresh()->status);
        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status->value);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => 'received',
            'to_status' => 'washing',
            'changed_by' => $this->userBy('kasir.bjm@laundry.test')->id,
        ]);
    }

    public function test_advance_stores_optional_note(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $item = $order->items->first();

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->advanceUrl($order, $item), ['note' => 'Mesin 2'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('item_status_histories', ['order_item_id' => $item->id, 'to_status' => 'washing', 'note' => 'Mesin 2']);
    }

    public function test_regress_requires_note(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $item = $this->advanceItemTo($order->items->first(), 'washing');

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->regressUrl($order, $item), [])
            ->assertSessionHasErrors('note');

        $this->assertSame('washing', $item->fresh()->status); // tidak berubah
    }

    public function test_regress_with_note_moves_back_one_stage_and_is_audited(): void
    {
        $order = $this->orderWith(['KIL-CS', 'STN-KMJ']);
        $item = $this->advanceItemTo($order->items->first(), 'drying');
        $operator = $this->userBy('operator.bjm@laundry.test');

        $this->actingAs($operator)
            ->post($this->regressUrl($order, $item), ['note' => 'Masih basah'])
            ->assertSessionHas('success');

        $this->assertSame('washing', $item->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id, 'from_status' => 'drying', 'to_status' => 'washing', 'note' => 'Masih basah',
        ]);
        $this->assertTrue(AuditLog::where('action', 'item.status_changed')->exists());
    }

    public function test_regress_at_first_stage_is_rejected(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $item = $order->items->first();

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->regressUrl($order, $item), ['note' => 'coba'])
            ->assertSessionHas('error');

        $this->assertSame('received', $item->fresh()->status);
    }

    public function test_advance_at_last_stage_is_rejected(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $item = $this->advanceItemTo($order->items->first(), 'ready');

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->advanceUrl($order, $item))
            ->assertSessionHas('error');
    }

    public function test_item_must_belong_to_the_order_in_url(): void
    {
        $orderA = $this->orderWith(['KIL-CS']);
        $orderB = $this->orderWith(['KIL-CS']);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->advanceUrl($orderA, $orderB->items->first()))
            ->assertNotFound();

        $this->assertSame('received', $orderB->items->first()->fresh()->status);
    }

    // ---------- Transisi tidak valid ----------

    public function test_invalid_transition_rejected(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $item = $order->items->first();

        try {
            // Lompat dari received ke ready
            app(ItemStatusService::class)->transition($item, 'ready', null, $this->userBy('operator.bjm@laundry.test')->id);
            $this->fail('Lompat tahap harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $this->assertSame('received', $item->fresh()->status);
        $this->assertDatabaseMissing('item_status_histories', ['order_item_id' => $item->id, 'to_status' => 'ready']);
    }

    public function test_stage_not_in_category_flow_is_rejected(): void
    {
        $service = app(ItemStatusService::class);
        $kiloan = $this->orderWith(['KIL-CS'])->items->first();

        $this->assertFalse($service->canTransition($kiloan, 'item_check')); // Kiloan tidak punya cek item
        $this->assertTrue($service->canTransition($kiloan, 'washing'));
        $this->assertFalse($service->canTransition($kiloan, 'received'));   // tidak ke tempat yang sama
    }

    // ---------- Status order otomatis ----------

    public function test_all_items_ready_makes_order_ready(): void
    {
        $order = $this->orderWith(['KIL-CS', 'STN-KMJ'], [3, 2]);
        [$first, $second] = $order->items->all();

        $this->advanceItemTo($first, 'ready');
        $this->assertSame('in_process', $order->fresh()->status->value); // item kedua belum selesai

        $this->advanceItemTo($second, 'ready');
        $this->assertSame('ready', $order->fresh()->status->value);
    }

    public function test_two_ready_one_washing_keeps_order_in_process(): void
    {
        $order = $this->orderWith(['KIL-CS', 'STN-KMJ', 'SPT-DC'], [3, 2, 1]);
        [$a, $b, $c] = $order->items->all();

        $this->advanceItemTo($a, 'ready');
        $this->advanceItemTo($b, 'ready');
        $this->advanceItemTo($c, 'washing');

        $this->assertSame('in_process', $order->fresh()->status->value);
    }

    public function test_regressing_the_only_moved_item_returns_order_to_received(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $item = $this->advanceItemTo($order->items->first(), 'washing');
        $this->assertSame('in_process', $order->fresh()->status->value);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->regressUrl($order, $item), ['note' => 'salah klik']);

        $this->assertSame('received', $order->fresh()->status->value);
    }

    public function test_completed_order_items_cannot_change_and_status_is_not_overwritten(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $this->bringOrderToReady($order);
        $this->payFull($order);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->post("/production/orders/{$order->id}/handover")
            ->assertRedirect(route('orders.show', $order));

        $item = $order->items->first()->fresh();
        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->post($this->regressUrl($order, $item), ['note' => 'kembalikan'])
            ->assertSessionHasErrors('status');

        $this->assertSame('ready', $item->fresh()->status);
        $this->assertSame('completed', $order->fresh()->status->value);
    }

    // ---------- Handover ----------

    public function test_handover_requires_ready_status(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->post("/production/orders/{$order->id}/handover")
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_RECEIVED, $order->fresh()->status->value);
    }

    public function test_handover_marks_order_completed(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $this->bringOrderToReady($order);
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status->value);
        $this->payFull($order); // verifikasi pembayaran: Pertemuan 5

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->post("/production/orders/{$order->id}/handover")
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status->value);
        $this->assertNotNull($order->picked_up_at);
        $this->assertNotNull($order->completed_at);

        // hilang dari papan produksi, histori item tetap ada
        $this->get('/production')->assertDontSee($order->order_number);
        $this->assertGreaterThan(0, $order->items->first()->statusHistories()->count());
    }

    public function test_unpaid_ready_order_cannot_be_handed_over_without_approval(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $this->bringOrderToReady($order);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->post("/production/orders/{$order->id}/handover")
            ->assertSessionHas('error');
        $this->assertSame('ready', $order->fresh()->status->value);

        // kasir tidak berhak menyerahkan sebagai piutang
        $this->post("/production/orders/{$order->id}/handover", ['receivable' => 1])->assertForbidden();

        // admin cabang boleh (piutang disetujui)
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->post("/production/orders/{$order->id}/handover", ['receivable' => 1])
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('completed', $order->fresh()->status->value);
    }

    // ---------- Hak akses dan branch scope ----------

    public function test_cannot_access_other_branch_production(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]); // cabang BJM
        $item = $order->items->first();
        $kasirSmd = $this->userBy('kasir.smd@laundry.test');

        $this->actingAs($kasirSmd)->get("/production/orders/{$order->id}")->assertForbidden();
        $this->actingAs($kasirSmd)->post($this->advanceUrl($order, $item))->assertForbidden();
        $this->actingAs($kasirSmd)->post("/production/orders/{$order->id}/handover")->assertForbidden();

        $this->assertSame('received', $item->fresh()->status);
    }

    public function test_board_only_lists_active_branch_orders(): void
    {
        $bjm = $this->orderWith(['KIL-CS']);
        $smd = $this->orderWith(['KIL-CS'], [], 'kasir.smd@laundry.test');

        $this->actingAs($this->userBy('kasir.smd@laundry.test'))
            ->get('/production')
            ->assertOk()
            ->assertSee($smd->order_number)
            ->assertDontSee($bjm->order_number);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get('/production')
            ->assertSee($bjm->order_number)
            ->assertDontSee($smd->order_number);
    }

    public function test_board_groups_one_card_per_item_by_stage(): void
    {
        $order = $this->orderWith(['KIL-CS', 'SPT-DC'], [3, 1]);
        [$kiloan, $sepatu] = $order->items->all();
        $this->advanceItemTo($kiloan, 'washing');
        $this->advanceItemTo($sepatu, 'item_check');

        $response = $this->actingAs($this->userBy('operator.bjm@laundry.test'))->get('/production')->assertOk();
        $board = $response->viewData('board');

        $this->assertCount(0, $board['received']);
        $this->assertCount(1, $board['washing']);
        $this->assertCount(1, $board['item_check']);
        $this->assertSame($kiloan->id, $board['washing'][0]['item']->id);
        $this->assertSame($sepatu->id, $board['item_check'][0]['item']->id);
        $response->assertSee('Cek Item')->assertSee('Siap Diambil');
    }

    public function test_board_search_filters_by_order_number_or_customer(): void
    {
        $a = $this->orderWith(['KIL-CS']);
        $b = $this->orderWith(['KIL-CS']);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->get('/production?q='.$a->order_number)
            ->assertSee($a->order_number)
            ->assertDontSee($b->order_number);
    }

    public function test_only_production_roles_can_change_status(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $item = $order->items->first();

        // keuangan boleh melihat laporan, bukan produksi
        $this->actingAs($this->userBy('keuangan@laundry.test'))->get('/production')->assertForbidden();
        $this->post($this->advanceUrl($order, $item))->assertForbidden();

        foreach (['kasir.bjm@laundry.test', 'operator.bjm@laundry.test', 'admin.bjm@laundry.test', 'owner@laundry.test'] as $email) {
            $this->actingAs($this->userBy($email))->post($this->advanceUrl($order, $item->fresh()))->assertSessionHasNoErrors();
        }

        // 4 kali maju: received → washing → drying → ironing → packing
        $this->assertSame('packing', $item->fresh()->status);
    }

    public function test_detail_page_shows_progress_timeline_and_actions(): void
    {
        $order = $this->orderWith(['KIL-CS'], [3]);
        $item = $this->advanceItemTo($order->items->first(), 'washing');
        app(ItemStatusService::class)->transition($item, 'drying', 'Mesin 2', $this->userBy('operator.bjm@laundry.test')->id);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->get("/production/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Riwayat')
            ->assertSee('Mesin 2')
            ->assertSee('Disetrika')        // tahap berikutnya (tombol advance)
            ->assertSee('Dicuci')           // tombol regress
            ->assertDontSee('Cek Item');    // Kiloan tidak punya cek item
    }

    public function test_order_detail_shows_production_panel(): void
    {
        $order = $this->orderWith(['KIL-CS', 'STN-KMJ']);

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Status Produksi')
            ->assertSee('Cek Item')   // item Satuan
            ->assertSee('Kelola');
    }

    public function test_ready_and_regress_are_audited_with_branch(): void
    {
        $order = $this->orderWith(['KIL-CS']);
        $this->bringOrderToReady($order);

        $log = AuditLog::where('action', 'item.status_changed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($order->branch_id, $log->branch_id);
        $this->assertSame('ready', $log->new_values['status']);
    }
}
