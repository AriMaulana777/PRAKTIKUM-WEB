<?php

namespace App\Livewire\PaymentMethods;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Metode Pembayaran')]
class Form extends Component
{
    #[Locked]
    public ?int $methodId = null;

    public string $code = '';

    public string $name = '';

    public string $type = 'cash';

    public $sortOrder = 0;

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
            $this->sortOrder = $paymentMethod->sort_order;
            $this->isActive = $paymentMethod->is_active;
        }
    }

    public function save()
    {
        $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('payment_methods', 'code')->ignore($this->methodId)],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(PaymentMethod::TYPES)],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ], [], ['code' => 'kode', 'name' => 'nama', 'type' => 'tipe', 'sortOrder' => 'urutan']);

        $data = [
            'code' => $this->code, 'name' => $this->name, 'type' => $this->type,
            'sort_order' => (int) ($this->sortOrder ?: 0), 'is_active' => $this->isActive,
        ];

        if ($this->methodId) {
            PaymentMethod::findOrFail($this->methodId)->update($data);
            session()->flash('success', 'Metode pembayaran diperbarui.');
        } else {
            PaymentMethod::create($data);
            session()->flash('success', 'Metode pembayaran dibuat.');
        }

        return $this->redirectRoute('payment-methods.index');
    }

    public function render()
    {
        return view('livewire.payment-methods.form', ['types' => PaymentMethod::TYPES]);
    }
}
