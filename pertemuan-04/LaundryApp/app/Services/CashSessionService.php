<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function current(User $user, int $branchId): ?CashSession
    {
        return CashSession::where('branch_id', $branchId)
            ->where('cashier_id', $user->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    public function open(User $user, int $branchId, int $openingCash): CashSession
    {
        abort_unless($user->hasBranchAccess($branchId), 403);

        return DB::transaction(function () use ($user, $branchId, $openingCash) {
            if ($this->current($user, $branchId)) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'Masih ada sesi kas yang terbuka. Tutup sesi tersebut terlebih dahulu.',
                ]);
            }

            $session = CashSession::create([
                'branch_id' => $branchId,
                'cashier_id' => $user->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'status' => 'open',
            ]);

            AuditLogger::log('cash.opened', $session, null, ['opening_cash' => $openingCash]);

            return $session;
        });
    }

    public function close(User $user, CashSession $session, int $physicalCash, ?string $notes = null): CashSession
    {
        abort_unless($user->hasBranchAccess($session->branch_id), 403);

        return DB::transaction(function () use ($session, $physicalCash, $notes) {
            $locked = CashSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'physical_cash' => 'Sesi kas sudah ditutup.',
                ]);
            }

            $cashIn = (int) Payment::where('cash_session_id', $locked->id)
                ->where('status', 'posted')
                ->whereHas('method', fn ($q) => $q->where('type', 'cash'))
                ->sum('amount');

            $system = $locked->opening_cash + $cashIn;

            $locked->update([
                'closed_at' => now(),
                'system_cash' => $system,
                'physical_cash' => $physicalCash,
                'difference' => $physicalCash - $system,
                'status' => 'closed',
                'notes' => $notes,
            ]);

            AuditLogger::log('cash.closed', $locked, null, [
                'system_cash' => $system,
                'physical_cash' => $physicalCash,
                'difference' => $physicalCash - $system,
            ]);

            return $locked;
        });
    }
}
