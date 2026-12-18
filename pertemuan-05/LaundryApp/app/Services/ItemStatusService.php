<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat perubahan status item produksi (Pertemuan 4).
 *
 * - Transisi hanya boleh maju 1 tahap atau mundur 1 tahap, mengikuti production_stages kategori layanan.
 * - Setiap perubahan ditulis ke item_status_histories (siapa, kapan, dari-ke mana, catatan).
 * - Status order direkonsiliasi otomatis setelah item berubah.
 * - Semua efek samping dibungkus satu DB::transaction().
 */
class ItemStatusService
{
    /**
     * Label tampilan semua tahap. Kode tahap disimpan apa adanya di DB.
     */
    public const LABELS = [
        'received' => 'Diterima',
        'item_check' => 'Cek Item',
        'washing' => 'Dicuci',
        'drying' => 'Dikeringkan',
        'ironing' => 'Disetrika',
        'finishing' => 'Finishing',
        'packing' => 'Packing',
        'quality_check' => 'QC',
        'ready' => 'Siap Diambil',
    ];

    /** Alur minimal bila kategori belum punya production_stages. */
    public const FALLBACK_STAGES = ['received', 'quality_check', 'ready'];

    /**
     * Daftar tahap untuk sebuah item, sesuai kategori layanannya.
     * Fallback: kalau kategori tidak punya production_stages, pakai
     * alur minimal received -> quality_check -> ready.
     */
    public function stagesFor(OrderItem $item): array
    {
        $item->loadMissing('service.category');

        $stages = $item->service?->category?->production_stages;

        if (is_array($stages) && count($stages) > 0) {
            return array_values($stages);
        }

        return self::FALLBACK_STAGES;
    }

    public function stageLabel(string $code): string
    {
        return self::LABELS[$code] ?? $code;
    }

    public function stageLabels(array $codes): array
    {
        return array_map(fn ($c) => $this->stageLabel($c), $codes);
    }

    /** Warna badge Bootstrap untuk sebuah tahap. */
    public function stageColor(string $code): string
    {
        return match ($code) {
            OrderItem::STATUS_RECEIVED => 'secondary',
            OrderItem::STATUS_QUALITY_CHECK => 'warning',
            OrderItem::STATUS_READY => 'success',
            default => 'primary',
        };
    }

    public function nextStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $idx = array_search($item->status, $stages, true);

        return $idx !== false && isset($stages[$idx + 1]) ? $stages[$idx + 1] : null;
    }

    public function previousStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $idx = array_search($item->status, $stages, true);

        return $idx !== false && $idx > 0 ? $stages[$idx - 1] : null;
    }

    public function canTransition(OrderItem $item, string $to): bool
    {
        $stages = $this->stagesFor($item);

        $fromIdx = array_search($item->status, $stages, true);
        $toIdx = array_search($to, $stages, true);

        if ($toIdx === false) {
            return false;
        }

        // Item belum pernah disentuh (status di luar alur): hanya boleh ke tahap pertama
        if ($fromIdx === false) {
            return $toIdx === 0;
        }

        // Hanya boleh maju 1 tahap atau mundur 1 tahap
        return abs($toIdx - $fromIdx) === 1;
    }

    /**
     * Ubah status item. Ini satu-satunya entry point yang sah.
     * - Menolak transisi tidak valid.
     * - Menolak perubahan pada order yang sudah selesai / dibatalkan.
     * - Menulis baris histori.
     * - Rekonsiliasi status order.
     */
    public function transition(
        OrderItem $item,
        string $to,
        ?string $note = null,
        ?int $userId = null
    ): void {
        $userId ??= auth()->id();

        DB::transaction(function () use ($item, $to, $note, $userId) {
            // Kunci order lalu item agar dua klik bersamaan tidak melompati tahap.
            $order = Order::whereKey($item->order_id)->lockForUpdate()->firstOrFail();
            $locked = OrderItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $item->setRawAttributes($locked->getAttributes(), true);

            if (in_array($order->status, [OrderStatus::Completed, OrderStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status item tidak dapat diubah pada order '.$order->status->label().'.',
                ]);
            }

            if (!$this->canTransition($item, $to)) {
                throw ValidationException::withMessages([
                    'status' => 'Transisi status tidak valid: '
                        .$this->stageLabel($item->status)
                        .' → '.$this->stageLabel($to),
                ]);
            }

            $from = $item->status;
            $isRegress = $this->isRegress($item, $from, $to);

            $item->update(['status' => $to]);

            ItemStatusHistory::create([
                'order_item_id' => $item->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $userId,
            ]);

            $this->refreshOrderStatus($order);

            // Audit (Pertemuan 7) hanya untuk kejadian penting: item siap dan pengerjaan ulang.
            if ($to === OrderItem::STATUS_READY || $isRegress) {
                AuditLogger::log('item.status_changed', $item, ['status' => $from], [
                    'status' => $to,
                    'note' => $note,
                ], $order->branch_id);
            }
        });
    }

    /**
     * Rekonsiliasi status order berdasarkan status semua item.
     * Aturan:
     * - Semua item ready            → order ready
     * - Ada item yang sudah bergerak → order in_process
     * - Semua item masih received    → order received
     * Order completed/cancelled tidak pernah ditimpa.
     */
    public function refreshOrderStatus(Order $order): void
    {
        if (in_array($order->status, [OrderStatus::Completed, OrderStatus::Cancelled], true)) {
            return;
        }

        $statuses = $order->items()->pluck('status')->all();

        if (count($statuses) === 0) {
            return;
        }

        $allReady = count(array_filter(
            $statuses,
            fn ($s) => $s === OrderItem::STATUS_READY
        )) === count($statuses);

        $anyMoved = count(array_filter(
            $statuses,
            fn ($s) => $s !== OrderItem::STATUS_RECEIVED
        )) > 0;

        $new = $allReady ? OrderStatus::Ready : ($anyMoved ? OrderStatus::Processing : OrderStatus::Received);

        if ($order->status !== $new) {
            $order->update(['status' => $new]);
        }
    }

    /**
     * Dipakai halaman papan produksi untuk mengelompokkan item.
     * Urutan kolom mengikuti urutan kanonik di LABELS.
     */
    public function stageOrder(): array
    {
        return array_keys(self::LABELS);
    }

    private function isRegress(OrderItem $item, string $from, string $to): bool
    {
        $stages = $this->stagesFor($item);
        $fromIdx = array_search($from, $stages, true);
        $toIdx = array_search($to, $stages, true);

        return $fromIdx !== false && $toIdx !== false && $toIdx < $fromIdx;
    }
}
