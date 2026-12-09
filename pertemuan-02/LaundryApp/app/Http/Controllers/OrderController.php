<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Halaman order lainnya adalah komponen Livewire (app/Livewire/Orders). Controller ini hanya untuk nota cetak. */
class OrderController extends Controller
{
    public function receipt(Request $request, Order $order)
    {
        Gate::authorize('view', $order);

        $width = in_array($request->query('width'), ['58', '80'], true) ? $request->query('width') : '58';
        $isCopy = $order->print_count > 0;

        $order->increment('print_count');

        if ($isCopy) {
            AuditLogger::log('order.reprint', $order, null, ['print_count' => $order->print_count]);
        }

        $order->load(['customer', 'branch', 'items']);

        return view('receipts.thermal', compact('order', 'width', 'isCopy'));
    }
}
