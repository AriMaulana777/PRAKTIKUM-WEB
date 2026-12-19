<div class="mx-auto" style="max-width: 720px">
    <x-page-title :title="$serviceId ? 'Edit Layanan' : 'Layanan Baru'" />
    <form wire:submit="save" class="card shadow-sm">
        <div class="card-body">
            <div class="row">
                <x-select-field class="col-md-6" label="Kategori" name="categoryId" :options="$categories->pluck('name', 'id')->all()" placeholder="-- pilih --" wire:model="categoryId" />
                <x-field class="col-md-6" label="Kode" name="code" maxlength="40" wire:model="code" />
                <x-field class="col-12" label="Nama" name="name" maxlength="150" wire:model="name" />
                <x-select-field class="col-md-6" label="Satuan" name="unit" :options="array_combine($units, $units)" wire:model="unit" />
                <x-field class="col-md-6" label="Harga Pusat (Rp)" name="basePrice" type="number" min="0" wire:model="basePrice" />
                <x-field class="col-md-6" label="Minimum Qty" name="minimumQuantity" type="number" step="0.001" min="0" wire:model="minimumQuantity" />
                <x-field class="col-md-6" label="Qty Step" name="quantityStep" type="number" step="0.001" min="0.001" wire:model="quantityStep" />
                <x-field class="col-md-6" label="Estimasi (jam)" name="estimatedHours" type="number" min="1" wire:model="estimatedHours" />
                <div class="col-md-6 align-self-end mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif</label></div></div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
                <x-btn variant="secondary" :href="route('services.index')">Batal</x-btn>
            </div>
        </div>
    </form>
</div>
