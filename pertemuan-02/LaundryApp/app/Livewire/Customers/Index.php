<?php

namespace App\Livewire\Customers;

use App\Livewire\Concerns\Notifies;
use App\Models\Customer;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pelanggan')]
class Index extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    public function boot(): void
    {
        Gate::authorize('customers.view'); // semua role, termasuk kasir
    }

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Gate::authorize('customers.manage');

        $customer = Customer::findOrFail($id);

        // Pelanggan yang sudah punya order tidak boleh dihapus (riwayat transaksi).
        if ($customer->orders()->exists()) {
            $this->notify('error', 'Pelanggan sudah memiliki order dan tidak dapat dihapus. Nonaktifkan saja.');

            return;
        }

        $customer->delete();
        $this->notify('success', 'Pelanggan dihapus.');
    }

    public function render()
    {
        $customers = Customer::query()
            ->search($this->search)
            ->when($this->type, fn ($q, $t) => $q->where('type', $t))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.customers.index', compact('customers'));
    }
}
