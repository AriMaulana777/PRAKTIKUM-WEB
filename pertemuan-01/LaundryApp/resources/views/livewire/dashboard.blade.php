<div class="mx-auto" style="max-width: 1300px">
    <div class="mb-4">
        <h1 class="h3 mb-1">Selamat datang, {{ $user->name }}</h1>
        <p class="text-secondary mb-0">
            Role: <strong>{{ $user->role->name ?? '-' }}</strong>
            @if($activeBranch) · Cabang aktif: <strong>{{ $activeBranch->name }}</strong> @endif
        </p>
    </div>

    <h2 class="h6 text-uppercase text-secondary">Dashboard Cabang — hari ini</h2>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Order Hari Ini</div><div class="fs-3 fw-bold">{{ $stats['orders_today'] }}</div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Dalam Proses</div><div class="fs-3 fw-bold">{{ $stats['in_process'] }}</div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Siap Diambil</div><div class="fs-3 fw-bold">{{ $stats['ready'] }}</div>
        </div></div></div>
        @can('reports.view')
            <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-uppercase text-secondary">Omzet Hari Ini <span class="text-lowercase">(nilai order)</span></div>
                <div class="fs-5 fw-bold"><x-money :value="$stats['revenue_today']" /></div>
            </div></div></div>
            <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-uppercase text-secondary">Kas Diterima Hari Ini</div>
                <div class="fs-5 fw-bold"><x-money :value="$stats['cash_today']" /></div>
            </div></div></div>
            <div class="col-12 col-md-6"><div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-uppercase text-secondary">Order Belum Lunas</div>
                <div class="fs-5 fw-bold">{{ $stats['unpaid_count'] }} order · <x-money :value="$stats['unpaid_sum']" /></div>
            </div></div></div>
        @endcan
    </div>

    @if($owner)
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-secondary mb-3">Dashboard Owner — konsolidasi semua cabang (hari ini)</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light"><tr>
                            <th>Cabang</th><th>Order</th><th class="text-end">Omzet</th><th class="text-end">Kas Diterima</th><th class="text-end">Belum Lunas</th>
                        </tr></thead>
                        <tbody>
                        @foreach($owner['rows'] as $r)
                            <tr>
                                <td class="fw-medium">{{ $r['name'] }}</td>
                                <td>{{ $r['orders_today'] }}</td>
                                <td class="text-end"><x-money :value="$r['revenue_today']" /></td>
                                <td class="text-end"><x-money :value="$r['cash_today']" /></td>
                                <td class="text-end">{{ $r['unpaid_count'] }} · <x-money :value="$r['unpaid_sum']" /></td>
                            </tr>
                        @endforeach
                        <tr class="fw-semibold table-secondary">
                            <td>Total</td>
                            <td>{{ collect($owner['rows'])->sum('orders_today') }}</td>
                            <td class="text-end"><x-money :value="collect($owner['rows'])->sum('revenue_today')" /></td>
                            <td class="text-end"><x-money :value="collect($owner['rows'])->sum('cash_today')" /></td>
                            <td class="text-end"><x-money :value="collect($owner['rows'])->sum('unpaid_sum')" /></td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                @php $max = max(1, collect($owner['rows'])->max('revenue_today')); $maxDay = max(1, collect($owner['days'])->max('value')); @endphp
                <div class="row g-4 mt-1">
                    <div class="col-md-6">
                        <h3 class="small text-uppercase text-secondary">Perbandingan omzet hari ini</h3>
                        @foreach($owner['rows'] as $r)
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small"><span>{{ $r['name'] }}</span><x-money :value="$r['revenue_today']" /></div>
                                <div class="progress" style="height: 10px"><div class="progress-bar bg-dark" style="width: {{ round($r['revenue_today'] / $max * 100) }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="col-md-6">
                        <h3 class="small text-uppercase text-secondary">Omzet 7 hari terakhir (semua cabang)</h3>
                        <div class="d-flex align-items-end gap-2" style="height: 130px">
                            @foreach($owner['days'] as $d)
                                <div class="flex-fill d-flex flex-column justify-content-end align-items-center h-100">
                                    <div class="w-100 bg-secondary rounded-top" style="height: {{ round($d['value'] / $maxDay * 100) }}%" title="Rp {{ number_format($d['value'], 0, ',', '.') }}"></div>
                                    <div class="text-secondary" style="font-size: 10px">{{ $d['label'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
