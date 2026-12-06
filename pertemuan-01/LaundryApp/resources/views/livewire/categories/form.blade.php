<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$categoryId ? 'Ubah Kategori Layanan' : 'Kategori Layanan Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-field label="Nama kategori" name="name" wire:model="name" />
        <x-field label="Deskripsi" name="description" wire:model="description" />
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif — bila dimatikan, semua layanan di kategori ini tidak bisa dipesan</label></div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('categories.index')">Batal</x-btn>
        </div>
    </form>
</div>
