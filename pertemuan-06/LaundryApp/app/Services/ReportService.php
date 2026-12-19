<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Satu-satunya sumber angka laporan (Pertemuan 6).
 *
 * Definisi:
 *  - Omzet (akrual) = SUM(orders.total_amount) berdasarkan received_at, status bukan cancelled.
 *  - Kas masuk      = SUM(payments.amount) berdasarkan paid_at, status posted (Payment::STATUS_SUCCESS).
 *  - Piutang        = total_amount - total pembayaran posted, per order aktif.
 *
 * Semua method menerima $branchId yang SUDAH ditentukan pemanggil (lihat ReportController::resolveBranchId),
 * kecuali byBranch() yang memang konsolidasi dan hanya boleh dipanggil untuk owner.
 */
class ReportService
{
    /**
     * Penjualan per tanggal (akrual). Harian/mingguan/bulanan: atur rentang from..to,
     * atau kelompokkan lewat $group ('day' | 'week' | 'month').
     *
     * @return Collection<int, object{date:string,label:string,order_count:int,revenue:int,paid_revenue:int}>
     */
    public function salesByPeriod(int $branchId, CarbonInterface $from, CarbonInterface $to, string $group = 'day'): Collection
    {
        $daily = Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->whereNotIn('status', [Order::STATUS_CANCELLED])
            ->selectRaw('DATE(received_at) as date')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount),0) as revenue')
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END),0) as paid_revenue', [Order::PAYMENT_PAID])
            ->groupBy('date')
            ->orderByDesc('date')
            ->get();

        $buckets = [];
        foreach ($daily as $row) {
            $day = \Carbon\Carbon::parse($row->date);
            [$key, $label] = match ($group) {
                'week' => [
                    $day->copy()->startOfWeek()->format('Y-m-d'),
                    'Minggu '.$day->copy()->startOfWeek()->format('d-m-Y'),
                ],
                'month' => [$day->format('Y-m'), $day->translatedFormat('F Y')],
                default => [$day->format('Y-m-d'), $day->format('d-m-Y')],
            };

            $buckets[$key] ??= (object) [
                'date' => $key, 'label' => $label,
                'order_count' => 0, 'revenue' => 0, 'paid_revenue' => 0,
            ];
            $buckets[$key]->order_count += (int) $row->order_count;
            $buckets[$key]->revenue += (int) $row->revenue;
            $buckets[$key]->paid_revenue += (int) $row->paid_revenue;
        }

        return collect($buckets)->sortByDesc('date')->values();
    }

    /**
     * Penjualan per layanan. Memakai nama & satuan dari master `services` saat ini
     * (jika master di-rename, laporan lama ikut berubah — trade-off yang didokumentasikan).
     */
    public function byService(int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('services', 'services.id', '=', 'order_items.service_id')
            ->join('service_categories', 'service_categories.id', '=', 'services.category_id')
            ->where('orders.branch_id', $branchId)
            ->whereBetween('orders.received_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->whereNotIn('orders.status', [Order::STATUS_CANCELLED])
            ->groupBy('service_categories.name', 'services.id', 'services.name', 'services.unit')
            ->selectRaw('service_categories.name as category')
            ->selectRaw('services.id as service_id')
            ->selectRaw('services.name as service_name')
            ->selectRaw('services.unit as unit')
            ->selectRaw('COALESCE(SUM(order_items.quantity),0) as total_qty')
            ->selectRaw('COALESCE(SUM(order_items.subtotal),0) as total_revenue')
            ->selectRaw('COUNT(DISTINCT orders.id) as order_count')
            ->orderByDesc('total_revenue')
            ->get();
    }

    /** Penerimaan per metode bayar (basis kas), dari tabel payments. */
    public function byPaymentMethod(int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.branch_id', $branchId)
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->groupBy('payment_methods.name', 'payment_methods.type')
            ->selectRaw('payment_methods.name as method_name')
            ->selectRaw('payment_methods.type as method_type')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount),0) as total')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Penjualan per cabang (konsolidasi). KHUSUS OWNER — tidak memfilter branch_id.
     * Pemanggil wajib memastikan user adalah owner.
     */
    public function byBranch(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::query()
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->whereBetween('orders.received_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->whereNotIn('orders.status', [Order::STATUS_CANCELLED])
            ->groupBy('branches.id', 'branches.name', 'branches.code')
            ->selectRaw('branches.id as branch_id')
            ->selectRaw('branches.name as branch_name')
            ->selectRaw('branches.code as branch_code')
            ->selectRaw('COUNT(orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.total_amount),0) as revenue')
            ->selectRaw('COALESCE(AVG(orders.total_amount),0) as avg_order')
            ->orderByDesc('revenue')
            ->get();
    }

    /**
     * Daftar piutang: order aktif (bukan cancelled/completed) dengan sisa > 0.
     * Sisa dihitung dari pembayaran berstatus posted; hasilnya ada di atribut `balance_due`.
     */
    public function receivables(int $branchId): Collection
    {
        return Order::query()
            ->with('customer:id,name,phone')
            ->withSum(
                ['payments as paid_total' => fn ($q) => $q->where('status', Payment::STATUS_SUCCESS)],
                'amount'
            )
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->orderBy('received_at')
            ->get()
            ->map(function (Order $order) {
                $order->setAttribute('balance_due', (int) $order->total_amount - (int) ($order->paid_total ?? 0));

                return $order;
            })
            ->filter(fn (Order $o) => $o->balance_due > 0)
            ->sortByDesc('balance_due')
            ->values();
    }
}
