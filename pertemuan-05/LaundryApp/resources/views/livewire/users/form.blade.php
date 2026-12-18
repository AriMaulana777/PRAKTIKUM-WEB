<div class="mx-auto" style="max-width: 560px">
    <x-page-title :title="$userId ? 'Ubah Pengguna' : 'Pengguna Baru'" />
    <form wire:submit="save" class="card shadow-sm card-body">
        <x-field label="Nama" name="name" wire:model="name" />
        <x-field label="Email" name="email" type="email" wire:model="email" />
        <x-field label="Password" name="password" type="password" wire:model="password" :hint="$userId ? 'Kosongkan bila tidak diganti.' : 'Minimal 8 karakter.'" />
        <x-select-field label="Role" name="roleId" :options="$roles->pluck('name', 'id')->all()" placeholder="— pilih —" wire:model="roleId" />

        <div class="mb-3">
            <div class="form-label">Cabang (yang pertama dicentang menjadi cabang default)</div>
            @foreach($branches as $b)
                <div class="form-check" wire:key="ub-{{ $b->id }}">
                    <input type="checkbox" id="br{{ $b->id }}" value="{{ $b->id }}" class="form-check-input" wire:model="branchIds">
                    <label class="form-check-label" for="br{{ $b->id }}">{{ $b->name }} <span class="text-secondary">({{ $b->code }})</span></label>
                </div>
            @endforeach
            @error('branchIds')<div class="text-danger small">{{ $message }}</div>@enderror
            <div class="form-text">Owner otomatis dapat mengakses semua cabang.</div>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="isActive" wire:model="isActive"><label class="form-check-label" for="isActive">Akun aktif</label>
            @error('isActive')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button>
            <x-btn variant="secondary" :href="route('users.index')">Batal</x-btn>
        </div>
    </form>
</div>
