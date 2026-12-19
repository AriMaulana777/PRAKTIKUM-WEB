<?php

namespace App\Http\Controllers;

use App\Actions\Orders\CreateOrder;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\BranchContext;
use Illuminate\Validation\ValidationException;

/**
 * Modul 3: OrderController (index, create, store, show, print).
 * Halaman index/create/show ditampilkan oleh komponen Livewire (app/Livewire/Orders);
 * controller ini menangani endpoint HTTP `POST /orders` dan halaman cetak nota.
 */
class OrderController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private CreateOrder $createOrder,
    ) {}

    public function store(StoreOrderRequest $request)
    {
        $branchId = $this->branchContext->id();

        if (!$branchId) {
            abort(400, 'Cabang aktif tidak ditemukan.');
        }

        try {
            // Seluruh proses di dalam DB::transaction() (lihat CreateOrder).
            $order = $this->createOrder->handle($request->user(), [
                'branch_id' => $branchId,
                'customer_id' => $request->integer('customer_id'),
                'items' => $request->input('items'),
                'estimated_completion_at' => $request->input('estimated_completion_at'),
                'notes' => $request->input('notes'),
            ]);
        } catch (ValidationException $e) {
            abort(422, (string) collect($e->errors())->flatten()->first());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order '.$order->order_number.' berhasil dibuat.');
    }

    public function print(Order $order)
    {
        $this->guardOrderAccess($order);

        $order->load(['customer', 'items', 'branch', 'createdBy']);

        return view('orders.print', compact('order'));
    }

    private function guardOrderAccess(Order $order): void
    {
        if (!$this->branchContext->userCanAccess($order->branch_id)) {
            abort(403, 'Anda tidak memiliki akses ke order ini.');
        }
    }
}
