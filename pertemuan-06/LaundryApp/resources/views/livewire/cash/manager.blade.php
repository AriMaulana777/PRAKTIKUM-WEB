<div style="max-width: 900px" class="mx-auto">
    <x-page-title title="Sesi Kas" />
    @include('partials.component-flash')

    @if($current)
        <form wire:submit="close({{ $current->id }})" wire:confirm="Tutup kasir sekarang? Tindakan ini tidak bisa dibatalkan." class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6">Sesi terbuka sejak {{ $current->opened_at->format('d/m/Y H:i') }}</h2>
                <div class="row g-2 small mb-3">
                    <div class="col-6 col-md-4">Kas awal<div class="fw-semibold"><x-money :value="$current->opening_cash" /></div></div>
                    <div class="col-6 col-md-4">Pembayaran tunai<div class="fw-semibold"><x-money :value="$summary['cash']" /></div></div>
                    <div class="col-6 col-md-4">Kas sistem<div class="fw-semibold"><x-money :value="$summary['expected']" /></div></div>
                    <div class="col-6 col-md-4">Pembayaran non-tunai<div class="fw-semibold"><x-money :value="$summary['non_cash']" /></div></div>
                    <div class="col-6 col-md-4">Jumlah transaksi<div class="fw-semibold">{{ $summary['count'] }}</div></div>
                </div>
                <p class="small text-secondary">Hitung uang tunai fisik di laci, lalu isi di bawah.</p>
                <div class="row">
                    <x-field class="col-md-6" label="Kas fisik (Rp)" name="physicalCash" type="number" min="0" wire:model.live.debounce.300ms="physicalCash" />
                    <x-field class="col-md-6" label="Catatan" name="notes" wire:model="notes" />
                </div>
                @if(is_numeric($physicalCash))
                    @php $diff = (int) $physicalCash - $summary['expected']; @endphp
                    <div class="small mb-2">Selisih:
                        <strong class="{{ $diff === 0 ? 'text-success' : ($diff > 0 ? 'text-primary' : 'text-danger') }}">{{ $diff > 0 ? '+' : ($diff < 0 ? '−' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}</strong>
                    </div>
                @endif
                <button class="btn btn-danger">Tutup Sesi Kas</button>
            </div>
        </form>
    @else
        <form wire:submit="open" class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6">Buka Sesi Kas</h2>
                <x-field label="Kas awal (Rp)" name="openingCash" type="number" min="0" wire:model="openingCash" />
                <button class="btn btn-dark">Buka Sesi</button>
            </div>
        </form>
    @endif

    <div class="card shadow-sm">
        <div class="card-header fw-semibold">Riwayat Sesi</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Kasir</th><th>Buka</th><th>Tutup</th><th class="text-end">Kas awal</th><th class="text-end">Kas sistem</th><th class="text-end">Kas fisik</th><th class="text-end">Selisih</th></tr></thead>
                <tbody>
                @forelse($sessions as $s)
                    <tr wire:key="cs-{{ $s->id }}">
                        <td>{{ $s->cashier->name }}</td>
                        <td>{{ $s->opened_at->format('d/m H:i') }}</td>
                        <td>{{ $s->closed_at?->format('d/m H:i') ?? 'Terbuka' }}</td>
                        <td class="text-end"><x-money :value="$s->opening_cash" /></td>
                        <td class="text-end">{{ $s->system_cash !== null ? 'Rp '.number_format($s->system_cash, 0, ',', '.') : '—' }}</td>
                        <td class="text-end">{{ $s->physical_cash !== null ? 'Rp '.number_format($s->physical_cash, 0, ',', '.') : '—' }}</td>
                        <td class="text-end {{ ($s->difference ?? 0) !== 0 ? 'text-danger fw-semibold' : '' }}">{{ $s->difference !== null ? number_format($s->difference, 0, ',', '.') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada sesi kas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
