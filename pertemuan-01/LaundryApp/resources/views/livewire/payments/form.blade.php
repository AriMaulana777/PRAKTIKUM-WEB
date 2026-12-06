<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="'Pembayaran '.$order->order_number" />

    <div class="card shadow-sm mb-3">
        <div class="card-body small">
            <div>Pelanggan: <strong>{{ $order->customer->name }}</strong></div>
            <div class="d-flex justify-content-between"><span>Total</span><x-money :value="$order->total_amount" /></div>
            <div class="d-flex justify-content-between"><span>Sudah dibayar</span><x-money :value="$order->paid_amount" /></div>
            <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1"><span>Sisa tagihan</span><x-money :value="$order->remaining" /></div>
        </div>
    </div>

    @if(!$session)
        <div class="alert alert-warning py-2">
            Anda belum membuka sesi kas. Pembayaran <strong>tunai</strong> membutuhkan sesi kas terbuka.
            <a href="{{ route('cash.index') }}">Buka sesi kas</a>
        </div>
    @endif

    <form wire:submit="save" class="card shadow-sm">
        <div class="card-body">
            <x-field label="Nominal (Rp)" name="amount" type="number" min="1" wire:model="amount" hint="Isi sebagian untuk DP, atau sisa tagihan untuk pelunasan." />
            <x-select-field label="Metode pembayaran" name="methodId" :options="$methods->pluck('name', 'id')->all()" placeholder="— pilih —" wire:model="methodId" />
            <x-field label="Nomor referensi (transfer/QRIS)" name="reference" wire:model="reference" />
            <x-textarea-field label="Catatan" name="notes" rows="2" wire:model="notes" />
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan Pembayaran</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>
                <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
