<div>
    <x-page-title title="Data Pelanggan">
        @can('customers.manage')<x-btn :href="route('customers.create')">+ Pelanggan</x-btn>@endcan
    </x-page-title>

    <div class="mb-3">
        <input type="search" wire:model.live.debounce.300ms="search" class="form-control" style="max-width: 340px"
               placeholder="Cari nama atau nomor HP…">
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Nama</th><th>No. HP</th><th>Tipe</th><th>Alamat</th><th></th></tr></thead>
                <tbody>
                @forelse($customers as $c)
                    <tr wire:key="c-{{ $c->id }}">
                        <td class="fw-medium"><a class="text-decoration-none" href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ \App\Models\Customer::TYPES[$c->type] ?? $c->type }}</td>
                        <td class="text-secondary">{{ \Illuminate\Support\Str::limit($c->address, 40) }}</td>
                        <td class="text-end">@can('customers.manage')<a href="{{ route('customers.edit', $c) }}">Ubah</a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada pelanggan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $customers->links() }}</div>
</div>
