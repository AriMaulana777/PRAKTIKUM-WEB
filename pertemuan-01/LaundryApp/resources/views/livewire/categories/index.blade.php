<div class="mx-auto" style="max-width: 860px">
    <x-page-title title="Kategori Layanan">
        <x-btn :href="route('categories.create')">+ Kategori</x-btn>
    </x-page-title>
    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Nama</th><th>Deskripsi</th><th>Layanan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($categories as $c)
                <tr>
                    <td class="fw-medium">{{ $c->name }}</td>
                    <td class="text-secondary">{{ $c->description }}</td>
                    <td>{{ $c->services_count }}</td>
                    <td>{!! $c->is_active ? '<span class="text-success">Aktif</span>' : '<span class="text-danger">Nonaktif</span>' !!}</td>
                    <td class="text-end"><a class="text-decoration-none" href="{{ route('categories.edit', $c) }}">Ubah</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
