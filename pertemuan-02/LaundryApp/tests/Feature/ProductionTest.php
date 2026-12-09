<?php

namespace Tests\Feature;

use App\Actions\Orders\ChangeItemStatus;
use App\Actions\Orders\HandoverOrder;
use App\Actions\Payments\RecordPayment;
use App\Enums\ItemStatus;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Production\Board;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function twoItemOrder()
    {
        return $this->makeOrder('kasir.bjm@laundry.test', [
            ['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3],
            ['service_id' => $this->serviceId('STN-KMJ'), 'quantity' => 2],
        ]);
    }

    public function test_status_change_records_history(): void
    {
        $order = $this->twoItemOrder();
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        $item = $order->items->first();

        app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Washing, 'Mulai cuci');

        $this->assertSame(ItemStatus::Washing, $item->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id, 'from_status' => 'received', 'to_status' => 'washing', 'changed_by' => $operator->id,
        ]);
        $this->assertSame('processing', $order->fresh()->status->value);
    }

    public function test_all_items_ready_makes_order_ready(): void
    {
        $order = $this->twoItemOrder();
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        $action = app(ChangeItemStatus::class);

        foreach ($order->items as $n => $item) {
            $action->handle($operator, $item, ItemStatus::QualityCheck);
            $action->handle($operator, $item, ItemStatus::Ready);

            if ($n === 0) {
                $this->assertSame('processing', $order->fresh()->status->value); // belum semua ready
            }
        }

        $this->assertSame('ready', $order->fresh()->status->value);
    }

    public function test_item_cannot_skip_quality_check(): void
    {
        $order = $this->twoItemOrder();
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);

        $this->expectException(ValidationException::class);
        app(ChangeItemStatus::class)->handle($operator, $order->items->first(), ItemStatus::Ready);
    }

    public function test_problem_status_requires_note_and_is_audited(): void
    {
        $order = $this->twoItemOrder();
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        $item = $order->items->first();

        try {
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Problem);
            $this->fail('Catatan wajib untuk status bermasalah.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('note', $e->errors());
        }

        app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Problem, 'Luntur');
        $this->assertTrue(AuditLog::where('action', 'item.status_changed')->exists());
    }

    public function test_production_status_change_requires_permission(): void
    {
        $order = $this->twoItemOrder();
        $item = $order->items->first();

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(Board::class)
            ->set("to.{$item->id}", 'washing')
            ->call('changeStatus', $item->id)
            ->assertForbidden();

        $this->actingAs($this->userBy('operator.bjm@laundry.test'));
        Livewire::test(Board::class)
            ->set("to.{$item->id}", 'washing')
            ->call('changeStatus', $item->id)
            ->assertHasNoErrors();

        $this->assertSame(ItemStatus::Washing, $item->fresh()->status);
    }

    public function test_board_shows_error_for_invalid_transition(): void
    {
        $order = $this->twoItemOrder();
        $item = $order->items->first();
        $this->actingAs($this->userBy('operator.bjm@laundry.test'));

        Livewire::test(Board::class)
            ->set("to.{$item->id}", 'ready') // melompati QC
            ->call('changeStatus', $item->id)
            ->assertHasErrors(["item.{$item->id}"]);

        $this->assertSame(ItemStatus::Received, $item->fresh()->status);
    }

    public function test_board_tabs_and_handover_flow(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);
        foreach ($order->items as $item) {
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::QualityCheck);
        }

        Livewire::test(Board::class)->set('tab', 'qc')->assertSee($order->order_number);

        foreach ($order->items as $item) {
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Ready);
        }

        $this->actingAs($kasir);
        $board = Livewire::test(Board::class)->set('tab', 'ready')->assertSee($order->order_number);

        $board->call('handover', $order->id)->assertHasErrors(["order.{$order->id}"]); // belum lunas
        $this->assertSame('ready', $order->fresh()->status->value);

        $this->openCash($kasir, $order->branch_id);
        app(RecordPayment::class)->handle($kasir, $order, [
            'amount' => $order->total_amount, 'payment_method_id' => $this->methodId('CASH'),
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $board->call('handover', $order->id)->assertHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status->value);
    }

    public function test_operator_of_other_branch_cannot_update_item(): void
    {
        $smdOrder = $this->makeOrder('kasir.smd@laundry.test');
        $this->actingAs($this->userBy('operator.bjm@laundry.test'));

        Livewire::test(Board::class)
            ->set("to.{$smdOrder->items->first()->id}", 'washing')
            ->call('changeStatus', $smdOrder->items->first()->id)
            ->assertForbidden();
    }

    public function test_handover_requires_ready_and_paid(): void
    {
        $order = $this->makeOrder('kasir.bjm@laundry.test');
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $operator = $this->userBy('operator.bjm@laundry.test');
        $this->actingAs($operator);

        // belum ready
        try {
            app(HandoverOrder::class)->handle($kasir, $order);
            $this->fail('Order belum ready.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('handover', $e->errors());
        }

        foreach ($order->items as $item) {
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::QualityCheck);
            app(ChangeItemStatus::class)->handle($operator, $item, ItemStatus::Ready);
        }

        // ready tapi belum lunas
        try {
            app(HandoverOrder::class)->handle($kasir, $order->fresh());
            $this->fail('Order belum lunas.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('handover', $e->errors());
        }

        $this->actingAs($kasir);
        $this->openCash($kasir, $order->branch_id);
        app(RecordPayment::class)->handle($kasir, $order, [
            'amount' => $order->total_amount, 'payment_method_id' => $this->methodId('CASH'),
            'idempotency_key' => (string) Str::uuid(),
        ]);

        app(HandoverOrder::class)->handle($kasir, $order->fresh());
        $this->assertSame('completed', $order->fresh()->status->value);
        $this->assertNotNull($order->fresh()->completed_at);
    }
}
