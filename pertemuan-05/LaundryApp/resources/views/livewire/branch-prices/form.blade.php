<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$priceId ? 'Edit Harga Cabang' : 'Harga Cabang Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-select-field label="Cabang" name="branchId" :options="$branches->pluck('name', 'id')->all()" placeholder="-- pilih --" wire:model="branchId" />
        <x-select-field label="Layanan" name="serviceId" placeholder="-- pilih --" wire:model="serviceId"
            :options="$services->mapWithKeys(fn ($s) => [$s->id => $s->name.' ('.$s->unit.') — pusat Rp '.number_format($s->base_price, 0, ',', '.')])->all()" />
        <x-field label="Harga Cabang (Rp)" name="price" type="number" min="0" wire:model="price" />
        <div class="row">
            <x-field class="col-6" label="Berlaku Mulai" name="effectiveFrom" type="datetime-local" wire:model="effectiveFrom" />
            <x-field class="col-6" label="Berlaku Sampai (opsional)" name="effectiveUntil" type="datetime-local" wire:model="effectiveUntil" />
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('branch-prices.index')">Batal</x-btn>
        </div>
    </form>
</div>
