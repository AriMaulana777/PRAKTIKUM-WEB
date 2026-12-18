<div>
    @php
        $fmt = function ($v, $type) {
            if ($v === null) return '';
            return match ($type) {
                'money' => 'Rp '.number_format((int) $v, 0, ',', '.'),
                'number' => number_format((int) $v, 0, ',', '.'),
                'qty' => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ','),
                default => $v,
            };
        };
    @endphp

    <x-page-title :title="$report['title'] ?? 'Laporan'">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">‹ Semua laporan</a>
        @can('reports.export')<a href="{{ $exportUrl }}" class="btn btn-outline-success">Ekspor CSV</a>@endcan
    </x-page-title>

    <div class="card shadow-sm mb-3">
        <div class="card-body row g-2 align-items-end">
            @if($type !== 'receivables')
                @if($full)
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Dari</label><input type="date" wire:model.live="from" class="form-control @error('from') is-invalid @enderror"></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Sampai</label><input type="date" wire:model.live="to" class="form-control @error('to') is-invalid @enderror"></div>
                @else
                    <div class="col-12 col-md-4 text-secondary">Periode: hari ini ({{ now()->format('d/m/Y') }})</div>
                @endif
                @if($type === 'sales' && $full)
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-0">Kelompok</label>
                        <select wire:model.live="group" class="form-select">
                            <option value="day">Harian</option><option value="week">Mingguan</option><option value="month">Bulanan</option>
                        </select>
                    </div>
                @endif
            @else
                <div class="col-12 col-md-4 text-secondary">Kondisi saat ini: semua order yang belum lunas.</div>
            @endif
            @if($branches->count() > 1)
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-0">Cabang</label>
                    <select wire:model.live="branchId" class="form-select">
                        <option value="">Semua cabang{{ auth()->user()->isOwner() ? '' : ' saya' }}</option>
                        @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                </div>
            @endif
            @error('from')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
            @error('to')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
        </div>
    </div>

    @if($report)
        <div class="card shadow-sm" wire:loading.class="opacity-50">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr>
                        @foreach($report['headers'] as $h)<th class="{{ $h[1] !== 'text' ? 'text-end' : '' }}">{{ $h[0] }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                    @forelse($report['rows'] as $row)
                        <tr>
                            @foreach($row as $i => $cell)<td class="{{ $report['headers'][$i][1] !== 'text' ? 'text-end' : '' }}">{{ $fmt($cell, $report['headers'][$i][1]) }}</td>@endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['headers']) }}" class="text-center text-secondary py-4">Tidak ada data pada periode ini.</td></tr>
                    @endforelse
                    @if(!empty($report['rows']) && !empty($report['totals']))
                        <tr class="table-secondary fw-semibold">
                            @foreach($report['totals'] as $i => $cell)<td class="{{ $report['headers'][$i][1] !== 'text' ? 'text-end' : '' }}">{{ $fmt($cell, $report['headers'][$i][1]) }}</td>@endforeach
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
