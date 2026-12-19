<div class="mx-auto" style="max-width: 1000px">
    <x-page-title title="Kategori Layanan">
        <x-btn :href="route('service-categories.create')">+ Kategori Baru</x-btn>
    </x-page-title>
    @include('partials.component-flash')

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>#</th><th>Nama</th><th>Deskripsi</th><th class="text-end">Urutan</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($categories as $category)
                <tr wire:key="cat-{{ $category->id }}">
                    <td>{{ $category->id }}</td>
                    <td class="fw-medium">{{ $category->name }}</td>
                    <td class="text-secondary">{{ $category->description }}</td>
                    <td class="text-end">{{ $category->sort_order }}</td>
                    <td class="text-center">{!! $category->is_active ? '<span class="text-success small">Aktif</span>' : '<span class="text-danger small">Nonaktif</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        <a class="small" href="{{ route('service-categories.edit', $category) }}">Edit</a>
                        <button type="button" class="btn btn-link btn-sm text-danger" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori ini?">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $categories->links() }}</div>
</div>
