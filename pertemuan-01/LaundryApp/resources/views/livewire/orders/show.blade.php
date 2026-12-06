<div class="mx-auto" style="max-width: 1100px">
    <x-page-title :title="$order->order_number">
        <x-badge :status="$order->status" />
        <x-badge :status="$order->payment_status" />
    </x-page-title>

    <div class="d-flex flex-wrap gap-2 mb-3">
        @can('pay', $order)
            @if($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->status !== \App\Enums\OrderStatus::Cancelled)
                <x-btn variant="success" :href="route('payments.create', $order)">Bayar / DP</x-btn>
            @endif
        @endcan
        <x-btn variant="secondary" :href="route('orders.receipt', [$order, 'width' => 58])" target="_blank">Cetak Nota 58mm</x-btn>
        <x-btn variant="secondary" :href="route('orders.receipt', [$order, 'width' => 80])" target="_blank">Cetak Nota 80mm</x-btn>
        @can('complaints.manage')<x-btn variant="secondary" :href="route('complaints.create', ['order' => $order->id])">Catat Komplain</x-btn>@endcan
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm h-100"><div class="card-body small">
                <div><span class="text-secondary">Pelanggan:</span> <a class="text-decoration-none" href="{{ route('customers.show', $order->customer) }}">{{ $order->customer->name }}</a> ({{ $order->customer->phone }})</div>
                <div><span class="text-secondary">Cabang:</span> {{ $order->branch->name }}</div>
                <div><span class="text-secondary">Diterima:</span> {{ $order->received_at->format('d/m/Y H:i') }} oleh {{ $order->creator->name }}</div>
                <div><span class="text-secondary">Estimasi selesai:</span> {{ $order->estimated_completion_at?->format('d/m/Y H:i') }}</div>
                @if($order->completed_at)<div><span class="text-secondary">Diserahkan:</span> {{ $order->completed_at->format('d/m/Y H:i') }}</div>@endif
                @if($order->cancelled_at)<div class="text-danger"><span class="text-secondary">Dibatalkan:</span> {{ $order->cancelled_at->format('d/m/Y H:i') }} — {{ $order->cancel_reason }}</div>@endif
                @if($order->notes)<div><span class="text-secondary">Catatan:</span> {{ $order->notes }}</div>@endif
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm h-100"><div class="card-body small">
                <div class="d-flex justify-content-between"><span>Subtotal</span><x-money :value="$order->subtotal" /></div>
                <div class="d-flex justify-content-between"><span>Diskon</span><span>- <x-money :value="$order->discount_amount" /></span></div>
                <div class="d-flex justify-content-between"><span>Biaya tambahan</span><x-money :value="$order->additional_fee" /></div>
                <div class="d-flex justify-content-between fw-bold fs-6 border-top pt-1 mt-1"><span>Total</span><x-money :value="$order->total_amount" /></div>
                <div class="d-flex justify-content-between"><span>Dibayar</span><x-money :value="$order->paid_amount" /></div>
                <div class="d-flex justify-content-between fw-semibold"><span>Sisa</span><x-money :value="$order->remaining" /></div>
            </div></div>
        </div>
    </div>

    <div class="card shadow-sm table-responsive mb-3">
        <h2 class="h6 p-3 mb-0">Item</h2>
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Layanan</th><th>Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th><th class="text-end">Status</th></tr></thead>
            <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <div class="fw-medium">{{ $item->service_name_snapshot }}</div>
                        @if($item->item_notes)<div class="small text-secondary">{{ $item->item_notes }}</div>@endif
                        <details class="small text-secondary mt-1">
                            <summary>Riwayat status</summary>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach($item->histories as $h)
                                    <li>{{ $h->created_at?->format('d/m H:i') }} — {{ $h->from_status?->label() ?? '—' }} → {{ $h->to_status->label() }} ({{ $h->user->name }}){{ $h->note ? ': '.$h->note : '' }}</li>
                                @endforeach
                            </ul>
                        </details>
                    </td>
                    <td><x-qty :value="$item->quantity" /> {{ $item->unit_snapshot }}</td>
                    <td class="text-end"><x-money :value="$item->unit_price" /></td>
                    <td class="text-end"><x-money :value="$item->subtotal" /></td>
                    <td class="text-end"><x-badge :status="$item->status" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card shadow-sm table-responsive mb-3">
        <h2 class="h6 p-3 mb-0">Pembayaran</h2>
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>No.</th><th>Waktu</th><th>Metode</th><th>Referensi</th><th>Penerima</th><th class="text-end">Nominal</th></tr></thead>
            <tbody>
            @forelse($order->payments as $p)
                <tr>
                    <td>{{ $p->payment_number }}</td>
                    <td>{{ $p->paid_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->method->name }}</td>
                    <td>{{ $p->reference_number ?: '—' }}</td>
                    <td>{{ $p->receiver->name }}</td>
                    <td class="text-end"><x-money :value="$p->amount" /></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($order->complaints->isNotEmpty())
        <div class="card shadow-sm mb-3"><div class="card-body small">
            <h2 class="h6">Komplain</h2>
            <ul class="mb-0">
                @foreach($order->complaints as $c)
                    <li><a class="text-decoration-none" href="{{ route('complaints.show', $c) }}">#{{ $c->id }}</a> — {{ \App\Models\Complaint::STATUSES[$c->status] ?? $c->status }}: {{ \Illuminate\Support\Str::limit($c->description, 80) }}</li>
                @endforeach
            </ul>
        </div></div>
    @endif

    <div class="row g-3">
        @can('handover', $order)
            @if($order->status === \App\Enums\OrderStatus::Ready)
                <div class="col-md-6">
                    <form wire:submit="handover" class="card shadow-sm card-body small">
                        <h2 class="h6">Penyerahan Cucian</h2>
                        @if($order->payment_status !== \App\Enums\PaymentStatus::Paid)
                            <p class="text-warning-emphasis">Order belum lunas (sisa <x-money :value="$order->remaining" />).</p>
                            @can('orders.handover_unpaid')
                                <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="asReceivable" wire:model="asReceivable"><label class="form-check-label" for="asReceivable">Serahkan sebagai piutang (disetujui)</label></div>
                            @endcan
                        @endif
                        @error('handover')<div class="text-danger mb-2">{{ $message }}</div>@enderror
                        <div><button class="btn btn-success" wire:loading.attr="disabled">Serahkan ke Pelanggan</button></div>
                    </form>
                </div>
            @endif
        @endcan

        @can('cancel', $order)
            @if(!in_array($order->status, [\App\Enums\OrderStatus::Completed, \App\Enums\OrderStatus::Cancelled], true))
                <div class="col-md-6">
                    <form wire:submit="cancel" class="card shadow-sm card-body small" wire:confirm="Batalkan order ini?">
                        <h2 class="h6">Batalkan Order</h2>
                        <input type="text" wire:model="cancelReason" placeholder="Alasan pembatalan" class="form-control mb-2 @error('cancelReason') is-invalid @enderror">
                        @error('cancelReason')<div class="text-danger mb-2">{{ $message }}</div>@enderror
                        <div><button class="btn btn-danger">Batalkan</button></div>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
