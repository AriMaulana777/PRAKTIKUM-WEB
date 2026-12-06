<div class="mx-auto" style="max-width: 1300px">
    <x-page-title title="Harga Cabang">
        @can('master.manage')<x-btn :href="route('prices.create')">+ Harga Cabang</x-btn>@endcan
    </x-page-title>

    <div class="mb-3">
        <select wire:model.live="branchId" class="form-select w-auto">
            <option value="">Semua cabang</option>
            @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
        </select>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Cabang</th><th>Layanan</th><th class="text-end">Harga</th><th>Berlaku mulai</th><th>Sampai</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($prices as $p)
                <tr wire:key="pr-{{ $p->id }}">
                    <td>{{ $p->branch->name }}</td>
                    <td class="fw-medium">{{ $p->service->name }}</td>
                    <td class="text-end"><x-money :value="$p->price" /></td>
                    <td>{{ $p->effective_from->format('d/m/Y') }}</td>
                    <td>{{ $p->effective_until?->format('d/m/Y') ?? '—' }}</td>
                    <td>{!! $p->is_active ? '<span class="text-success">Aktif</span>' : '<span class="text-warning-emphasis">Layanan tidak ditawarkan</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        @can('master.manage')
                            <a href="{{ route('prices.edit', $p) }}">Ubah</a>
                            <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $p->id }})"
                                    wire:confirm="Hapus harga cabang ini? Layanan akan memakai harga pusat.">Hapus</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada harga khusus cabang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $prices->links() }}</div>
</div>
