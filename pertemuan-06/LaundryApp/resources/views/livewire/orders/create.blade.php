<div class="mx-auto" style="max-width: 1100px">
    <div class="card shadow-sm"><div class="card-body">
        <h1 class="h5 mb-1">Buat Order Baru</h1>
        <p class="small text-secondary mb-3">Cabang aktif: <strong>{{ $activeBranch?->name }}</strong></p>

        @if($errors->any())
            <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form wire:submit="save">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Pelanggan</label>
                    <select wire:model="customerId" class="form-select @error('customerId') is-invalid @enderror" required>
                        <option value="">-- pilih pelanggan --</option>
                        @foreach($this->customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} — {{ $c->phone }}</option>
                        @endforeach
                    </select>
                    @error('customerId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Pelanggan baru? <a href="{{ route('customers.create') }}" target="_blank">Tambah di sini</a>.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Estimasi Selesai</label>
                    <input type="datetime-local" wire:model="estimatedCompletionAt" class="form-control @error('estimatedCompletionAt') is-invalid @enderror">
                    @error('estimatedCompletionAt')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan Order (opsional)</label>
                    <textarea wire:model="notes" rows="2" class="form-control" placeholder="Contoh: pisahkan pakaian putih"></textarea>
                </div>
            </div>

            <h2 class="h6">Item</h2>
            <div class="table-responsive border rounded">
                <table class="table align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 20rem">Layanan</th>
                            <th class="text-end" style="width: 7rem">Qty</th>
                            <th>Catatan Item</th>
                            <th class="text-end" style="width: 7rem">Harga</th>
                            <th class="text-end" style="width: 8rem">Subtotal</th>
                            <th style="width: 4rem"></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $i => $item)
                        <tr wire:key="item-{{ $i }}">
                            <td>
                                <select wire:model.live="items.{{ $i }}.service_id" class="form-select @error('items.'.$i.'.service_id') is-invalid @enderror">
                                    <option value="">-- pilih layanan --</option>
                                    @foreach($this->services as $s)
                                        <option value="{{ $s['id'] }}">{{ $s['name'] }} ({{ $s['unit'] }}) — Rp {{ number_format($s['price'], 0, ',', '.') }}/{{ $s['unit'] }}</option>
                                    @endforeach
                                </select>
                                @error('items.'.$i.'.service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if($lines[$i]['service'])
                                    <div class="form-text">Min {{ rtrim(rtrim(number_format($lines[$i]['service']['minimum_quantity'], 3, '.', ''), '0'), '.') }} {{ $lines[$i]['service']['unit'] }} · step {{ rtrim(rtrim(number_format($lines[$i]['service']['quantity_step'], 3, '.', ''), '0'), '.') }}</div>
                                @endif
                            </td>
                            <td>
                                <input type="number" step="0.001" min="0" wire:model.live.debounce.300ms="items.{{ $i }}.quantity"
                                       class="form-control text-end @error('items.'.$i.'.quantity') is-invalid @enderror">
                                @error('items.'.$i.'.quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text text-end">{{ $lines[$i]['service']['unit'] ?? '' }}</div>
                            </td>
                            <td><input type="text" wire:model="items.{{ $i }}.item_notes" maxlength="500" class="form-control" placeholder="Opsional"></td>
                            <td class="text-end pt-3">Rp {{ number_format($lines[$i]['unit_price'], 0, ',', '.') }}</td>
                            <td class="text-end fw-medium pt-3">Rp {{ number_format($lines[$i]['subtotal'], 0, ',', '.') }}</td>
                            <td class="text-center pt-2">
                                <button type="button" class="btn btn-link text-danger" wire:click="removeItem({{ $i }})" @disabled(count($items) === 1)>✕</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="addItem">+ Tambah Item</button>
                <div class="text-end">
                    <div class="small text-secondary">Total</div>
                    <div class="fs-3 fw-bold">Rp {{ number_format($grandTotal, 0, ',', '.') }}</div>
                </div>
            </div>
            @error('items')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan Order</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div></div>
</div>
