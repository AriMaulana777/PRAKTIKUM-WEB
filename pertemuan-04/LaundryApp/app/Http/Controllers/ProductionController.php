<?php

namespace App\Http\Controllers;

use App\Actions\Orders\HandoverOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use App\Services\ItemStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Modul 4: papan produksi (kanban per tahap), detail produksi per order,
 * advance / regress status item, dan serah terima (handover).
 *
 * Perubahan status TIDAK pernah dilakukan lewat update() di sini;
 * semuanya lewat ItemStatusService.
 */
class ProductionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ItemStatusService $statusService,
    ) {}

    /**
     * Papan produksi (kanban per tahap) untuk cabang aktif.
     */
    public function index(Request $request)
    {
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        // Ambil order aktif cabang ini, dengan item & kategorinya
        $orders = Order::with(['customer', 'items.service.category'])
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->when($request->input('q'), function ($q, $term) {
                $q->where(function ($q2) use ($term) {
                    $q2->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', function ($q3) use ($term) {
                            $q3->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->orderBy('estimated_completion_at')
            ->orderBy('received_at')
            ->get();

        // Susun board: [status => [ ['order' => ..., 'item' => ...], ... ]]
        $board = [];
        foreach ($this->statusService->stageOrder() as $stage) {
            $board[$stage] = [];
        }

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $board[$item->status][] = ['order' => $order, 'item' => $item];
            }
        }

        return view('production.index', [
            'board' => $board,
            'stageLabels' => ItemStatusService::LABELS,
            'activeBranch' => $this->branchContext->branch(),
        ]);
    }

    /**
     * Detail satu order: timeline status per item + tombol advance/regress.
     */
    public function show(Order $order)
    {
        $this->guardOrderAccess($order);

        $order->load(['customer', 'items.service.category', 'items.statusHistories.changedBy']);

        $itemStages = [];
        $itemNext = [];
        $itemPrev = [];

        foreach ($order->items as $item) {
            $itemStages[$item->id] = $this->statusService->stagesFor($item);
            $itemNext[$item->id] = $this->statusService->nextStage($item);
            $itemPrev[$item->id] = $this->statusService->previousStage($item);
        }

        return view('production.show', [
            'order' => $order,
            'itemStages' => $itemStages,
            'itemNext' => $itemNext,
            'itemPrev' => $itemPrev,
            'stageLabels' => ItemStatusService::LABELS,
        ]);
    }

    public function advance(Request $request, Order $order, OrderItem $item)
    {
        $this->guardOrderAccess($order);
        Gate::authorize('updateProduction', $order);
        abort_unless($item->order_id === $order->id, 404);

        $next = $this->statusService->nextStage($item);

        if (!$next) {
            return back()->with('error', 'Item sudah di tahap akhir.');
        }

        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $this->statusService->transition($item, $next, $note, $request->user()->id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Status item dipindah ke '
            .$this->statusService->stageLabel($next).'.');
    }

    public function regress(Request $request, Order $order, OrderItem $item)
    {
        $this->guardOrderAccess($order);
        Gate::authorize('updateProduction', $order);
        abort_unless($item->order_id === $order->id, 404);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan wajib saat memundurkan status.',
        ]);

        $prev = $this->statusService->previousStage($item);

        if (!$prev) {
            return back()->with('error', 'Item sudah di tahap awal.');
        }

        try {
            $this->statusService->transition($item, $prev, $data['note'], $request->user()->id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Status item dimundurkan ke '
            .$this->statusService->stageLabel($prev).'.');
    }

    /**
     * Serah terima. Order harus Siap Diambil; pembayaran diverifikasi oleh
     * HandoverOrder (lunas, atau piutang yang disetujui — fitur Pertemuan 5).
     */
    public function handover(Request $request, Order $order, HandoverOrder $action)
    {
        $this->guardOrderAccess($order);
        Gate::authorize('handover', $order);

        try {
            $action->handle($request->user(), $order, $request->boolean('receivable'));
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order telah diserahkan ke pelanggan.');
    }

    private function guardOrderAccess(Order $order): void
    {
        if (!$this->branchContext->userCanAccess($order->branch_id)) {
            abort(403, 'Anda tidak memiliki akses ke order ini.');
        }
    }
}
