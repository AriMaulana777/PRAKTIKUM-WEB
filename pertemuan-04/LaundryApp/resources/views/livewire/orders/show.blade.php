<div class="mx-auto" style="max-width: 1000px">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ route('orders.index') }}" class="small">← Kembali</a>
            <h1 class="h4 font-monospace mb-0">{{ $order->order_number }}</h1>
        </div>
        <a href="{{ route('orders.print', $order) }}" target="_blank" class="btn btn-dark btn-sm">Cetak Nota</a>
    </div>

    @include('partials.component-flash')

    <div class="row g-3 mb-3">
        <div class="col-md-8">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h2 class="h6">Pelanggan</h2>
                <div class="small">
                    <div class="fw-medium">{{ $order->customer->name }}</div>
                    <div class="text-secondary">{{ $order->customer->phone }}</div>
                    @if($order->customer->address)<div class="text-secondary">{{ $order->customer->address }}</div>@endif
                </div>
                @if($order->notes)
                    <div class="mt-3 small">
                        <div class="text-secondary text-uppercase" style="font-size: .7rem">Catatan Order</div>
                        {{ $order->notes }}
                    </div>
                @endif
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h2 class="h6">Info Order</h2>
                <dl class="small mb-0">
                    <div class="d-flex justify-content-between"><dt class="text-secondary fw-normal">Cabang</dt><dd class="mb-1">{{ $order->branch->name }}</dd></div>
                    <div class="d-flex justify-content-between"><dt class="text-secondary fw-normal">Diterima</dt><dd class="mb-1">{{ $order->received_at->format('d-m-Y H:i') }}</dd></div>
                    <div class="d-flex justify-content-between"><dt class="text-secondary fw-normal">Estimasi</dt><dd class="mb-1">{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</dd></div>
                    <div class="d-flex justify-content-between"><dt class="text-secondary fw-normal">Status</dt><dd class="mb-1">{{ $order->statusLabel() }}</dd></div>
                    <div class="d-flex justify-content-between"><dt class="text-secondary fw-normal">Pembayaran</dt><dd class="mb-0">{{ $order->payment_status->value }}</dd></div>
                </dl>
            </div></div>
        </div>
    </div>

    @php
        $statusService = app(\App\Services\ItemStatusService::class);
        $labels = \App\Services\ItemStatusService::LABELS;
    @endphp
    <div class="card shadow-sm card-body mb-3">
        <h2 class="h6 mb-2">Status Produksi</h2>
        <div class="d-flex flex-column gap-2">
            @foreach($order->items as $item)
                @php
                    $stages = $statusService->stagesFor($item);
                    $idx = array_search($item->status, $stages, true);
                @endphp
                <div class="d-flex flex-wrap align-items-center gap-3 small">
                    <div style="width: 14rem" class="flex-shrink-0">
                        <div class="fw-medium">{{ $item->service_name_snapshot }}</div>
                        <div class="text-secondary"><x-qty :value="$item->quantity" /> {{ $item->unit_snapshot }}</div>
                    </div>
                    <div class="d-flex gap-1 overflow-x-auto flex-grow-1">
                        @foreach($stages as $i => $stage)
                            <span class="badge fw-normal flex-shrink-0 {{ $i === $idx ? 'text-bg-primary fw-semibold' : ($idx !== false && $i < $idx ? 'text-bg-success-subtle text-success-emphasis' : 'text-bg-light border text-secondary') }}">
                                {{ $labels[$stage] ?? $stage }}
                            </span>
                        @endforeach
                    </div>
                    @can('production.view')
                        <a href="{{ route('production.show', $order) }}" class="flex-shrink-0">Kelola</a>
                    @endcan
                </div>
            @endforeach
        </div>
    </div>

    <div class="card shadow-sm table-responsive mb-3">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Layanan</th><th class="text-end">Qty</th><th class="text-end">Harga</th>
                    <th class="text-end">Subtotal</th><th>Catatan</th><th class="text-end">Status</th>
                </tr>
            </thead>
            <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <div>{{ $item->service_name_snapshot }}</div>
                        <div class="small text-secondary">{{ $item->unit_snapshot }}</div>
                        <details class="small text-secondary">
                            <summary>Riwayat status</summary>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach($item->histories as $h)
                                    <li>{{ $h->created_at?->format('d/m H:i') }} — {{ $h->from_status ? ($labels[$h->from_status] ?? $h->from_status) : '—' }} → {{ $labels[$h->to_status] ?? $h->to_status }} ({{ $h->user->name }}){{ $h->note ? ': '.$h->note : '' }}</li>
                                @endforeach
                            </ul>
                        </details>
                    </td>
                    <td class="text-end">{{ rtrim(rtrim(number_format($item->quantity, 3, '.', ','), '0'), '.') }}</td>
                    <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    <td class="small text-secondary">{{ $item->item_notes }}</td>
                    <td class="text-end"><x-item-status :status="$item->status" /></td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="table-light">
                <tr><td colspan="3" class="text-end text-secondary">Subtotal</td><td class="text-end">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td><td colspan="2"></td></tr>
                @if($order->discount_amount > 0)
                    <tr><td colspan="3" class="text-end text-secondary">Diskon</td><td class="text-end">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td><td colspan="2"></td></tr>
                @endif
                <tr><td colspan="3" class="text-end fw-semibold">Total</td><td class="text-end fw-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>

    {{-- Fitur Pertemuan 5, 6, dan 7 (di luar modul 3): pembayaran, komplain, penyerahan, pembatalan --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        @can('pay', $order)
            @if($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->status !== \App\Enums\OrderStatus::Cancelled)
                <x-btn variant="success" :href="route('payments.create', $order)">Bayar / DP</x-btn>
            @endif
        @endcan
        @can('complaints.manage')<x-btn variant="secondary" :href="route('complaints.create', ['order' => $order->id])">Catat Komplain</x-btn>@endcan
    </div>

    @if($order->payments->isNotEmpty())
        <div class="card shadow-sm table-responsive mb-3">
            <h2 class="h6 p-3 mb-0">Pembayaran</h2>
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>No.</th><th>Waktu</th><th>Metode</th><th>Referensi</th><th>Penerima</th><th class="text-end">Nominal</th></tr></thead>
                <tbody>
                @foreach($order->payments as $p)
                    <tr>
                        <td>{{ $p->payment_number }}</td><td>{{ $p->paid_at->format('d/m/Y H:i') }}</td><td>{{ $p->method->name }}</td>
                        <td>{{ $p->reference_number ?: '—' }}</td><td>{{ $p->receiver->name }}</td>
                        <td class="text-end"><x-money :value="$p->amount" /></td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="table-light"><tr><td colspan="5" class="text-end">Dibayar / Sisa</td><td class="text-end"><x-money :value="$order->paid_amount" /> / <x-money :value="$order->remaining" /></td></tr></tfoot>
            </table>
        </div>
    @endif

    @if($order->complaints->isNotEmpty())
        <div class="card shadow-sm card-body small mb-3">
            <h2 class="h6">Komplain</h2>
            <ul class="mb-0">
                @foreach($order->complaints as $c)
                    <li><a class="text-decoration-none" href="{{ route('complaints.show', $c) }}">#{{ $c->id }}</a> — {{ \App\Models\Complaint::STATUSES[$c->status] ?? $c->status }}: {{ \Illuminate\Support\Str::limit($c->description, 80) }}</li>
                @endforeach
            </ul>
        </div>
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
