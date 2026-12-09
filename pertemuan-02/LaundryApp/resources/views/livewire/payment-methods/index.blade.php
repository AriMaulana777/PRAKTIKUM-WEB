<div class="mx-auto" style="max-width: 1000px">
    <x-page-title title="Metode Pembayaran">
        <x-btn :href="route('payment-methods.create')">+ Metode Baru</x-btn>
    </x-page-title>
    @include('partials.component-flash')

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Kode</th><th>Nama</th><th>Tipe</th><th class="text-end">Urutan</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($methods as $m)
                <tr wire:key="pm-{{ $m->id }}">
                    <td class="font-monospace small">{{ $m->code }}</td>
                    <td class="fw-medium">{{ $m->name }}</td>
                    <td>{{ $m->type }}</td>
                    <td class="text-end">{{ $m->sort_order }}</td>
                    <td class="text-center">{!! $m->is_active ? '<span class="text-success small">Aktif</span>' : '<span class="text-danger small">Nonaktif</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        <a class="small" href="{{ route('payment-methods.edit', $m) }}">Edit</a>
                        <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $m->id }})" wire:confirm="Hapus metode pembayaran ini?">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $methods->links() }}</div>
</div>
