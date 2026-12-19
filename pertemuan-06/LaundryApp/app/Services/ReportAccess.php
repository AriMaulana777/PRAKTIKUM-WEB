<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/** Aturan akses laporan yang dipakai bersama oleh halaman laporan dan ekspor CSV. */
class ReportAccess
{
    /** Kasir (tanpa reports.full): hanya laporan penjualan & pembayaran harian. */
    public static function canView(User $user, string $type): bool
    {
        return $user->can('reports.full') || in_array($type, ['sales', 'payments'], true);
    }

    /** Owner: semua cabang; selain owner: cabang yang ditugaskan. */
    public static function allowedBranches(User $user)
    {
        return $user->isOwner()
            ? Branch::orderBy('name')->get()
            : $user->branches()->orderBy('name')->get();
    }

    public static function resolveBranchIds(User $user, ?int $requested): array
    {
        $allowed = self::allowedBranches($user)->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($requested) {
            abort_unless(in_array($requested, $allowed, true), 403, 'Anda tidak memiliki akses ke cabang tersebut.');

            return [$requested];
        }

        return $allowed;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function range(User $user, ?string $from, ?string $to): array
    {
        if (!$user->can('reports.full')) {
            return [today(), today()];
        }

        try {
            $f = Carbon::parse($from ?: now()->startOfMonth()->toDateString())->startOfDay();
            $t = Carbon::parse($to ?: today()->toDateString())->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['from' => 'Format tanggal tidak valid.']);
        }

        if ($t->lt($f)) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus setelah tanggal awal.']);
        }
        if ($f->diffInDays($t) > 366) {
            throw ValidationException::withMessages(['to' => 'Rentang periode maksimal 366 hari.']);
        }

        return [$f, $t];
    }
}
