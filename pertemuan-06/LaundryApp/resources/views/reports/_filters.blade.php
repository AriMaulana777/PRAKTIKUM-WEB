{{--
    Filter bersama laporan. Parameter opsional:
      $showDates (true)  tampilkan Dari/Sampai
      $showBranch (true) tampilkan pemilih cabang (owner) / label cabang terkunci (non-owner)
      $group             'day|week|month' bila laporan punya pengelompokan periode
      $exportType        slug laporan untuk tombol Ekspor CSV (tanpa tombol bila kosong)
--}}
@php
    $showDates = $showDates ?? true;
    $showBranch = $showBranch ?? true;
    $exportType = $exportType ?? null;
@endphp
<form method="GET" class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-end">
        @if($showDates)
            <div>
                <label class="form-label small text-secondary mb-0">Dari</label>
                <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm">
            </div>
            <div>
                <label class="form-label small text-secondary mb-0">Sampai</label>
                <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm">
            </div>
        @endif

        @isset($group)
            <div>
                <label class="form-label small text-secondary mb-0">Kelompok</label>
                <select name="group" class="form-select form-select-sm">
                    <option value="day" @selected($group === 'day')>Harian</option>
                    <option value="week" @selected($group === 'week')>Mingguan</option>
                    <option value="month" @selected($group === 'month')>Bulanan</option>
                </select>
            </div>
        @endisset

        @if($showBranch)
            @if($isOwner && count($branches) > 0)
                <div>
                    <label class="form-label small text-secondary mb-0">Cabang</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="small text-secondary align-self-center">Cabang: <strong>{{ $activeBranch?->name }}</strong></div>
            @endif
        @endif

        <button class="btn btn-dark btn-sm">Terapkan</button>
        <a href="{{ url()->current() }}" class="btn btn-link btn-sm text-secondary">Reset</a>

        @if($exportType)
            @can('reports.export')
                <a href="{{ route('reports.export', ['type' => $exportType] + request()->query()) }}" class="btn btn-outline-success btn-sm ms-auto">Ekspor CSV</a>
            @endcan
        @endif
    </div>
</form>
