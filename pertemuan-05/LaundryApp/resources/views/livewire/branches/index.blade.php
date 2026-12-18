<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Cabang">
        <x-btn :href="route('branches.create')">+ Cabang</x-btn>
    </x-page-title>
    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Kode</th><th>Nama</th><th>Telepon</th><th>Zona waktu</th><th>Pengguna</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($branches as $b)
                <tr>
                    <td class="font-mono">{{ $b->code }}</td>
                    <td class="fw-medium">{{ $b->name }}<div class="small text-secondary">{{ $b->address }}</div></td>
                    <td>{{ $b->phone ?: '—' }}</td>
                    <td>{{ $b->timezone }}</td>
                    <td>{{ $b->users_count }}</td>
                    <td>{!! $b->is_active ? '<span class="text-success">Aktif</span>' : '<span class="text-danger">Nonaktif</span>' !!}</td>
                    <td class="text-end"><a class="text-decoration-none" href="{{ route('branches.edit', $b) }}">Ubah</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
