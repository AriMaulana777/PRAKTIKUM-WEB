<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$methodId ? 'Ubah Metode Pembayaran' : 'Metode Pembayaran Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-field label="Kode" name="code" wire:model="code" hint="Huruf, angka, strip/underscore. Mis. EWALLET" />
        <x-field label="Nama" name="name" wire:model="name" />
        <x-select-field label="Tipe" name="type" :options="$types" wire:model="type" />
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Aktif</label></div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('payment-methods.index')">Batal</x-btn>
        </div>
    </form>
</div>
