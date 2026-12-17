<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Pelanggan')]
class Form extends Component
{
    #[Locked]
    public ?int $customerId = null;

    /** back=order: setelah menyimpan, kembali ke form order dengan pelanggan terpilih. */
    #[Url(except: '')]
    public string $back = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $type = 'umum';

    public string $address = '';

    public string $notes = '';

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('customers.manage');
    }

    public function mount(?Customer $customer = null): void
    {
        if ($customer?->exists) {
            $this->customerId = $customer->id;
            $this->name = $customer->name;
            $this->phone = $customer->phone;
            $this->email = (string) $customer->email;
            $this->type = $customer->type;
            $this->address = (string) $customer->address;
            $this->notes = (string) $customer->notes;
            $this->isActive = $customer->is_active;
        }
    }

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')->ignore($this->customerId)],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'type' => ['required', Rule::in(Customer::TYPES)],
            'notes' => ['nullable', 'string'],
        ], ['phone.unique' => 'Nomor telepon sudah terdaftar.'], ['name' => 'nama', 'phone' => 'telepon', 'type' => 'tipe', 'address' => 'alamat']);

        $data = [
            'name' => $this->name, 'phone' => $this->phone, 'email' => $this->email ?: null,
            'address' => $this->address ?: null, 'type' => $this->type, 'notes' => $this->notes ?: null,
            'is_active' => $this->isActive,
        ];

        if ($this->customerId) {
            Customer::findOrFail($this->customerId)->update($data);
            session()->flash('success', 'Data pelanggan diperbarui.');

            return $this->redirectRoute('customers.index');
        }

        $customer = Customer::create($data);
        session()->flash('success', 'Pelanggan ditambahkan.');

        return $this->back === 'order' && Gate::allows('orders.create')
            ? $this->redirectRoute('orders.create', ['customer' => $customer->id])
            : $this->redirectRoute('customers.index');
    }

    public function render()
    {
        return view('livewire.customers.form', ['types' => Customer::TYPES]);
    }
}
