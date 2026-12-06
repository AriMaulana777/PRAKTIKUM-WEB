<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$customerId ? 'Ubah Pelanggan' : 'Pelanggan Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-field label="Nama" name="name" wire:model="name" />
        <x-field label="Nomor HP" name="phone" wire:model="phone" hint="Angka saja, mis. 081234567890" />
        <x-select-field label="Tipe" name="type" :options="$types" wire:model="type" />
        <x-textarea-field label="Alamat" name="address" wire:model="address" />
        <x-textarea-field label="Catatan" name="notes" wire:model="notes" />
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('customers.index')">Batal</x-btn>
        </div>
    </form>
</div>
