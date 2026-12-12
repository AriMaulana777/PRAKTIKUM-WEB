<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$categoryId ? 'Edit Kategori' : 'Kategori Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-field label="Nama" name="name" maxlength="100" wire:model="name" />
        <x-textarea-field label="Deskripsi" name="description" rows="2" wire:model="description" />
        <div class="row align-items-end">
            <x-field class="col-6" label="Urutan" name="sortOrder" type="number" min="0" wire:model="sortOrder" />
            <div class="col-6 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif</label></div></div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('service-categories.index')">Batal</x-btn>
        </div>
    </form>
</div>
