<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

trait ParsesDateRange
{
    /**
     * Parse rentang tanggal `from`..`to`. Default: awal bulan berjalan s.d. hari ini.
     * Tanggal yang tidak valid memakai default; jika from > to, keduanya ditukar.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function parseRange(Request $request): array
    {
        $from = $this->parseDate($request->input('from'))?->startOfDay() ?? now()->startOfMonth();
        $to = $this->parseDate($request->input('to'))?->endOfDay() ?? now()->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
