<div class="mx-auto" style="max-width: 1300px">
    <x-page-title title="Pembayaran (cabang aktif)" />
    <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
        <input type="date" wire:model.live="date" class="form-control w-auto">
        <button type="button" class="btn btn-outline-secondary" wire:click="$set('date', '')">Reset</button>
        <span class="ms-3 small text-secondary">Total{{ $date ? ' tanggal '.\Carbon\Carbon::parse($date)->format('d/m/Y') : '' }}: <strong><x-money :value="$total" /></strong></span>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>No. Pembayaran</th><th>Nota</th><th>Waktu</th><th>Metode</th><th>Referensi</th><th>Penerima</th><th class="text-end">Nominal</th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr wire:key="pay-{{ $p->id }}">
                    <td>{{ $p->payment_number }}</td>
                    <td><a class="text-decoration-none" href="{{ route('orders.show', $p->order) }}">{{ $p->order->order_number }}</a></td>
                    <td>{{ $p->paid_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->method->name }}</td>
                    <td>{{ $p->reference_number ?: '—' }}</td>
                    <td>{{ $p->receiver->name }}</td>
                    <td class="text-end"><x-money :value="$p->amount" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
