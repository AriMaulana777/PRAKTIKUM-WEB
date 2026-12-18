<div class="mx-auto" style="max-width: 720px">
    <x-page-title :title="$customerId ? 'Edit Pelanggan' : 'Pelanggan Baru'" />
    <form wire:submit="save" class="card shadow-sm">
        <div class="card-body">
            <div class="row">
                <x-field class="col-md-6" label="Nama" name="name" maxlength="150" wire:model="name" />
                <x-field class="col-md-6" label="Telepon" name="phone" maxlength="30" wire:model="phone" />
                <x-field class="col-md-6" label="Email (opsional)" name="email" type="email" maxlength="150" wire:model="email" />
                <x-select-field class="col-md-6" label="Tipe" name="type" :options="collect($types)->mapWithKeys(fn ($t) => [$t => ucfirst($t)])->all()" wire:model="type" />
                <x-textarea-field class="col-12" label="Alamat" name="address" rows="2" wire:model="address" />
                <x-textarea-field class="col-12" label="Catatan" name="notes" rows="2" wire:model="notes" />
                <div class="col-12 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif</label></div></div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
                <x-btn variant="secondary" :href="route('customers.index')">Batal</x-btn>
            </div>
        </div>
    </form>
</div>
