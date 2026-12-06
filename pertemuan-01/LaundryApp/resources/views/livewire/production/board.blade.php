<div>
    <x-page-title title="Produksi" />

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif

    @php $tabs = ['queue' => 'Antrean', 'qc' => 'QC', 'ready' => 'Siap Diambil']; @endphp
    <ul class="nav nav-tabs mb-3">
        @foreach($tabs as $key => $label)
            <li class="nav-item">
                <button type="button" wire:click="$set('tab', '{{ $key }}')" class="nav-link {{ $tab === $key ? 'active' : '' }}">
                    {{ $label }} <span class="badge text-bg-secondary">{{ $counts[$key] }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    @if($tab === 'ready')
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Nota</th><th>Pelanggan</th><th>Item</th><th>Pembayaran</th><th class="text-end">Sisa</th><th></th></tr></thead>
                    <tbody>
                    @forelse($orders as $o)
                        <tr wire:key="ro-{{ $o->id }}">
                            <td><a class="text-decoration-none" href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a></td>
                            <td>{{ $o->customer->name }}</td>
                            <td>{{ $o->items->count() }} item</td>
                            <td><x-badge :status="$o->payment_status" /></td>
                            <td class="text-end"><x-money :value="$o->remaining" /></td>
                            <td class="text-end">
                                @can('handover', $o)
                                    @if($o->payment_status !== \App\Enums\PaymentStatus::Paid)
                                        @can('orders.handover_unpaid')
                                            <label class="small me-2"><input type="checkbox" class="form-check-input" wire:model="receivable.{{ $o->id }}"> piutang</label>
                                        @endcan
                                    @endif
                                    <button type="button" class="btn btn-success btn-sm" wire:click="handover({{ $o->id }})" wire:loading.attr="disabled">Serahkan</button>
                                    @error('order.'.$o->id)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada order siap diambil.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="row g-2 mb-3">
            @if($tab === 'queue')
                <div class="col-6 col-md-3">
                    <select wire:model.live="status" class="form-select">
                        <option value="">Semua tahap</option>
                        @foreach(\App\Enums\ItemStatus::cases() as $s)
                            @if(!in_array($s, [\App\Enums\ItemStatus::QualityCheck, \App\Enums\ItemStatus::Ready], true))
                                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-6 col-md-3"><input type="date" wire:model.live="date" class="form-control"></div>
        </div>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Nota</th><th>Item</th><th>Jumlah</th><th>Status</th><th>Ubah status</th></tr></thead>
                    <tbody>
                    @forelse($items as $item)
                        <tr wire:key="it-{{ $item->id }}">
                            <td>
                                <a class="text-decoration-none" href="{{ route('orders.show', $item->order) }}">{{ $item->order->order_number }}</a>
                                <div class="small text-secondary">{{ $item->order->customer->name }} · est. {{ $item->order->estimated_completion_at?->format('d/m H:i') }}</div>
                            </td>
                            <td>{{ $item->service_name_snapshot }}@if($item->item_notes)<div class="small text-secondary">{{ $item->item_notes }}</div>@endif</td>
                            <td><x-qty :value="$item->quantity" /> {{ $item->unit_snapshot }}</td>
                            <td><x-badge :status="$item->status" /></td>
                            <td style="min-width: 320px">
                                @can('updateProduction', $item->order)
                                    <div class="input-group input-group-sm">
                                        <select wire:model="to.{{ $item->id }}" class="form-select">
                                            @foreach($item->status->allowedNext() as $next)
                                                <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" wire:model="notes.{{ $item->id }}" class="form-control" placeholder="Catatan">
                                        <button type="button" class="btn btn-dark" wire:click="changeStatus({{ $item->id }})" wire:loading.attr="disabled">Ubah</button>
                                    </div>
                                    @error('item.'.$item->id)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada item.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</div>
