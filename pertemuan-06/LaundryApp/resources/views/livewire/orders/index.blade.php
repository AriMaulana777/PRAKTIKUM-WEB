<div class="mx-auto" style="max-width: 1200px">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Daftar Order</h1>
        @can('orders.create')<a href="{{ route('orders.create') }}" class="btn btn-primary btn-sm">+ Order Baru</a>@endcan
    </div>

    <div class="card shadow-sm card-body py-2 mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari no. nota / pelanggan" class="form-control form-control-sm" style="width: 16rem">
            <select wire:model.live="status" class="form-select form-select-sm w-auto">
                <option value="">Semua status</option>
                @foreach($statusLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
            <input type="date" wire:model.live="from" class="form-control form-control-sm w-auto">
            <input type="date" wire:model.live="to" class="form-control form-control-sm w-auto">
            @if($hasFilter)
                <button type="button" wire:click="resetFilters" class="btn btn-link btn-sm">Reset</button>
            @endif
        </div>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Nota</th><th>Pelanggan</th><th class="text-end">Total</th>
                    <th class="text-center">Status</th><th>Diterima</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr wire:key="o-{{ $order->id }}">
                    <td class="font-monospace small">{{ $order->order_number }}</td>
                    <td>{{ $order->customer->name ?? '-' }}<div class="small text-secondary">{{ $order->customer->phone ?? '' }}</div></td>
                    <td class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td class="text-center"><span class="badge text-bg-light border">{{ $order->statusLabel() }}</span></td>
                    <td class="small text-secondary">{{ $order->received_at->format('d-m-Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('orders.show', $order) }}" class="small me-2">Lihat</a>
                        <a href="{{ route('orders.print', $order) }}" target="_blank" class="small">Cetak</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada order. Klik "Order Baru" untuk mulai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
