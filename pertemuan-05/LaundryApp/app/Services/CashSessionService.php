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

    /** Wajib ada sebelum menerima pembayaran tunai. */
    public function requireOpenSession(User $user, int $branchId): CashSession
    {
        return $this->current($user, $branchId) ?? throw ValidationException::withMessages([
            'payment_method_id' => 'Buka kasir terlebih dahulu sebelum menerima pembayaran tunai.',
        ]);
    }

    /** Ringkasan sesi: tunai, non-tunai yang diterima kasir selama sesi, dan jumlah transaksi. */
    public function summary(CashSession $session): array
    {
        $success = fn () => Payment::where('status', Payment::STATUS_SUCCESS);

        $cash = $success()->where('cash_session_id', $session->id)
            ->whereHas('method', fn ($q) => $q->where('type', 'cash'));
        $nonCash = $success()
            ->where('branch_id', $session->branch_id)
            ->where('received_by', $session->cashier_id)
            ->where('paid_at', '>=', $session->opened_at)
            ->when($session->closed_at, fn ($q) => $q->where('paid_at', '<=', $session->closed_at))
            ->whereHas('method', fn ($q) => $q->where('type', '!=', 'cash'));

        $cashTotal = (int) (clone $cash)->sum('amount');

        return [
            'cash' => $cashTotal,
            'non_cash' => (int) (clone $nonCash)->sum('amount'),
            'count' => $cash->count() + $nonCash->count(),
            'expected' => $session->opening_cash + $cashTotal,
        ];
    }

    public function openSession(User $user, int $branchId, int $openingCash): CashSession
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

    public function closeSession(User $user, CashSession $session, int $physicalCash, ?string $notes = null): CashSession
    {
        abort_unless($user->hasBranchAccess($session->branch_id), 403);
        abort_unless($session->cashier_id === $user->id, 403, 'Sesi kas milik kasir lain.');

        return DB::transaction(function () use ($session, $physicalCash, $notes) {
            $locked = CashSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'physical_cash' => 'Sesi kas sudah ditutup.',
                ]);
            }

            $cashIn = (int) Payment::where('cash_session_id', $locked->id)
                ->where('status', Payment::STATUS_SUCCESS)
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
