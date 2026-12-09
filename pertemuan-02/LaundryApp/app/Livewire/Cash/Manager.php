<?php

namespace App\Livewire\Cash;

use App\Models\CashSession;
use App\Services\BranchContext;
use App\Services\CashSessionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use App\Livewire\Concerns\Notifies;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sesi Kas')]
class Manager extends Component
{
    use Notifies;

    public $openingCash = 0;

    public $physicalCash = '';

    public string $notes = '';

    public function boot(): void
    {
        Gate::authorize('cash.manage');
    }

    public function open(CashSessionService $cash): void
    {
        $this->validate(['openingCash' => ['required', 'integer', 'min:0', 'max:100000000']], [], ['openingCash' => 'kas awal']);

        try {
            $cash->open(auth()->user(), app(BranchContext::class)->id(), (int) $this->openingCash);
        } catch (ValidationException $e) {
            $this->addError('openingCash', collect($e->errors())->flatten()->first());

            return;
        }

        $this->notify('success', 'Sesi kas dibuka.');
    }

    public function close(int $sessionId, CashSessionService $cash): void
    {
        $session = CashSession::findOrFail($sessionId);
        $user = auth()->user();
        abort_unless($session->cashier_id === $user->id || $user->can('reports.full'), 403);

        $this->validate([
            'physicalCash' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['physicalCash' => 'kas fisik']);

        try {
            $closed = $cash->close($user, $session, (int) $this->physicalCash, $this->notes ?: null);
        } catch (ValidationException $e) {
            $this->addError('physicalCash', collect($e->errors())->flatten()->first());

            return;
        }

        $this->reset(['physicalCash', 'notes']);
        $this->notify('success', 'Sesi kas ditutup. Selisih: Rp '.number_format($closed->difference, 0, ',', '.'));
    }

    public function render(CashSessionService $cash, BranchContext $branchContext)
    {
        $user = auth()->user();
        $branchId = $branchContext->id();

        return view('livewire.cash.manager', [
            'current' => $cash->current($user, $branchId),
            'sessions' => CashSession::with('cashier')
                ->where('branch_id', $branchId)
                ->when(!$user->can('reports.full'), fn ($q) => $q->where('cashier_id', $user->id))
                ->latest('id')->limit(20)->get(),
        ]);
    }
}
