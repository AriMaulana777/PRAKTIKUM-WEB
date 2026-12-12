<div class="mx-auto" style="max-width: 1300px">
    <x-page-title title="Audit Log" />
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3"><input type="search" wire:model.live.debounce.300ms="action" class="form-control" placeholder="Aksi (mis. payment, price)"></div>
        <div class="col-6 col-md-3">
            <select wire:model.live="userId" class="form-select">
                <option value="">Semua pengguna</option>
                @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2"><input type="date" wire:model.live="from" class="form-control"></div>
        <div class="col-6 col-md-2"><input type="date" wire:model.live="to" class="form-control"></div>
    </div>
    <div class="card shadow-sm table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Cabang</th><th>Aksi</th><th>Objek</th><th>Sebelum</th><th>Sesudah</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($logs as $l)
                <tr wire:key="al-{{ $l->id }}">
                    <td class="text-nowrap">{{ $l->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $l->user->name ?? '—' }}</td>
                    <td>{{ $l->branch->code ?? '—' }}</td>
                    <td class="fw-medium">{{ $l->action }}</td>
                    <td>{{ $l->subject_type }}{{ $l->subject_id ? ' #'.$l->subject_id : '' }}</td>
                    <td class="small text-secondary"><code>{{ $l->old_values ? json_encode($l->old_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
                    <td class="small text-secondary"><code>{{ $l->new_values ? json_encode($l->new_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
                    <td class="small text-secondary">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada catatan audit.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
