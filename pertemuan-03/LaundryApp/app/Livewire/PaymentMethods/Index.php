<?php

namespace App\Livewire\PaymentMethods;

use App\Livewire\Concerns\Notifies;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Metode Pembayaran')]
class Index extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function delete(int $id): void
    {
        $method = PaymentMethod::findOrFail($id);

        if (Payment::where('payment_method_id', $method->id)->exists()) {
            $this->notify('error', 'Metode pembayaran sudah dipakai pada pembayaran. Nonaktifkan saja.');

            return;
        }

        $method->delete();
        $this->notify('success', 'Metode pembayaran dihapus.');
    }

    public function render()
    {
        $methods = PaymentMethod::orderBy('sort_order')->orderBy('name')->paginate(20);

        return view('livewire.payment-methods.index', compact('methods'));
    }
}
