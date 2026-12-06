<div class="mx-auto" style="max-width: 860px">
    <x-page-title title="Metode Pembayaran">
        @can('master.manage')<x-btn :href="route('payment-methods.create')">+ Metode</x-btn>@endcan
    </x-page-title>
    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Kode</th><th>Nama</th><th>Tipe</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($methods as $m)
                <tr>
                    <td class="text-secondary">{{ $m->code }}</td>
                    <td class="fw-medium">{{ $m->name }}</td>
                    <td>{{ \App\Models\PaymentMethod::TYPES[$m->type] ?? $m->type }}</td>
                    <td>{!! $m->is_active ? '<span class="text-success">Aktif</span>' : '<span class="text-danger">Nonaktif</span>' !!}</td>
                    <td class="text-end">@can('master.manage')<a class="text-decoration-none" href="{{ route('payment-methods.edit', $m) }}">Ubah</a>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
