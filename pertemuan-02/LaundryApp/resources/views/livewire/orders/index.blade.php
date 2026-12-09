<div>
    <x-page-title title="Daftar Order">
        @can('orders.create')<x-btn :href="route('orders.create')">+ Order Baru</x-btn>@endcan
    </x-page-title>

    <div class="row g-2 mb-3">
        <div class="col-12 col-md-3"><input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Nota / nama / HP"></div>
        <div class="col-6 col-md-2">
            <select wire:model.live="status" class="form-select">
                <option value="">Semua status</option>
                @foreach(\App\Enums\OrderStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select wire:model.live="payment" class="form-select">
                <option value="">Semua pembayaran</option>
                @foreach(\App\Enums\PaymentStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2"><input type="date" wire:model.live="date" class="form-control"></div>
        <div class="col-6 col-md-2"><button type="button" wire:click="resetFilters" class="btn btn-outline-secondary w-100">Reset</button></div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Nota</th><th>Pelanggan</th><th>Diterima</th><th>Estimasi</th><th class="text-end">Total</th><th>Status</th><th>Bayar</th></tr></thead>
                <tbody>
                @forelse($orders as $o)
                    <tr wire:key="o-{{ $o->id }}">
                        <td><a class="text-decoration-none" href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a></td>
                        <td>{{ $o->customer->name }}</td>
                        <td>{{ $o->received_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $o->estimated_completion_at?->format('d/m H:i') }}</td>
                        <td class="text-end"><x-money :value="$o->total_amount" /></td>
                        <td><x-badge :status="$o->status" /></td>
                        <td><x-badge :status="$o->payment_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada order.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
