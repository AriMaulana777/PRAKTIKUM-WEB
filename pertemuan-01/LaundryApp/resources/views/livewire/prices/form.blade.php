<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$priceId ? 'Ubah Harga Cabang' : 'Harga Cabang Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-select-field label="Cabang" name="branchId" :options="$branches->pluck('name', 'id')->all()" placeholder="— pilih —" wire:model="branchId" />
        <x-select-field label="Layanan" name="serviceId" :options="$services->pluck('name', 'id')->all()" placeholder="— pilih —" wire:model="serviceId" />
        <x-field label="Harga (Rp)" name="price" type="number" min="0" wire:model="price" />
        <div class="row">
            <x-field class="col-6" label="Berlaku mulai" name="effectiveFrom" type="date" wire:model="effectiveFrom" />
            <x-field class="col-6" label="Berlaku sampai (opsional)" name="effectiveUntil" type="date" wire:model="effectiveUntil" />
        </div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif — bila dimatikan, layanan TIDAK ditawarkan di cabang ini selama periode tersebut</label></div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('prices.index')">Batal</x-btn>
        </div>
    </form>
</div>
