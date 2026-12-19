<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PaymentSequence;

class PaymentNumberGenerator
{
    /**
     * Format: PAY-{KODE}-{YYYYMMDD}-{000001}
     * WAJIB dipanggil di dalam DB::transaction() agar row lock efektif.
     */
    public function generate(int $branchId): string
    {
        $period = now()->format('Ymd');
        $branch = Branch::findOrFail($branchId);

        PaymentSequence::firstOrCreate(
            ['branch_id' => $branchId, 'period' => $period],
            ['last_number' => 0]
        );

        $sequence = PaymentSequence::where('branch_id', $branchId)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        $sequence->increment('last_number');
        $sequence->refresh();

        return sprintf('PAY-%s-%s-%06d', $branch->code, $period, $sequence->last_number);
    }
}
