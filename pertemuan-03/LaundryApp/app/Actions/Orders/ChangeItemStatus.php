<?php

namespace App\Actions\Orders;

use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeItemStatus
{
    public function __construct(private SyncOrderStatus $sync) {}

    /** Status item hanya boleh diubah lewat action ini (bukan update langsung). */
    public function handle(User $user, OrderItem $item, ItemStatus $to, ?string $note = null): OrderItem
    {
        return DB::transaction(function () use ($user, $item, $to, $note) {
            $order = Order::whereKey($item->order_id)->lockForUpdate()->firstOrFail();
            $item = OrderItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            abort_unless($user->hasBranchAccess($order->branch_id), 403);

            if (!in_array($order->status, [OrderStatus::Received, OrderStatus::Processing], true)) {
                throw ValidationException::withMessages([
                    'to_status' => 'Status item tidak dapat diubah pada order dengan status '.$order->status->label().'.',
                ]);
            }

            $from = $item->status;

            if (!$from->canMoveTo($to)) {
                throw ValidationException::withMessages([
                    'to_status' => "Perubahan status {$from->label()} → {$to->label()} tidak diizinkan.",
                ]);
            }

            if ($to === ItemStatus::Problem && blank($note)) {
                throw ValidationException::withMessages(['note' => 'Catatan wajib diisi untuk status Bermasalah.']);
            }

            $item->update(['status' => $to]);

            ItemStatusHistory::create([
                'order_item_id' => $item->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $user->id,
            ]);

            $this->sync->handle($order);

            if (in_array($to, [ItemStatus::Problem, ItemStatus::Ready], true)) {
                AuditLogger::log('item.status_changed', $item, ['status' => $from->value], [
                    'status' => $to->value,
                    'note' => $note,
                ], $order->branch_id);
            }

            return $item;
        });
    }
}
