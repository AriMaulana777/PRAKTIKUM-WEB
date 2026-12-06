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

    #[Url(except: '')]
    public string $back = '';

    public string $name = '';

    public string $phone = '';

    public string $type = 'umum';

    public string $address = '';

    public string $notes = '';

    public function boot(): void
    {
        Gate::authorize('customers.manage');
    }

    public function mount(?Customer $customer = null): void
    {
        if ($customer?->exists) {
            $this->customerId = $customer->id;
            $this->fill($customer->only(['name', 'phone', 'type']));
            $this->address = (string) $customer->address;
            $this->notes = (string) $customer->notes;
        }
    }

    public function save()
    {
        $this->phone = preg_replace('/[\s\-]+/', '', $this->phone);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^\+?[0-9]{8,20}$/', Rule::unique('customers', 'phone')->ignore($this->customerId)],
            'address' => ['nullable', 'string', 'max:500'],
            'type' => ['required', Rule::in(array_keys(Customer::TYPES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Nomor HP harus berupa angka 8–20 digit.',
            'phone.unique' => 'Nomor HP sudah terdaftar.',
        ], ['name' => 'nama', 'phone' => 'nomor HP', 'type' => 'tipe', 'address' => 'alamat']);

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
