<?php

namespace App\Livewire\PaymentMethods;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Metode Bayar')]
class Form extends Component
{
    #[Locked]
    public ?int $methodId = null;

    public string $code = '';

    public string $name = '';

    public string $type = 'cash';

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function mount(?PaymentMethod $paymentMethod = null): void
    {
        if ($paymentMethod?->exists) {
            $this->methodId = $paymentMethod->id;
            $this->code = $paymentMethod->code;
            $this->name = $paymentMethod->name;
            $this->type = $paymentMethod->type;
            $this->isActive = $paymentMethod->is_active;
        }
    }

    public function save()
    {
        $this->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('payment_methods', 'code')->ignore($this->methodId)],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(array_keys(PaymentMethod::TYPES))],
        ], [], ['code' => 'kode', 'name' => 'nama', 'type' => 'tipe']);

        $data = ['code' => $this->code, 'name' => $this->name, 'type' => $this->type, 'is_active' => $this->isActive];

        $this->methodId
            ? PaymentMethod::findOrFail($this->methodId)->update($data)
            : PaymentMethod::create($data);

        session()->flash('success', 'Metode pembayaran disimpan.');

        return $this->redirectRoute('payment-methods.index');
    }

    public function render()
    {
        return view('livewire.payment-methods.form', ['types' => PaymentMethod::TYPES]);
    }
}
