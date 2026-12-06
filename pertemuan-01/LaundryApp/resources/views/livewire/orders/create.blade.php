<div>
    <x-page-title title="Order Baru" />

    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form wire:submit="save">
        {{-- 1. Pelanggan --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">1. Pelanggan</div>
            <div class="card-body">
                @if($this->customer)
                    <div class="d-flex justify-content-between align-items-center border rounded p-2 bg-light">
                        <div><strong>{{ $this->customer->name }}</strong> · {{ $this->customer->phone }}</div>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="clearCustomer">Ganti</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.300ms="customerQuery" class="form-control"
                           placeholder="Cari pelanggan: nama atau nomor HP…" autocomplete="off">
                    @if($this->customerResults->isNotEmpty())
                        <div class="list-group mt-1">
                            @foreach($this->customerResults as $c)
                                <button type="button" class="list-group-item list-group-item-action" wire:key="cr-{{ $c->id }}" wire:click="selectCustomer({{ $c->id }})">
                                    {{ $c->name }} <span class="text-secondary">· {{ $c->phone }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="form-text">Belum terdaftar? <a href="{{ route('customers.create', ['back' => 'order']) }}">Tambah pelanggan baru</a></div>
                @endif
            </div>
        </div>

        {{-- 2. Item --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">2. Item Layanan</div>
            <div class="card-body">
                @foreach($items as $i => $item)
                    <div class="row g-2 align-items-start border-bottom pb-3 mb-3" wire:key="item-{{ $i }}">
                        <div class="col-12 col-md-5">
                            <select wire:model.live="items.{{ $i }}.service_id" class="form-select @error('items.'.$i.'.service_id') is-invalid @enderror">
                                <option value="">— pilih layanan —</option>
                                @foreach($this->services as $s)
                                    <option value="{{ $s['id'] }}">{{ $s['name'] }} ({{ $s['unit'] }}) — Rp {{ number_format($s['price'], 0, ',', '.') }}</option>
                                @endforeach
                            </select>
                            @error('items.'.$i.'.service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="number" step="0.001" min="0" wire:model.live.debounce.400ms="items.{{ $i }}.quantity" placeholder="Jumlah"
                                   class="form-control @error('items.'.$i.'.quantity') is-invalid @enderror">
                            @error('items.'.$i.'.quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if($lines[$i]['service'] ?? null)
                                <div class="form-text">min {{ $lines[$i]['service']['min'] }}, kelipatan {{ $lines[$i]['service']['step'] }}</div>
                            @endif
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" wire:model="items.{{ $i }}.item_notes" placeholder="Catatan item (noda, dll.)" class="form-control">
                        </div>
                        <div class="col-8 col-md-1 text-md-end pt-2 small">Rp {{ number_format($lines[$i]['total'] ?? 0, 0, ',', '.') }}</div>
                        <div class="col-4 col-md-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeItem({{ $i }})" @disabled(count($items) === 1)>Hapus</button>
                        </div>
                    </div>
                @endforeach
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addItem">+ Tambah item</button>
            </div>
        </div>

        {{-- 3. Total --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body row g-4">
                <div class="col-12 col-md-6">
                    <h2 class="h6">3. Diskon, Biaya &amp; Catatan</h2>
                    <x-field label="Diskon (Rp)" name="discount" type="number" min="0" wire:model.live.debounce.400ms="discount" />
                    <x-field label="Biaya tambahan (Rp)" name="fee" type="number" min="0" wire:model.live.debounce.400ms="fee" />
                    <x-textarea-field label="Catatan order" name="notes" rows="2" wire:model="notes" />
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <div>Subtotal (estimasi): <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div>
                    <div class="display-6 fw-bold my-2">Rp {{ number_format($total, 0, ',', '.') }}</div>
                    <p class="text-secondary small">Angka ini perkiraan. Harga final dihitung ulang oleh server dan disimpan sebagai snapshot.</p>
                    <button type="submit" class="btn btn-dark" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan Order</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
