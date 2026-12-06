<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NumberSequenceService
{
    /**
     * Nomor urut berikutnya per (jenis, cabang, tanggal).
     * WAJIB dipanggil di dalam DB::transaction() agar lockForUpdate efektif.
     * Tidak memakai COUNT(*)+1 karena rawan nomor ganda saat transaksi bersamaan.
     */
    public function next(string $type, int $branchId, CarbonInterface $date): int
    {
        $day = $date->toDateString();

        DB::table('number_sequences')->insertOrIgnore([
            'type' => $type,
            'branch_id' => $branchId,
            'seq_date' => $day,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('number_sequences')
            ->where('type', $type)
            ->where('branch_id', $branchId)
            ->where('seq_date', $day)
            ->lockForUpdate()
            ->first();

        $next = $row->last_number + 1;

        DB::table('number_sequences')->where('id', $row->id)->update([
            'last_number' => $next,
            'updated_at' => now(),
        ]);

        return $next;
    }
}
