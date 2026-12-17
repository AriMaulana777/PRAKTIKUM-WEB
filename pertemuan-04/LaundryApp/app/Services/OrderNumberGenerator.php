<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\OrderSequence;

class OrderNumberGenerator
{
    /**
     * Generate nomor nota unik per cabang + per hari.
     * Format: LDR-{KODE_CABANG}-{YYYYMMDD}-{000001}
     * Contoh: LDR-BJM-20261128-000123
     *
     * HARUS dipanggil di dalam DB::transaction() agar row lock
     * bekerja dan sequence tidak balapan dengan request lain.
     */
    public function generate(int $branchId): string
    {
        $period = now()->format('Ymd');
        $branch = Branch::findOrFail($branchId);

        // Pastikan row sequence ada. firstOrCreate tidak memakai row lock,
        // tapi ini aman karena ada unique index (branch_id, period):
        // jika dua request bersamaan mencoba create, salah satunya gagal
        // dan akan di-retry oleh query lockForUpdate di bawah.
        OrderSequence::firstOrCreate(
            ['branch_id' => $branchId, 'period' => $period],
            ['last_number' => 0]
        );

        // Kunci row dan naikkan counter
        $sequence = OrderSequence::where('branch_id', $branchId)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        $sequence->increment('last_number');
        $sequence->refresh();

        return sprintf(
            'LDR-%s-%s-%06d',
            $branch->code,
            $period,
            $sequence->last_number
        );
    }
}
