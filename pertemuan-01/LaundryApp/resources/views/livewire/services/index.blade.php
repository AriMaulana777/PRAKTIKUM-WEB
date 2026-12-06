<div class="mx-auto" style="max-width: 1300px">
    <x-page-title title="Layanan">
        @can('master.manage')<x-btn :href="route('services.create')">+ Layanan</x-btn>@endcan
    </x-page-title>
    <p class="small text-secondary mb-3">Kolom <strong>Harga di cabang aktif</strong> adalah harga yang akan dipakai order di cabang ini (harga cabang menimpa harga pusat).</p>

    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Kode</th><th>Layanan</th><th>Kategori</th><th>Satuan</th>
                <th class="text-end">Harga pusat</th><th class="text-end">Harga di cabang aktif</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            @foreach($services as $s)
                @php $p = $prices[$s->id]; @endphp
                <tr>
                    <td class="text-secondary">{{ $s->code }}</td>
                    <td class="fw-medium">{{ $s->name }}</td>
                    <td>{{ $s->category->name }}</td>
                    <td>{{ \App\Models\Service::UNITS[$s->unit] ?? $s->unit }}</td>
                    <td class="text-end"><x-money :value="$s->base_price" /></td>
                    <td class="text-end"><x-money :value="$p['price']" /></td>
                    <td>
                        @if(!$s->is_active) <span class="text-danger">Nonaktif</span>
                        @elseif(!$p['available']) <span class="text-warning-emphasis">Tidak tersedia di cabang ini</span>
                        @else <span class="text-success">Aktif</span> @endif
                    </td>
                    <td class="text-end">@can('master.manage')<a class="text-decoration-none" href="{{ route('services.edit', $s) }}">Ubah</a>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
