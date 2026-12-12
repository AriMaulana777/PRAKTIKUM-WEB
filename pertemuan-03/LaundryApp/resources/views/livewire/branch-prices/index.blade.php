<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Harga Khusus Cabang">
        <x-btn :href="route('branch-prices.create')">+ Harga Baru</x-btn>
    </x-page-title>
    @include('partials.component-flash')

    <div class="card shadow-sm card-body py-2 mb-3">
        <select wire:model.live="branchId" class="form-select w-auto">
            @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
        </select>
    </div>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Layanan</th><th class="text-end">Harga Cabang</th><th>Berlaku Mulai</th><th>Berlaku Sampai</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($prices as $p)
                <tr wire:key="bp-{{ $p->id }}">
                    <td>{{ $p->service->name ?? '-' }} <span class="small text-secondary">({{ $p->service->unit ?? '' }})</span></td>
                    <td class="text-end">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                    <td>{{ $p->effective_from->format('d-m-Y H:i') }}</td>
                    <td>{{ $p->effective_until?->format('d-m-Y H:i') ?? 'selamanya' }}</td>
                    <td class="text-end text-nowrap">
                        <a class="small" href="{{ route('branch-prices.edit', $p) }}">Edit</a>
                        <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $p->id }})" wire:confirm="Hapus harga cabang ini?">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada harga khusus. Harga pusat akan dipakai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $prices->links() }}</div>
</div>
