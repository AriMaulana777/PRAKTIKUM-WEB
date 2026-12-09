<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="'Komplain untuk '.$order->order_number" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-select-field label="Item terkait (opsional)" name="itemId" :options="$order->items->pluck('service_name_snapshot', 'id')->all()" placeholder="— seluruh order —" wire:model="itemId" />
        <x-textarea-field label="Uraian komplain" name="description" rows="4" wire:model="description" />
        <div class="mb-3">
            <label class="form-label" for="photo">Foto (opsional)</label>
            <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
            <div wire:loading wire:target="photo" class="form-text">Mengunggah…</div>
            <div class="form-text">JPG/PNG/WebP, maksimal 2 MB. Disimpan privat.</div>
            @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled" wire:target="save,photo">Simpan</button>
            <x-btn variant="secondary" :href="route('orders.show', $order)">Batal</x-btn>
        </div>
    </form>
</div>
