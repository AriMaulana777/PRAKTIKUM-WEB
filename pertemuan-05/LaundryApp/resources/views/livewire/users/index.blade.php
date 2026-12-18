<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Pengguna dan Role">
        <x-btn :href="route('users.create')">+ Pengguna</x-btn>
    </x-page-title>
    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Nama</th><th>Email</th><th>Role</th><th>Cabang</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td class="fw-medium">{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role->name ?? '-' }}</td>
                    <td>{{ $u->isOwner() ? 'Semua cabang' : $u->branches->pluck('code')->implode(', ') }}</td>
                    <td>{!! $u->is_active ? '<span class="text-success">Aktif</span>' : '<span class="text-danger">Nonaktif</span>' !!}</td>
                    <td class="text-end"><a class="text-decoration-none" href="{{ route('users.edit', $u) }}">Ubah</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
