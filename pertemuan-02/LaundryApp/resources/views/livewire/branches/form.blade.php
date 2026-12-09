<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$branchId ? 'Ubah Cabang' : 'Cabang Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        @if($branchId)
            <div class="small mb-3"><span class="text-secondary">Kode cabang:</span> <span class="font-monospace fw-semibold">{{ $code }}</span>
                <span class="text-secondary">(tidak dapat diubah karena dipakai pada nomor nota)</span></div>
        @else
            <x-field label="Kode cabang" name="code" wire:model="code" hint="Huruf/angka, mis. BJM. Dipakai pada nomor nota dan tidak dapat diubah." />
        @endif
        <x-field label="Nama cabang" name="name" wire:model="name" />
        <div class="row">
            <x-field class="col-6" label="Telepon" name="phone" wire:model="phone" />
            <x-field class="col-6" label="Email" name="email" type="email" wire:model="email" />
        </div>
        <x-textarea-field label="Alamat (tercetak di nota)" name="address" wire:model="address" />
        <x-select-field label="Zona waktu" name="timezone" :options="$timezones" wire:model="timezone" />
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Cabang aktif</label></div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('branches.index')">Batal</x-btn>
        </div>
    </form>
</div>
