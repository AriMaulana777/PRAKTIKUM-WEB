<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Pelanggan">
        <x-btn :href="route('customers.create')">+ Pelanggan Baru</x-btn>
    </x-page-title>
    @include('partials.component-flash')

    <div class="card shadow-sm card-body py-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama / telepon / email" class="form-control" style="width: 300px">
            <select wire:model.live="type" class="form-select w-auto">
                <option value="">Semua tipe</option>
                @foreach(\App\Models\Customer::TYPES as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Nama</th><th>Telepon</th><th>Tipe</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($customers as $c)
                <tr wire:key="cu-{{ $c->id }}">
                    <td><div class="fw-medium">{{ $c->name }}</div><div class="small text-secondary">{{ $c->address }}</div></td>
                    <td class="font-monospace">{{ $c->phone }}</td>
                    <td><span class="badge text-bg-light border">{{ $c->type }}</span></td>
                    <td class="text-center">{!! $c->is_active ? '<span class="text-success small">Aktif</span>' : '<span class="text-danger small">Nonaktif</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        <a class="small" href="{{ route('customers.edit', $c) }}">Edit</a>
                        <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $c->id }})" wire:confirm="Hapus pelanggan?">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada pelanggan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $customers->links() }}</div>
</div>
