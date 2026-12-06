<?php

namespace App\Livewire\PaymentMethods;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Metode Bayar')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('master.view');
    }

    public function render()
    {
        return view('livewire.payment-methods.index', ['methods' => PaymentMethod::orderBy('name')->get()]);
    }
}
