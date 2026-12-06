<div class="mx-auto" style="max-width: 1000px">
    <x-page-title :title="$customer->name">
        @can('customers.manage')<x-btn variant="secondary" :href="route('customers.edit', $customer)">Ubah</x-btn>@endcan
        @can('orders.create')<x-btn :href="route('orders.create', ['customer' => $customer->id])">Order Baru</x-btn>@endcan
    </x-page-title>

    <div class="card shadow-sm mb-3">
        <div class="card-body row g-3 small">
            <div class="col-6"><div class="text-secondary">No. HP</div>{{ $customer->phone }}</div>
            <div class="col-6"><div class="text-secondary">Tipe</div>{{ \App\Models\Customer::TYPES[$customer->type] ?? $customer->type }}</div>
            <div class="col-12"><div class="text-secondary">Alamat</div>{{ $customer->address ?: '-' }}</div>
            <div class="col-12"><div class="text-secondary">Catatan</div>{{ $customer->notes ?: '-' }}</div>
        </div>
    </div>

    <div class="card shadow-sm table-responsive">
        <h2 class="h6 p-3 mb-0">Riwayat Order (cabang yang dapat Anda akses)</h2>
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Nota</th><th>Cabang</th><th>Tanggal</th><th class="text-end">Total</th><th class="text-end">Status</th></tr></thead>
            <tbody>
            @forelse($orders as $o)
                <tr>
                    <td><a class="text-decoration-none" href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a></td>
                    <td>{{ $o->branch->name }}</td>
                    <td>{{ $o->received_at->format('d/m/Y H:i') }}</td>
                    <td class="text-end"><x-money :value="$o->total_amount" /></td>
                    <td class="text-end"><x-badge :status="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada order.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
