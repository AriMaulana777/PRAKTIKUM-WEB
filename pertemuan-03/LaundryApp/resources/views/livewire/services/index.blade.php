<div class="mx-auto" style="max-width: 1300px">
    <x-page-title title="Daftar Layanan">
        <x-btn :href="route('services.create')">+ Layanan Baru</x-btn>
    </x-page-title>
    @include('partials.component-flash')

    <div class="card shadow-sm card-body py-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama/kode" class="form-control w-auto">
            <select wire:model.live="categoryId" class="form-select w-auto">
                <option value="">Semua kategori</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Kode</th><th>Nama</th><th>Kategori</th><th class="text-center">Satuan</th>
                <th class="text-end">Harga Pusat</th><th class="text-center">Estimasi</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($services as $service)
                <tr wire:key="svc-{{ $service->id }}">
                    <td class="font-monospace small">{{ $service->code }}</td>
                    <td>{{ $service->name }}</td>
                    <td class="text-secondary">{{ $service->category->name ?? '-' }}</td>
                    <td class="text-center">{{ $service->unit }}</td>
                    <td class="text-end">Rp {{ number_format($service->base_price, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $service->estimated_hours }} jam</td>
                    <td class="text-center">{!! $service->is_active ? '<span class="text-success small">Aktif</span>' : '<span class="text-danger small">Nonaktif</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        <a class="small" href="{{ route('services.edit', $service) }}">Edit</a>
                        <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $service->id }})" wire:confirm="Hapus layanan ini?">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $services->links() }}</div>
</div>
